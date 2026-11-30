<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class RentalApiController extends Controller
{
    // PUBLIK: Daftar Armada Tersedia
    public function vehicles()
    {
        $vehicles = Vehicle::with('category')
            ->where('status', 'tersedia')
            ->get()
            ->map(function ($v) {
                return [
                    'id'            => $v->id,
                    'name'          => $v->name,
                    'category'      => $v->category->name ?? null,
                    'license_plate' => $v->license_plate,
                    'price_per_day' => (int) $v->price_per_day,
                    'status'        => $v->status,
                    'image_url'     => $v->image ? asset('storage/' . $v->image) : null,
                ];
            });

        return response()->json([
            'success' => true,
            'data'    => $vehicles,
        ]);
    }

    // PUBLIK: Buat Pesanan Baru (Atomik + Lock Unit)
    public function storeBooking(Request $request)
    {
        $validated = $request->validate([
            'vehicle_id'     => ['required', 'exists:vehicles,id'],
            'customer_name'  => ['required', 'string', 'max:100'],
            'customer_phone' => ['required', 'string', 'max:25'],
            'pickup_date'    => ['required', 'date'],
            'duration_days'  => ['required', 'integer', 'min:1'],
        ]);

        return DB::transaction(function () use ($validated) {
            $vehicle = Vehicle::where('id', $validated['vehicle_id'])->lockForUpdate()->first();

            if (!$vehicle || $vehicle->status !== 'tersedia') {
                return response()->json([
                    'success' => false,
                    'message' => 'Maaf, unit armada baru saja dipesan pelanggan lain.',
                ], 409);
            }

            $totalPrice = $vehicle->price_per_day * $validated['duration_days'];
            $bookingCode = 'RNTL-' . strtoupper(Str::random(6));

            $rental = Rental::create([
                'booking_code'   => $bookingCode,
                'vehicle_id'     => $vehicle->id,
                'customer_name'  => $validated['customer_name'],
                'customer_phone' => $validated['customer_phone'],
                'pickup_date'    => $validated['pickup_date'],
                'duration_days'  => $validated['duration_days'],
                'total_price'    => $totalPrice,
                'status'         => 'pending',
            ]);

            Payment::create([
                'rental_id'      => $rental->id,
                'amount'         => $totalPrice,
                'payment_status' => 'unpaid',
            ]);

            $vehicle->update([
                'available_stock' => 0,
                'status'          => 'habis',
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Pesanan berhasil dibuat.',
                'data'    => $rental->load(['vehicle', 'payment']),
            ], 201);
        });
    }

    // PUBLIK: Cek Nota Digital berdasarkan Kode Booking
    public function showBooking(string $code)
    {
        $rental = Rental::with(['vehicle', 'payment'])
            ->where('booking_code', strtoupper($code))
            ->first();

        if (!$rental) {
            return response()->json([
                'success' => false,
                'message' => 'Kode booking tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => $rental,
        ]);
    }

    // ADMIN (TOKEN): Konfirmasi Pembayaran QRIS
    public function confirmPayment(string $code)
    {
        $rental = Rental::with('payment')->where('booking_code', strtoupper($code))->firstOrFail();

        if ($rental->payment) {
            $rental->payment->update([
                'payment_status' => 'paid',
                'paid_at'        => now(),
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Pembayaran dinyatakan sah.',
            'data'    => $rental->fresh(['vehicle', 'payment']),
        ]);
    }

    // ADMIN (TOKEN): Selesaikan Sewa & Kembalikan Stok Unit
    public function confirmReturn(string $code)
    {
        return DB::transaction(function () use ($code) {
            $rental = Rental::with('vehicle')->where('booking_code', strtoupper($code))->firstOrFail();

            $rental->update(['status' => 'completed']);

            if ($rental->vehicle) {
                $rental->vehicle->update([
                    'available_stock' => 1,
                    'status'          => 'tersedia',
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Unit berhasil dikembalikan dan kembali siap disewa.',
                'data'    => $rental->fresh(['vehicle', 'payment']),
            ]);
        });
    }

    // PUBLIK: Unggah Foto Bukti Pembayaran QRIS
    public function uploadPaymentProof(Request $request, string $code)
    {
        $request->validate([
            'payment_proof' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $rental = Rental::with('payment')
            ->where('booking_code', strtoupper($code))
            ->first();

        if (!$rental) {
            return response()->json([
                'success' => false,
                'message' => 'Kode booking tidak ditemukan.',
            ], 404);
        }

        if ($rental->payment?->payment_status === 'paid' || $rental->status === 'completed') {
            return response()->json([
                'success' => false,
                'message' => 'Pembayaran untuk transaksi ini sudah lunas.',
            ], 409);
        }

        // Hapus file bukti lama jika penyewa mengunggah ulang
        $oldProof = $rental->payment_proof ?? $rental->payment?->proof_image;
        if (!empty($oldProof) && !str_starts_with($oldProof, 'http')) {
            Storage::disk('public')->delete($oldProof);
        }

        $path = $request->file('payment_proof')->store('payment-proofs', 'public');

        // Sinkronkan ke tabel rentals & payments sesuai kolom yang tersedia
        if (Schema::hasColumn('rentals', 'payment_proof')) {
            $rental->update(['payment_proof' => $path]);
        }

        if ($rental->payment) {
            $paymentData = ['payment_status' => 'pending'];
            if (Schema::hasColumn('payments', 'proof_image')) {
                $paymentData['proof_image'] = $path;
            }
            $rental->payment->update($paymentData);
        }

        return response()->json([
            'success' => true,
            'message' => 'Bukti pembayaran berhasil diunggah. Menunggu verifikasi admin.',
            'data'    => [
                'booking_code'      => $rental->booking_code,
                'payment_proof_url' => asset('storage/' . $path),
                'payment_status'    => $rental->payment?->payment_status ?? 'pending',
            ],
        ]);
    }

    // ADMIN (TOKEN): Konfirmasi Pengambilan Unit & Upload Bukti Jaminan
    public function confirmPickup(Request $request, string $code)
    {
        $validated = $request->validate([
            'collateral_type' => ['required', 'string', 'max:100'],
            'collateral_file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
        ]);

        $rental = Rental::with(['vehicle', 'payment'])
            ->where('booking_code', strtoupper($code))
            ->first();

        if (!$rental) {
            return response()->json([
                'success' => false,
                'message' => 'Kode booking tidak ditemukan.',
            ], 404);
        }

        // Pastikan pembayaran sudah dikonfirmasi sah sebelum unit diserahkan
        $isPaid = ($rental->payment?->payment_status === 'paid');
        if (!$isPaid) {
            return response()->json([
                'success' => false,
                'message' => 'Pembayaran belum dikonfirmasi sah. Verifikasi pembayaran terlebih dahulu.',
            ], 422);
        }

        // Cegah konfirmasi ganda jika unit sudah diambil atau selesai
        if (in_array(strtolower($rental->status), ['active', 'completed', 'disewa', 'selesai'])) {
            return response()->json([
                'success' => false,
                'message' => 'Unit untuk transaksi ini sudah diambil atau sewa telah selesai.',
            ], 409);
        }

        // Hapus file jaminan lama jika ada
        $oldFile = $rental->collateral_file ?? $rental->collateral_image ?? null;
        if (!empty($oldFile) && !str_starts_with($oldFile, 'http')) {
            Storage::disk('public')->delete($oldFile);
        }

        $path = $request->file('collateral_file')->store('collaterals', 'public');

        $updateData = [
            'status' => 'active',
        ];

        if (Schema::hasColumn('rentals', 'collateral_type')) {
            $updateData['collateral_type'] = $validated['collateral_type'];
        }
        if (Schema::hasColumn('rentals', 'collateral_file')) {
            $updateData['collateral_file'] = $path;
        } elseif (Schema::hasColumn('rentals', 'collateral_image')) {
            $updateData['collateral_image'] = $path;
        }

        $rental->update($updateData);

        return response()->json([
            'success' => true,
            'message' => 'Unit berhasil diserahkan dan status sewa kini aktif.',
            'data'    => [
                'booking_code'    => $rental->booking_code,
                'status'          => $rental->status,
                'collateral_type' => $validated['collateral_type'],
                'collateral_url'  => asset('storage/' . $path),
                'rental'          => $rental->fresh(['vehicle', 'payment']),
            ],
        ]);
    }
}