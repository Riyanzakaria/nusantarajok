<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\VehicleCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class VehicleCategoryController extends Controller
{
    public function index()
    {
        $categories = VehicleCategory::orderBy('name')->get();
        return view('admin.vehicle-categories.index', compact('categories'));
    }

    public function store(Request $request)
    {
        $normalizedName = $this->normalizeName((string) $request->input('name', ''));
        $request->merge(['name' => $normalizedName]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:vehicle_categories,name'],
        ], [
            'name.required' => 'Nama kategori kendaraan wajib diisi.',
            'name.unique'   => 'Nama kategori kendaraan sudah digunakan.',
        ]);

        VehicleCategory::create([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']),
        ]);

        return redirect()->route('admin.vehicle-categories.index')
            ->with('success', 'Kategori kendaraan berhasil ditambahkan.');
    }

    public function update(Request $request, VehicleCategory $vehicleCategory)
    {
        $normalizedName = $this->normalizeName((string) $request->input('name', ''));
        $request->merge(['name' => $normalizedName]);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('vehicle_categories', 'name')->ignore($vehicleCategory->id),
            ],
        ], [
            'name.required' => 'Nama kategori kendaraan wajib diisi.',
            'name.unique'   => 'Nama kategori kendaraan sudah digunakan kategori lain.',
        ]);

        $vehicleCategory->update([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']),
        ]);

        return redirect()->route('admin.vehicle-categories.index')
            ->with('success', 'Kategori kendaraan berhasil diperbarui.');
    }

    public function destroy(VehicleCategory $vehicleCategory)
    {
        if ($vehicleCategory->pricelists()->count() > 0) {
            return redirect()->back()->with('error', 'Kategori ini tidak dapat dihapus karena masih digunakan di Pricelist.');
        }

        $vehicleCategory->delete();

        return redirect()->route('admin.vehicle-categories.index')
            ->with('success', 'Kategori kendaraan berhasil dihapus.');
    }

    private function normalizeName(string $name): string
    {
        return trim((string) preg_replace('/\s+/', ' ', $name));
    }
}
