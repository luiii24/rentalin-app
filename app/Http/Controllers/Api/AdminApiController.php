<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AdminApiController extends Controller
{
    private const STORE_QRIS_CACHE_KEY = 'rentalin:store_qris_url';

    private function storageUrl(?string $path): ?string
    {
        if (!$path) {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, 'data:')) {
            return $path;
        }

        $disk = config('filesystems.default', 'public');

        return Storage::disk($disk)->url(ltrim($path, '/'));
    }

    public function dashboard()
    {
        $stats = [
            'revenue'     => (int) Payment::where('payment_status', 'paid')->sum('amount'),
            'rented'      => (int) Vehicle::where('status', 'habis')->count(),
            'pending'     => (int) Rental::where('status', 'pending')->count(),
            'available'   => (int) Vehicle::where('status', 'tersedia')->sum('available_stock'),
            'maintenance' => (int) Vehicle::where('status', 'maintenance')->count(),
            'total_fleet' => (int) Vehicle::count(),
        ];

        $rawRentals    = Rental::with(['vehicle.category', 'payment'])
            ->latest('id')
            ->take(5)
            ->get();

        $itemsMap      = $this->preloadRentalItemsMap($rawRentals);
        $recentRentals = $rawRentals->map(fn ($r) => $this->formatRentalItem($r, $itemsMap));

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

        $disk = config('filesystems.default', 'public');

        try {
            foreach (Storage::disk($disk)->files('settings') as $file) {
                if (str_starts_with(basename($file), 'store-qris.')) {
                    Storage::disk($disk)->delete($file);
                }
            }
        } catch (\Throwable $e) {
            // Abaikan jika folder settings belum ada di bucket
        }

        $ext        = strtolower($request->file('qris_image')->getClientOriginalExtension() ?: 'png');
        $storedPath = $request->file('qris_image')->storeAs('settings', 'store-qris.' . $ext, $disk);
        $freshUrl   = $this->storageUrl($storedPath) . '?v=' . time();

        Cache::put(self::STORE_QRIS_CACHE_KEY, $freshUrl, now()->addHours(6));

        return response()->json([
            'success'        => true,
            'message'        => 'Foto QRIS pembayaran berhasil diperbarui dan otomatis tampil di semua Nota Digital.',
            'store_qris_url' => $freshUrl,
        ]);
    }

    public function resetQris()
    {
        $disk = config('filesystems.default', 'public');

        try {
            foreach (Storage::disk($disk)->files('settings') as $file) {
                if (str_starts_with(basename($file), 'store-qris.')) {
                    Storage::disk($disk)->delete($file);
                }
            }
        } catch (\Throwable $e) {
            //
        }

        Cache::put(self::STORE_QRIS_CACHE_KEY, '__NONE__', now()->addHours(6));

        return response()->json([
            'success'        => true,
            'message'        => 'Foto QRIS dikembalikan ke QRIS default.',
            'store_qris_url' => null,
        ]);
    }

    public function transactions()
    {
        $rawRentals = Rental::with(['vehicle.category', 'payment'])
            ->latest('id')
            ->get();

        $itemsMap = $this->preloadRentalItemsMap($rawRentals);
        $rentals  = $rawRentals->map(fn ($r) => $this->formatRentalItem($r, $itemsMap));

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

        $rawMethod = (string) ($payment->payment_method ?? '');
        $proofRaw  = $payment->proof_image;
        if (empty($proofRaw) && str_contains($rawMethod, '|')) {
            $proofRaw = trim(explode('|', $rawMethod, 2)[1]) ?: null;
        }

        if (empty($proofRaw)) {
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

            foreach ($this->getRentalVehicles($rental) as $vehicle) {
                if ($vehicle->status !== 'maintenance') {
                    $vehicle->update([
                        'available_stock' => 1,
                        'status'          => 'tersedia',
                    ]);
                }
            }
        });

        return response()->json([
            'success' => true,
            'message' => "Pembayaran nota {$rental->booking_code} ditolak secara permanen dan seluruh stok unit telah dikembalikan.",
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

        $pickedUpNow = now();
        $disk        = config('filesystems.default', 'public');

        DB::transaction(function () use ($request, $validated, $rental, $pickedUpNow, $disk) {
            $safeType = Str::slug($validated['collateral_type'], '_');
            $ext      = strtolower($request->file('collateral_file')->getClientOriginalExtension() ?: 'jpg');
            $filename = $rental->booking_code . '__' . $safeType . '.' . $ext;

            $request->file('collateral_file')->storeAs('collaterals', $filename, $disk);

            // Simpan jenis jaminan di cache permanen agar daftar transaksi tidak perlu memindai S3
            Cache::forever('rentalin:collateral:' . $rental->booking_code, $validated['collateral_type']);

            $updateData = [
                'ktp_verified' => true,
                'status'       => 'active',
                'admin_id'     => Auth::id() ?? $rental->admin_id,
                'updated_at'   => $pickedUpNow,
            ];

            if (Schema::hasColumn('rentals', 'picked_up_at')) {
                $updateData['picked_up_at'] = $pickedUpNow;
            }
            if (Schema::hasColumn('rentals', 'collateral_type')) {
                $updateData['collateral_type'] = $validated['collateral_type'];
            }

            $rental->update($updateData);
            $rental->touch();

            foreach ($this->getRentalVehicles($rental) as $vehicle) {
                $vehicle->update([
                    'available_stock' => 0,
                    'status'          => 'habis',
                ]);
            }
        });

        return response()->json([
            'success'         => true,
            'message'         => 'Unit berhasil diserahkan dan dokumen jaminan tersimpan.',
            'collateral_type' => $validated['collateral_type'],
            'picked_up_at'    => $pickedUpNow->format('Y-m-d H:i:s'),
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

            foreach ($this->getRentalVehicles($rental) as $vehicle) {
                if ($vehicle->status !== 'maintenance') {
                    $vehicle->update([
                        'available_stock' => 1,
                        'status'          => 'tersedia',
                    ]);
                }
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Pengembalian unit selesai. Seluruh stok armada otomatis tersedia kembali.',
        ]);
    }

    private function getRentalVehicles(Rental $rental): Collection
    {
        $vehicleIds = collect();

        if ($this->hasRentalItemsTable()) {
            $vehicleIds = DB::table('rental_items')
                ->where('rental_id', $rental->id)
                ->pluck('vehicle_id');
        }

        if ($rental->vehicle_id) {
            $vehicleIds->push($rental->vehicle_id);
        }

        $uniqueIds = $vehicleIds->filter()->unique()->values()->all();
        if (empty($uniqueIds)) {
            return collect();
        }

        return Vehicle::with('category')->whereIn('id', $uniqueIds)->get();
    }

    private function hasRentalItemsTable(): bool
    {
        static $exists = null;
        if ($exists === null) {
            $exists = Schema::hasTable('rental_items');
        }

        return $exists;
    }

    /**
     * Batch-load seluruh rental_items & vehicles sekali saja sebelum loop formatRentalItem()
     * untuk menghindari N+1 SQL queries.
     */
    private function preloadRentalItemsMap(Collection $rentals): array
    {
        if ($rentals->isEmpty() || !$this->hasRentalItemsTable()) {
            return [];
        }

        $rentalIds = $rentals->pluck('id')->all();
        $rows      = DB::table('rental_items')
            ->whereIn('rental_id', $rentalIds)
            ->orderBy('id')
            ->get();

        if ($rows->isEmpty()) {
            return [];
        }

        $vehicles = Vehicle::with('category')
            ->whereIn('id', $rows->pluck('vehicle_id')->unique()->all())
            ->get()
            ->keyBy('id');

        $rentalsById = $rentals->keyBy('id');
        $grouped     = [];

        foreach ($rows->groupBy('rental_id') as $rentalId => $itemRows) {
            $r = $rentalsById->get($rentalId);

            $grouped[$rentalId] = $itemRows->map(function ($row) use ($vehicles, $r) {
                $v         = $vehicles->get($row->vehicle_id);
                $qty       = max(1, (int) ($row->quantity ?? $row->qty ?? 1));
                $duration  = max(1, (int) ($row->duration_days ?? $r?->duration_days ?? 1));
                $unitPrice = (int) ($row->price_per_day ?? $row->daily_price ?? $row->price ?? $v?->price_per_day ?? 0);
                $subtotal  = (int) ($row->subtotal ?? $row->total_price ?? ($unitPrice * $duration * $qty));

                return [
                    'id'            => (int) $row->id,
                    'vehicle_id'    => (int) $row->vehicle_id,
                    'vehicle_name'  => $v?->name ?? 'Unit Armada',
                    'license_plate' => $v?->license_plate ?? '',
                    'category_name' => $v?->category?->name ?? 'Unit',
                    'quantity'      => $qty,
                    'price_per_day' => $unitPrice,
                    'duration_days' => $duration,
                    'subtotal'      => $subtotal,
                ];
            })->values()->all();
        }

        return $grouped;
    }

    private function formatRentalItem(Rental $r, array $preloadedItemsMap = []): array
    {
        $statusRaw   = strtolower($r->status ?? 'pending');
        $isCompleted = $statusRaw === 'completed';
        $isPickedUp  = in_array($statusRaw, ['active', 'completed', 'disewa', 'aktif', 'selesai'], true);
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
        $proofUrl = $this->storageUrl($proofRaw);

        // Tanpa S3 files() loop: ambil dari kolom DB, cache, atau fallback default
        $collateralType = $r->collateral_type ?? null;
        if (empty($collateralType) && $isPickedUp) {
            $collateralType = Cache::get('rentalin:collateral:' . $r->booking_code)
                ?? 'Dokumen Jaminan Terverifikasi';
        }

        $items     = $preloadedItemsMap[$r->id] ?? $this->buildFallbackItemList($r);
        $unitCount = max(1, (int) collect($items)->sum('quantity'));

        $primaryName  = $items[0]['vehicle_name'] ?? ($r->vehicle?->name ?? 'Unit Armada');
        $vehicleLabel = $unitCount > 1
            ? "{$primaryName} (+" . ($unitCount - 1) . ' unit lainnya)'
            : $primaryName;

        $platesLabel = collect($items)
            ->pluck('license_plate')
            ->filter()
            ->implode(', ');
        if ($platesLabel === '') {
            $platesLabel = $r->vehicle?->license_plate ?? '';
        }

        $pickedUpAt = null;
        if ($isPickedUp) {
            $rawPicked  = $r->picked_up_at ?? $r->updated_at;
            $pickedUpAt = $rawPicked ? Carbon::parse($rawPicked)->format('Y-m-d H:i:s') : null;
        }

        return [
            'id'              => $r->id,
            'booking_code'    => $r->booking_code,
            'customer_name'   => $r->customer_name,
            'customer_phone'  => $r->customer_phone,
            'status'          => $r->status ?? 'pending',
            'vehicle_name'    => $vehicleLabel,
            'license_plate'   => $platesLabel,
            'unit_count'      => $unitCount,
            'items'           => $items,
            'pickup_date'     => $r->pickup_date ? Carbon::parse($r->pickup_date)->format('Y-m-d H:i:s') : date('Y-m-d H:i:s'),
            'picked_up_at'    => $pickedUpAt,
            'duration_days'   => (int) $r->duration_days,
            'total_amount'    => (int) $r->total_price,
            'payment_proof'   => $proofUrl,
            'is_paid'         => $isPaid,
            'is_rejected'     => $isRejected,
            'is_picked_up'    => $isPickedUp,
            'is_completed'    => $isCompleted,
            'collateral_type' => $collateralType,
        ];
    }

    private function buildFallbackItemList(Rental $r): array
    {
        if (!$r->vehicle) {
            return [];
        }

        $duration  = max(1, (int) ($r->duration_days ?? 1));
        $unitPrice = (int) ($r->vehicle->price_per_day ?? 0);

        return [[
            'id'            => 0,
            'vehicle_id'    => (int) $r->vehicle->id,
            'vehicle_name'  => $r->vehicle->name,
            'license_plate' => $r->vehicle->license_plate ?? '',
            'category_name' => $r->vehicle->category?->name ?? 'Unit',
            'quantity'      => 1,
            'price_per_day' => $unitPrice,
            'duration_days' => $duration,
            'subtotal'      => (int) ($r->total_price ?: ($unitPrice * $duration)),
        ]];
    }

    private function getStoreQrisUrl(): ?string
    {
        $cached = Cache::remember(self::STORE_QRIS_CACHE_KEY, now()->addHours(6), function () {
            $disk = config('filesystems.default', 'public');
            try {
                foreach (Storage::disk($disk)->files('settings') as $file) {
                    if (str_starts_with(basename($file), 'store-qris.')) {
                        return $this->storageUrl($file) . '?v=' . time();
                    }
                }
            } catch (\Throwable $e) {
                return '__NONE__';
            }

            return '__NONE__';
        });

        return $cached === '__NONE__' ? null : $cached;
    }
}