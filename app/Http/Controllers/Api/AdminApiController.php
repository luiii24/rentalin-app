<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AdminApiController extends Controller
{
    public function dashboard()
    {
        $stats = [
            'revenue'     => (int) Payment::where('payment_status', 'paid')->sum('amount'),
            'rented'      => (int) Rental::where('status', 'active')->count(),
            'pending'     => (int) Rental::where('status', 'pending')->count(),
            'available'   => (int) Vehicle::where('status', 'tersedia')->sum('available_stock'),
            'maintenance' => (int) Vehicle::where('status', 'maintenance')->count(),
            'total_fleet' => (int) Vehicle::count(),
        ];

        $recentRentals = Rental::with(['vehicle', 'payment'])
            ->latest('id')
            ->take(5)
            ->get()
            ->map(fn ($r) => $this->formatRentalItem($r));

        return response()->json([
            'success' => true,
            'data'    => [
                'stats'          => $stats,
                'recent_rentals' => $recentRentals,
                'store_qris_url' => $this->getStoreQrisUrl(),
            ],
        ]);
    }

    public function uploadQris(Request $request)
    {
        $request->validate([
            'qris_image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        foreach (Storage::disk('public')->files('settings') as $file) {
            if (str_starts_with(basename($file), 'store-qris.')) {
                Storage::disk('public')->delete($file);
            }
        }

        $ext = strtolower($request->file('qris_image')->getClientOriginalExtension() ?: 'png');
        $request->file('qris_image')->storeAs('settings', 'store-qris.' . $ext, 'public');

        return response()->json([
            'success'        => true,
            'message'        => 'Foto QRIS pembayaran berhasil diperbarui dan otomatis tampil di semua Nota Digital.',
            'store_qris_url' => $this->getStoreQrisUrl(),
        ]);
    }

    public function resetQris()
    {
        foreach (Storage::disk('public')->files('settings') as $file) {
            if (str_starts_with(basename($file), 'store-qris.')) {
                Storage::disk('public')->delete($file);
            }
        }

        return response()->json([
            'success'        => true,
            'message'        => 'Foto QRIS dikembalikan ke QRIS default.',
            'store_qris_url' => null,
        ]);
    }

    public function transactions()
    {
        $rentals = Rental::with(['vehicle', 'payment'])
            ->latest('id')
            ->get()
            ->map(fn ($r) => $this->formatRentalItem($r));

        return response()->json([
            'success' => true,
            'data'    => $rentals,
        ]);
    }

    public function confirmPayment(string $code)
    {
        $rental = Rental::with('payment')
            ->where('booking_code', strtoupper(trim($code)))
            ->firstOrFail();

        $payment = $rental->payment ?? Payment::create([
            'rental_id'      => $rental->id,
            'payment_method' => 'QRIS',
            'amount'         => $rental->total_price,
            'payment_status' => 'unpaid',
        ]);

        if (empty($payment->proof_image)) {
            return response()->json([
                'success' => false,
                'message' => 'Penyewa belum mengunggah foto bukti pembayaran QRIS.',
            ], 422);
        }

        if ($payment->payment_status !== 'paid') {
            $payment->update([
                'payment_status' => 'paid',
                'paid_at'        => now(),
            ]);

            if (Auth::check()) {
                $rental->update(['admin_id' => Auth::id()]);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Pembayaran QRIS berhasil diverifikasi sah.',
        ]);
    }

    public function rejectPayment(string $code)
    {
        $rental = Rental::with(['payment', 'vehicle'])
            ->where('booking_code', strtoupper(trim($code)))
            ->firstOrFail();

        if ($rental->payment?->payment_status === 'paid') {
            return response()->json([
                'success' => false,
                'message' => 'Pembayaran yang sudah dinyatakan sah tidak dapat ditolak.',
            ], 422);
        }

        DB::transaction(function () use ($rental) {
            if ($rental->payment) {
                $rawMethod = (string) ($rental->payment->payment_method ?? '');
                $proofPath = str_contains($rawMethod, '|')
                    ? trim(explode('|', $rawMethod, 2)[1])
                    : null;

                $rental->payment->update([
                    'payment_method' => $proofPath ? ('QRIS_REJECTED|' . $proofPath) : 'QRIS_REJECTED',
                    'payment_status' => 'expired',
                    'paid_at'        => null,
                ]);
            }

            if (Auth::check()) {
                $rental->update(['admin_id' => Auth::id()]);
            }

            if ($rental->vehicle && $rental->vehicle->status !== 'maintenance') {
                $rental->vehicle->update([
                    'available_stock' => 1,
                    'status'          => 'tersedia',
                ]);
            }
        });

        return response()->json([
            'success' => true,
            'message' => "Pembayaran nota {$rental->booking_code} ditolak secara permanen dan stok unit telah dikembalikan.",
        ]);
    }

    public function confirmPickup(Request $request, string $code)
    {
        $validated = $request->validate([
            'collateral_type' => ['required', 'string', 'max:100'],
            'collateral_file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ]);

        $rental = Rental::with(['payment', 'vehicle'])
            ->where('booking_code', strtoupper(trim($code)))
            ->firstOrFail();

        if ($rental->payment?->payment_status !== 'paid') {
            return response()->json([
                'success' => false,
                'message' => 'Konfirmasi pembayaran terlebih dahulu sebelum menyerahkan unit.',
            ], 422);
        }

        DB::transaction(function () use ($request, $validated, $rental) {
            foreach (Storage::disk('public')->files('collaterals') as $oldFile) {
                if (str_starts_with(basename($oldFile), $rental->booking_code . '__')) {
                    Storage::disk('public')->delete($oldFile);
                }
            }

            $safeType = Str::slug($validated['collateral_type'], '_');
            $ext      = strtolower($request->file('collateral_file')->getClientOriginalExtension() ?: 'jpg');
            $filename = $rental->booking_code . '__' . $safeType . '.' . $ext;

            $request->file('collateral_file')->storeAs('collaterals', $filename, 'public');

            $rental->update([
                'ktp_verified' => true,
                'status'       => 'active',
                'admin_id'     => Auth::id() ?? $rental->admin_id,
            ]);

            if ($rental->vehicle) {
                $rental->vehicle->update([
                    'available_stock' => 0,
                    'status'          => 'habis',
                ]);
            }
        });

        return response()->json([
            'success'         => true,
            'message'         => 'Unit berhasil diserahkan dan dokumen jaminan tersimpan.',
            'collateral_type' => $validated['collateral_type'],
        ]);
    }

    public function confirmReturn(string $code)
    {
        $rental = Rental::with('vehicle')
            ->where('booking_code', strtoupper(trim($code)))
            ->firstOrFail();

        if ($rental->status !== 'active') {
            return response()->json([
                'success' => false,
                'message' => 'Transaksi ini tidak dalam status sedang disewa.',
            ], 422);
        }

        DB::transaction(function () use ($rental) {
            $rental->update([
                'status'   => 'completed',
                'admin_id' => Auth::id() ?? $rental->admin_id,
            ]);

            if ($rental->vehicle && $rental->vehicle->status !== 'maintenance') {
                $rental->vehicle->update([
                    'available_stock' => 1,
                    'status'          => 'tersedia',
                ]);
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Pengembalian unit selesai. Stok armada otomatis tersedia kembali.',
        ]);
    }

    private function formatRentalItem(Rental $r): array
    {
        $statusRaw   = strtolower($r->status ?? 'pending');
        $isCompleted = $statusRaw === 'completed';
        $isPickedUp  = in_array($statusRaw, ['active', 'completed', 'disewa', 'aktif', 'selesai']);
        $isPaid      = ($r->payment?->payment_status === 'paid') || $isPickedUp;

        $rawMethod   = (string) ($r->payment?->payment_method ?? '');
        $isRejected  = !$isPaid && (
            str_starts_with($rawMethod, 'QRIS_REJECTED') ||
            ($r->payment?->payment_status === 'expired') ||
            $statusRaw === 'cancelled'
        );

        $proofRaw = $r->payment?->proof_image;
        if (empty($proofRaw) && str_contains($rawMethod, '|')) {
            $proofRaw = trim(explode('|', $rawMethod, 2)[1]) ?: null;
        }
        $proofUrl = !empty($proofRaw)
            ? ((str_starts_with($proofRaw, 'http') || str_starts_with($proofRaw, 'data:')) ? $proofRaw : asset('storage/' . $proofRaw))
            : null;

        return [
            'id'              => $r->id,
            'booking_code'    => $r->booking_code,
            'customer_name'   => $r->customer_name,
            'customer_phone'  => $r->customer_phone,
            'vehicle_name'    => $r->vehicle?->name ?? 'Unit Armada',
            'license_plate'   => $r->vehicle?->license_plate ?? '',
            'pickup_date'     => $r->pickup_date ? Carbon::parse($r->pickup_date)->format('Y-m-d H:i:s') : date('Y-m-d H:i:s'),
            'duration_days'   => (int) $r->duration_days,
            'total_amount'    => (int) $r->total_price,
            'payment_proof'   => $proofUrl,
            'is_paid'         => $isPaid,
            'is_rejected'     => $isRejected,
            'is_picked_up'    => $isPickedUp,
            'is_completed'    => $isCompleted,
            'collateral_type' => $r->collateral_type ?? null,
        ];
    }

    private function getStoreQrisUrl(): ?string
    {
        foreach (Storage::disk('public')->files('settings') as $file) {
            if (str_starts_with(basename($file), 'store-qris.')) {
                return asset('storage/' . $file) . '?v=' . Storage::disk('public')->lastModified($file);
            }
        }

        return null;
    }
}