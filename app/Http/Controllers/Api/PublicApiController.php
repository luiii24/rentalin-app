<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PublicApiController extends Controller
{
    private function groupVehiclesGeneral(Collection $rawVehicles): Collection
    {
        return $rawVehicles
            ->groupBy(fn ($v) => strtolower(trim((string) $v->name)))
            ->map(function (Collection $units) {
                $availableUnits = $units->filter(fn ($u) => $u->status === 'tersedia');
                $primaryUnit    = $availableUnits->first() ?? $units->first();

                $unitWithImages = $units->first(fn ($u) => is_array($u->images) && count($u->images) > 0);
                $images         = $unitWithImages ? $unitWithImages->images : [];
                $imageUrls      = collect($images)->map(fn ($img) => str_starts_with($img, 'http') ? $img : asset('storage/' . $img))->values()->all();

                $cleanSpec  = trim(explode(' | ', (string) ($primaryUnit->spec ?? ''))[0]);
                $availCount = $availableUnits->count();
                $totalCount = $units->count();
                $category   = $primaryUnit->category;

                return [
                    'id'                 => $primaryUnit->id,
                    'available_unit_ids' => $availableUnits->pluck('id')->values()->all(),
                    'name'               => $primaryUnit->name,
                    'license_plate'      => $primaryUnit->license_plate,
                    'spec'               => $cleanSpec,
                    'clean_spec'         => $cleanSpec,
                    'price_per_day'      => (int) $primaryUnit->price_per_day,
                    'total_stock'        => $totalCount,
                    'available_stock'    => $availCount,
                    'status'             => $availCount > 0 ? 'tersedia' : 'habis',
                    'images'             => $images,
                    'image_urls'         => $imageUrls,
                    'category_id'        => $primaryUnit->category_id,
                    'category'           => [
                        'id'   => $category?->id ?? 0,
                        'name' => $category?->name ?? 'Umum',
                        'slug' => $category?->slug ?? 'all',
                    ],
                ];
            })
            ->sortBy(fn ($item) => $item['available_stock'] > 0 ? 0 : 1)
            ->values();
    }

    public function catalog()
    {
        $categories  = Category::orderBy('id')->get();
        $rawVehicles = Vehicle::with('category')->orderBy('id')->get();
        $vehicles    = $this->groupVehiclesGeneral($rawVehicles);

        return response()->json([
            'success' => true,
            'data'    => [
                'categories' => $categories,
                'vehicles'   => $vehicles,
            ],
        ]);
    }

    public function storeBooking(Request $request)
    {
        $validated = $request->validate([
            'vehicle_id'     => ['required', 'exists:vehicles,id'],
            'customer_name'  => ['required', 'string', 'max:150'],
            'customer_phone' => ['required', 'string', 'max:30'],
            'pickup_date'    => ['required', 'date'],
            'pickup_time'    => ['nullable', 'string', 'max:10'],
            'duration_days'  => ['required', 'integer', 'min:1', 'max:365'],
        ]);

        $pickupDateTime = Carbon::parse($validated['pickup_date']);
        if (!empty($validated['pickup_time'])) {
            $pickupDateTime = Carbon::parse($validated['pickup_date'] . ' ' . $validated['pickup_time']);
        }

        $rental = DB::transaction(function () use ($validated, $pickupDateTime) {
            $requestedVehicle = Vehicle::findOrFail($validated['vehicle_id']);

            $vehicle = Vehicle::where('id', $requestedVehicle->id)
                ->where('status', 'tersedia')
                ->lockForUpdate()
                ->first();

            if (!$vehicle) {
                $vehicle = Vehicle::whereRaw('LOWER(TRIM(name)) = ?', [strtolower(trim($requestedVehicle->name))])
                    ->where('status', 'tersedia')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->first();
            }

            if (!$vehicle || $vehicle->available_stock < 1) {
                return null;
            }

            $durationDays = (int) $validated['duration_days'];
            $totalPrice   = $vehicle->price_per_day * $durationDays;

            $rental = Rental::create([
                'vehicle_id'     => $vehicle->id,
                'customer_name'  => trim($validated['customer_name']),
                'customer_phone' => trim($validated['customer_phone']),
                'pickup_date'    => $pickupDateTime,
                'duration_days'  => $durationDays,
                'total_price'    => $totalPrice,
                'ktp_verified'   => false,
                'status'         => 'pending',
            ]);

            Payment::create([
                'rental_id'      => $rental->id,
                'payment_method' => 'QRIS',
                'amount'         => $totalPrice,
                'payment_status' => 'unpaid',
            ]);

            $newStock = max(0, $vehicle->available_stock - 1);
            $vehicle->update([
                'available_stock' => $newStock,
                'status'          => $newStock === 0 ? 'habis' : 'tersedia',
            ]);

            return $rental->load(['vehicle.category', 'payment']);
        });

        if (!$rental) {
            return response()->json([
                'success' => false,
                'message' => 'Maaf, seluruh unit untuk armada ini baru saja dipesan atau sedang tidak tersedia.',
            ], 409);
        }

        return response()->json([
            'success'      => true,
            'message'      => 'Pesanan berhasil dibuat.',
            'booking_code' => $rental->booking_code,
            'redirect_url' => route('booking.invoice', $rental->booking_code),
            'data'         => $rental,
        ], 201);
    }

    public function showBooking(string $query)
    {
        $clean = trim($query);
        $rental = Rental::with(['vehicle.category', 'payment'])
            ->where('booking_code', strtoupper($clean))
            ->orWhere('customer_phone', $clean)
            ->latest('id')
            ->first();

        if (!$rental) {
            return response()->json([
                'success' => false,
                'message' => "Nota dengan kode atau nomor \"{$clean}\" tidak ditemukan.",
            ], 404);
        }

        $storeQrisUrl = null;
        foreach (Storage::disk('public')->files('settings') as $file) {
            if (str_starts_with(basename($file), 'store-qris.')) {
                $storeQrisUrl = asset('storage/' . $file) . '?v=' . Storage::disk('public')->lastModified($file);
                break;
            }
        }

        $rawMethod  = (string) ($rental->payment?->payment_method ?? 'QRIS');
        $isRejected = str_starts_with($rawMethod, 'QRIS_REJECTED')
            || $rental->status === 'cancelled'
            || $rental->payment?->payment_status === 'expired';

        $proofRaw = $rental->payment?->proof_image;
        if (!$proofRaw && str_contains($rawMethod, '|')) {
            $proofRaw = trim(explode('|', $rawMethod, 2)[1]) ?: null;
        }

        $proofUrl = $proofRaw
            ? (str_starts_with($proofRaw, 'http') ? $proofRaw : asset('storage/' . $proofRaw))
            : null;

        return response()->json([
            'success' => true,
            'data'    => [
                'rental'              => $rental,
                'payment_proof_url'   => $proofUrl,
                'is_payment_rejected' => $isRejected,
                'store_qris_url'      => $storeQrisUrl,
                'invoice_url'         => route('booking.invoice', $rental->booking_code),
            ],
        ]);
    }

    public function uploadPaymentProof(Request $request, string $code)
    {
        $cleanCode = strtoupper(trim($code));
        $rental = Rental::with('payment')
            ->where('booking_code', $cleanCode)
            ->first();

        if (!$rental) {
            return response()->json(['success' => false, 'message' => 'Nota tidak ditemukan.'], 404);
        }

        $payment = $rental->payment ?? Payment::create([
            'rental_id'      => $rental->id,
            'payment_method' => 'QRIS',
            'amount'         => $rental->total_price,
            'payment_status' => 'unpaid',
        ]);

        $isRejected = str_starts_with((string) $payment->payment_method, 'QRIS_REJECTED')
            || $rental->status === 'cancelled'
            || $payment->payment_status === 'expired';

        if ($isRejected) {
            return response()->json([
                'success' => false,
                'message' => 'Nota ini sudah ditolak dan tidak dapat diubah lagi. Silakan buat pesanan baru.',
            ], 403);
        }

        if ($payment->payment_status === 'paid' || !empty($payment->proof_image)) {
            return response()->json([
                'success' => false,
                'message' => 'Bukti pembayaran sudah terkunci dan tidak dapat diubah lagi.',
            ], 409);
        }

        $request->validate([
            'payment_proof' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $path = $request->file('payment_proof')->store('payment_proofs', 'public');

        $payment->update([
            'payment_method' => 'QRIS|' . $path,
        ]);

        return response()->json([
            'success'           => true,
            'message'           => 'Bukti pembayaran berhasil diunggah. Menunggu konfirmasi admin.',
            'payment_proof_url' => asset('storage/' . $path),
        ]);
    }
}