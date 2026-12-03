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
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;


class PublicApiController extends Controller
{
    private function storageUrl(?string $path): ?string
    {
        if (!$path) {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        $disk = config('filesystems.default', 'public');

        return Storage::disk($disk)->url(ltrim($path, '/'));
    }

    private function groupVehiclesGeneral(Collection $rawVehicles): Collection
    {
        return $rawVehicles
            ->groupBy(fn ($v) => strtolower(trim((string) $v->name)))
            ->map(function (Collection $units) {
                $availableUnits = $units->filter(fn ($u) => $u->status === 'tersedia' && (int) $u->available_stock > 0);
                $primaryUnit    = $availableUnits->first() ?? $units->first();

                $unitWithImages = $units->first(fn ($u) => is_array($u->images) && count($u->images) > 0);
                $images         = $unitWithImages ? $unitWithImages->images : [];
                $imageUrls      = collect($images)
                    ->map(fn ($img) => $this->storageUrl($img))
                    ->filter()
                    ->values()
                    ->all();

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
        $rawItems = $request->input('items');
        if (is_string($rawItems)) {
            $decoded = json_decode($rawItems, true);
            if (is_array($decoded)) {
                $request->merge(['items' => $decoded]);
                $rawItems = $decoded;
            }
        }

        $isMultiItem = is_array($rawItems) && count($rawItems) > 0;

        $rules = [
            'customer_name'        => ['required', 'string', 'max:150'],
            'customer_phone'       => ['required', 'string', 'max:30'],
            'pickup_date'          => ['required', 'date'],
            'pickup_time'          => ['nullable', 'string', 'max:10'],
            'duration_days'        => ['nullable', 'integer', 'min:1', 'max:365'],
        ];

        if ($isMultiItem) {
            $rules['items']                 = ['required', 'array', 'min:1'];
            $rules['items.*.vehicle_id']    = ['required', 'integer', 'exists:vehicles,id'];
            $rules['items.*.qty']           = ['nullable', 'integer', 'min:1', 'max:50'];
            $rules['items.*.quantity']      = ['nullable', 'integer', 'min:1', 'max:50'];
            $rules['items.*.duration_days'] = ['nullable', 'integer', 'min:1', 'max:365'];
        } else {
            $rules['vehicle_id']    = ['required', 'integer', 'exists:vehicles,id'];
            $rules['duration_days'] = ['required', 'integer', 'min:1', 'max:365'];
        }

        $validated = $request->validate($rules);

        $defaultDuration = (int) ($validated['duration_days'] ?? 1);
        $pickupDateTime  = Carbon::parse($validated['pickup_date']);
        if (!empty($validated['pickup_time'])) {
            $pickupDateTime = Carbon::parse($validated['pickup_date'] . ' ' . $validated['pickup_time']);
        }

        $requestedLines = [];
        if ($isMultiItem) {
            foreach ($validated['items'] as $row) {
                $qty      = max(1, (int) ($row['qty'] ?? $row['quantity'] ?? 1));
                $duration = max(1, (int) ($row['duration_days'] ?? $defaultDuration));
                $requestedLines[] = [
                    'vehicle_id'    => (int) $row['vehicle_id'],
                    'qty'           => $qty,
                    'duration_days' => $duration,
                ];
            }
        } else {
            $requestedLines[] = [
                'vehicle_id'    => (int) $validated['vehicle_id'],
                'qty'           => 1,
                'duration_days' => max(1, $defaultDuration),
            ];
        }

        $result = DB::transaction(function () use ($validated, $requestedLines, $pickupDateTime, $defaultDuration) {
            $claimedVehicleIds = [];
            $allocatedUnits    = [];
            $grandTotal        = 0;
            $maxDuration       = $defaultDuration;

            foreach ($requestedLines as $line) {
                $referenceVehicle = Vehicle::find($line['vehicle_id']);
                if (!$referenceVehicle) {
                    return ['error' => 'Salah satu kendaraan tidak ditemukan.'];
                }

                $targetName = strtolower(trim((string) $referenceVehicle->name));
                $neededQty  = $line['qty'];
                $duration   = $line['duration_days'];
                if ($duration > $maxDuration) {
                    $maxDuration = $duration;
                }

                $pickedForLine = collect();

                if (!in_array($referenceVehicle->id, $claimedVehicleIds, true)) {
                    $exactUnit = Vehicle::where('id', $referenceVehicle->id)
                        ->where('status', 'tersedia')
                        ->where('available_stock', '>=', 1)
                        ->lockForUpdate()
                        ->first();

                    if ($exactUnit) {
                        $pickedForLine->push($exactUnit);
                        $claimedVehicleIds[] = $exactUnit->id;
                    }
                }

                $remainingNeeded = $neededQty - $pickedForLine->count();
                if ($remainingNeeded > 0) {
                    $additionalUnits = Vehicle::whereRaw('LOWER(TRIM(name)) = ?', [$targetName])
                        ->where('status', 'tersedia')
                        ->where('available_stock', '>=', 1)
                        ->when(count($claimedVehicleIds) > 0, fn ($q) => $q->whereNotIn('id', $claimedVehicleIds))
                        ->orderBy('id')
                        ->lockForUpdate()
                        ->take($remainingNeeded)
                        ->get();

                    foreach ($additionalUnits as $unit) {
                        $pickedForLine->push($unit);
                        $claimedVehicleIds[] = $unit->id;
                    }
                }

                if ($pickedForLine->count() < $neededQty) {
                    return [
                        'error' => "Maaf, stok untuk armada \"{$referenceVehicle->name}\" tidak mencukupi (tersisa {$pickedForLine->count()} unit tersedia).",
                    ];
                }

                foreach ($pickedForLine as $unit) {
                    $subtotal    = (int) $unit->price_per_day * $duration;
                    $grandTotal += $subtotal;

                    $allocatedUnits[] = [
                        'vehicle'       => $unit,
                        'price_per_day' => (int) $unit->price_per_day,
                        'duration_days' => $duration,
                        'subtotal'      => $subtotal,
                    ];
                }
            }

            $firstUnit = $allocatedUnits[0]['vehicle'];

            $rental = Rental::create([
                'vehicle_id'     => $firstUnit->id,
                'customer_name'  => trim($validated['customer_name']),
                'customer_phone' => trim($validated['customer_phone']),
                'pickup_date'    => $pickupDateTime,
                'duration_days'  => $maxDuration,
                'total_price'    => $grandTotal,
                'ktp_verified'   => false,
                'status'         => 'pending',
            ]);

            Payment::create([
                'rental_id'      => $rental->id,
                'payment_method' => 'QRIS',
                'amount'         => $grandTotal,
                'payment_status' => 'unpaid',
            ]);

            $hasRentalItemsTable = Schema::hasTable('rental_items');
            $itemColumns         = $hasRentalItemsTable ? Schema::getColumnListing('rental_items') : [];

            foreach ($allocatedUnits as $alloc) {
                /** @var Vehicle $unit */
                $unit = $alloc['vehicle'];

                if ($hasRentalItemsTable) {
                    $row = [
                        'rental_id'  => $rental->id,
                        'vehicle_id' => $unit->id,
                    ];

                    if (in_array('quantity', $itemColumns, true)) {
                        $row['quantity'] = 1;
                    }
                    if (in_array('qty', $itemColumns, true)) {
                        $row['qty'] = 1;
                    }
                    if (in_array('price_per_day', $itemColumns, true)) {
                        $row['price_per_day'] = $alloc['price_per_day'];
                    }
                    if (in_array('daily_price', $itemColumns, true)) {
                        $row['daily_price'] = $alloc['price_per_day'];
                    }
                    if (in_array('price', $itemColumns, true)) {
                        $row['price'] = $alloc['price_per_day'];
                    }
                    if (in_array('duration_days', $itemColumns, true)) {
                        $row['duration_days'] = $alloc['duration_days'];
                    }
                    if (in_array('subtotal', $itemColumns, true)) {
                        $row['subtotal'] = $alloc['subtotal'];
                    }
                    if (in_array('total_price', $itemColumns, true)) {
                        $row['total_price'] = $alloc['subtotal'];
                    }
                    if (in_array('created_at', $itemColumns, true)) {
                        $row['created_at'] = now();
                    }
                    if (in_array('updated_at', $itemColumns, true)) {
                        $row['updated_at'] = now();
                    }

                    DB::table('rental_items')->insert($row);
                }

                $newStock = max(0, (int) $unit->available_stock - 1);
                $unit->update([
                    'available_stock' => $newStock,
                    'status'          => $newStock === 0 ? 'habis' : 'tersedia',
                ]);
            }

            return [
                'rental' => $rental->load(['vehicle.category', 'payment']),
                'items'  => $this->buildRentalItemsPayload($rental),
            ];
        });

        if (!empty($result['error'])) {
            return response()->json([
                'success' => false,
                'message' => $result['error'],
            ], 409);
        }

        /** @var Rental $rental */
        $rental = $result['rental'];

        return response()->json([
            'success'      => true,
            'message'      => 'Pesanan berhasil dibuat.',
            'booking_code' => $rental->booking_code,
            'redirect_url' => route('booking.invoice', $rental->booking_code),
            'data'         => $rental,
            'items'        => $result['items'],
        ], 201);
    }

    private function getCachedStoreQrisUrl(): ?string
    {
        $cached = Cache::remember('rentalin:store_qris_url', now()->addHours(6), function () {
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

    public function showBooking(string $query)
    {
        $clean  = trim($query);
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

        $storeQrisUrl = $this->getCachedStoreQrisUrl();

        $rawMethod  = (string) ($rental->payment?->payment_method ?? 'QRIS');
        $isRejected = str_starts_with($rawMethod, 'QRIS_REJECTED')
            || $rental->status === 'cancelled'
            || $rental->payment?->payment_status === 'expired';

        $proofRaw = $rental->payment?->proof_image;
        if (!$proofRaw && str_contains($rawMethod, '|')) {
            $proofRaw = trim(explode('|', $rawMethod, 2)[1]) ?: null;
        }

        $proofUrl = $this->storageUrl($proofRaw);
        $items    = $this->buildRentalItemsPayload($rental);

        return response()->json([
            'success' => true,
            'data'    => [
                'rental'              => $rental,
                'items'               => $items,
                'unit_count'          => count($items),
                'payment_proof_url'   => $proofUrl,
                'is_payment_rejected' => $isRejected,
                'store_qris_url'      => $storeQrisUrl,
                'invoice_url'         => route('booking.invoice', $rental->booking_code),
            ],
        ]);
    }
    //optimize apii
    public function uploadPaymentProof(Request $request, string $code)
    {
        $cleanCode = strtoupper(trim($code));
        $rental    = Rental::with('payment')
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

        $rawMethod  = (string) ($payment->payment_method ?? '');
        $isRejected = str_starts_with($rawMethod, 'QRIS_REJECTED')
            || $rental->status === 'cancelled'
            || $payment->payment_status === 'expired';

        if ($isRejected) {
            return response()->json([
                'success' => false,
                'message' => 'Nota ini sudah ditolak dan tidak dapat diubah lagi. Silakan buat pesanan baru.',
            ], 403);
        }

        $hasExistingProof = !empty($payment->proof_image)
            || (str_contains($rawMethod, '|') && trim(explode('|', $rawMethod, 2)[1]) !== '');

        if ($payment->payment_status === 'paid' || $hasExistingProof) {
            return response()->json([
                'success' => false,
                'message' => 'Bukti pembayaran sudah terkunci dan tidak dapat diubah lagi.',
            ], 409);
        }

        $request->validate([
            'payment_proof' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $disk = config('filesystems.default', 'public');
        $path = $request->file('payment_proof')->store('payment_proofs', $disk);

        $payment->update([
            'payment_method' => 'QRIS|' . $path,
        ]);

        return response()->json([
            'success'           => true,
            'message'           => 'Bukti pembayaran berhasil diunggah. Menunggu konfirmasi admin.',
            'payment_proof_url' => $this->storageUrl($path),
        ]);
    }

    private function buildRentalItemsPayload(Rental $rental): array
    {
        if (Schema::hasTable('rental_items')) {
            $rows = DB::table('rental_items')
                ->where('rental_id', $rental->id)
                ->orderBy('id')
                ->get();

            if ($rows->isNotEmpty()) {
                $vehicles = Vehicle::with('category')
                    ->whereIn('id', $rows->pluck('vehicle_id')->unique()->all())
                    ->get()
                    ->keyBy('id');

                return $rows->map(function ($row) use ($vehicles, $rental) {
                    $v         = $vehicles->get($row->vehicle_id);
                    $qty       = max(1, (int) ($row->quantity ?? $row->qty ?? 1));
                    $duration  = max(1, (int) ($row->duration_days ?? $rental->duration_days ?? 1));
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
        }

        $v = $rental->vehicle;
        if (!$v) {
            return [];
        }

        $duration  = max(1, (int) ($rental->duration_days ?? 1));
        $unitPrice = (int) ($v->price_per_day ?? 0);

        return [[
            'id'            => 0,
            'vehicle_id'    => (int) $v->id,
            'vehicle_name'  => $v->name,
            'license_plate' => $v->license_plate ?? '',
            'category_name' => $v->category?->name ?? 'Unit',
            'quantity'      => 1,
            'price_per_day' => $unitPrice,
            'duration_days' => $duration,
            'subtotal'      => (int) ($rental->total_price ?: ($unitPrice * $duration)),
        ]];
    }
}