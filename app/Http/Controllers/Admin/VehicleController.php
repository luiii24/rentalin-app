<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class VehicleController extends Controller
{
    public function index()
    {
        $categories = Category::orderBy('id')->get();
        $vehicles   = Vehicle::with('category')->orderBy('id')->get();

        return view('admin.vehicles', compact('categories', 'vehicles'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'                    => ['required', 'string', 'max:150'],
            'category_id'             => ['required', 'exists:categories,id'],
            'price_per_day'           => ['required', 'numeric', 'min:0'],
            'spec'                    => ['required', 'string', 'max:255'],
            'images.*'                => ['nullable', 'image', 'max:5120'],
            'units'                   => ['required', 'array', 'min:1'],
            'units.*.license_plate'   => ['required', 'string', 'max:30'],
            'units.*.color_year'      => ['nullable', 'string', 'max:100'],
            'units.*.status'          => ['required', 'in:tersedia,maintenance,disewa'],
        ]);

        $disk          = config('filesystems.default', 'public');
        $originalName  = trim((string) ($request->input('original_name') ?: $request->input('name')));
        $existingGroup = Vehicle::whereRaw('LOWER(TRIM(name)) = ?', [strtolower($originalName)])->get();

        $imagePaths = $existingGroup->first()?->images ?? [];
        if ($request->hasFile('images')) {
            $uploaded = [];
            foreach ($request->file('images') as $file) {
                $uploaded[] = $file->store('vehicles', $disk);
            }
            if (count($uploaded) > 0) {
                $imagePaths = $uploaded;
            }
        }

        $savedVehicles = DB::transaction(function () use ($request, $existingGroup, $imagePaths) {
            $keptIds = [];
            $records = [];

            foreach ($request->input('units', []) as $idx => $unitData) {
                $unitId   = !empty($unitData['unit_id']) ? (int) $unitData['unit_id'] : null;
                $plate    = strtoupper(trim((string) ($unitData['license_plate'] ?? '')));
                $colorYr  = trim((string) ($unitData['color_year'] ?? ''));
                $uiStatus = $unitData['status'] ?? 'tersedia';

                if ($plate === '' || $plate === '-') {
                    $plate = 'UNIT-' . strtoupper(Str::random(5)) . '-' . ($idx + 1);
                }

                $fullSpec = trim((string) $request->input('spec'));
                if ($colorYr !== '') {
                    $fullSpec .= ' | ' . $colorYr;
                }

                $vehicle = $unitId ? Vehicle::find($unitId) : null;
                if (!$vehicle) {
                    $vehicle = Vehicle::where('license_plate', $plate)->first();
                }

                $hasActiveRental = $vehicle ? $vehicle->rentals()->where('status', 'active')->exists() : false;
                if ($hasActiveRental || $uiStatus === 'disewa') {
                    $dbStatus   = 'habis';
                    $availStock = 0;
                } else {
                    $dbStatus   = $uiStatus === 'maintenance' ? 'maintenance' : 'tersedia';
                    $availStock = $dbStatus === 'tersedia' ? 1 : 0;
                }

                $payload = [
                    'category_id'     => (int) $request->input('category_id'),
                    'name'            => trim((string) $request->input('name')),
                    'license_plate'   => $plate,
                    'spec'            => $fullSpec,
                    'price_per_day'   => (int) $request->input('price_per_day'),
                    'total_stock'     => 1,
                    'available_stock' => $availStock,
                    'status'          => $dbStatus,
                    'images'          => $imagePaths,
                ];

                if ($vehicle) {
                    $vehicle->update($payload);
                } else {
                    $vehicle = Vehicle::create($payload);
                }

                $keptIds[] = $vehicle->id;
                $records[] = $vehicle->fresh('category');
            }

            if ($existingGroup->isNotEmpty()) {
                $toDelete = $existingGroup->whereNotIn('id', $keptIds);
                foreach ($toDelete as $oldUnit) {
                    if (!$oldUnit->rentals()->where('status', 'active')->exists()) {
                        $oldUnit->delete();
                    }
                }
            }

            return $records;
        });

        $first     = $savedVehicles[0];
        $category  = $first->category;
        $rawImages = is_array($first->images) ? $first->images : [];
        $imageUrls = collect($rawImages)
            ->map(fn ($img) => str_starts_with($img, 'http') ? $img : Storage::disk($disk)->url(ltrim($img, '/')))
            ->values()
            ->all();

        $groupPayload = [
            'id'            => $first->id,
            'group_key'     => strtolower(trim($first->name)),
            'name'          => $first->name,
            'category_id'   => $first->category_id,
            'category_name' => $category?->name ?? 'Umum',
            'category_slug' => $category?->slug ?? 'all',
            'price_per_day' => (int) $first->price_per_day,
            'spec'          => $first->clean_spec ?? explode(' | ', $first->spec ?? '')[0],
            'images'        => $rawImages,
            'image_urls'    => $imageUrls,
            'units'         => collect($savedVehicles)->map(function ($u) {
                return [
                    'unit_id'       => $u->id,
                    'license_plate' => $u->license_plate,
                    'color_year'    => $u->color_year ?? (explode(' | ', $u->spec ?? '')[1] ?? ''),
                    'status'        => $u->status === 'habis' ? 'disewa' : $u->status,
                ];
            })->values()->all(),
        ];

        if ($request->expectsJson()) {
            return response()->json([
                'success'          => true,
                'message'          => 'Data armada dan daftar unit berhasil disimpan ke database.',
                'old_group_key'    => strtolower($originalName),
                'group'            => $groupPayload,
                'destroy_url'      => route('admin.vehicles.destroy', $first->id),
            ]);
        }

        return redirect()
            ->route('admin.vehicles.index')
            ->with('success', 'Data armada dan daftar unit berhasil disimpan ke database.');
    }

    public function destroy(Request $request, $id)
    {
        $target = Vehicle::findOrFail($id);
        $groupKey = strtolower(trim($target->name));
        $groupUnits = Vehicle::whereRaw('LOWER(TRIM(name)) = ?', [$groupKey])->get();

        foreach ($groupUnits as $unit) {
            if ($unit->rentals()->where('status', 'active')->exists()) {
                $msg = "Armada {$target->name} ({$unit->license_plate}) masih dalam masa sewa aktif.";
                if ($request->expectsJson()) {
                    return response()->json(['success' => false, 'message' => $msg], 422);
                }
                return back()->with('error', $msg);
            }
        }

        Vehicle::whereIn('id', $groupUnits->pluck('id'))->delete();
        $msg = "Armada {$target->name} beserta seluruh unitnya berhasil dihapus.";

        if ($request->expectsJson()) {
            return response()->json([
                'success'   => true,
                'message'   => $msg,
                'group_key' => $groupKey,
            ]);
        }

        return back()->with('success', $msg);
    }

    public function storeCategory(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:categories,name'],
        ]);

        $baseSlug = Str::slug($validated['name']) ?: 'kategori';
        $slug     = $baseSlug;
        $counter  = 2;

        while (Category::where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $counter++;
        }

        $category = Category::create([
            'name' => trim($validated['name']),
            'slug' => $slug,
        ]);

        return response()->json([
            'success'  => true,
            'category' => $category,
        ]);
    }

    public function updateCategory(Request $request, Category $category)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('categories', 'name')->ignore($category->id),
            ],
        ]);

        $baseSlug = Str::slug($validated['name']) ?: $category->slug;
        $slug     = $baseSlug;
        $counter  = 2;

        while (Category::where('slug', $slug)->where('id', '!=', $category->id)->exists()) {
            $slug = $baseSlug . '-' . $counter++;
        }

        $category->update([
            'name' => trim($validated['name']),
            'slug' => $slug,
        ]);

        return response()->json([
            'success'  => true,
            'category' => $category,
        ]);
    }

    public function destroyCategory(Category $category)
    {
        if ($category->vehicles()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Kategori tidak bisa dihapus karena masih digunakan oleh armada.',
            ], 422);
        }

        $category->delete();

        return response()->json(['success' => true]);
    }
}