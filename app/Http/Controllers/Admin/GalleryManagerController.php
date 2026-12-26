<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Gallery;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class GalleryManagerController extends Controller
{
    public function index()
    {
        $galleries = Gallery::with('category')->latest()->get();
        $categories = Category::all();
        return view('admin.galleries.index', compact('galleries', 'categories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'image'       => ['required', 'image', 'max:2048'],
            'title'       => ['nullable', 'string', 'max:255'],
            'is_featured' => ['boolean'],
        ], [
            'category_id.required' => 'Kategori galeri wajib dipilih.',
            'category_id.exists'   => 'Kategori galeri yang dipilih tidak ditemukan.',
            'image.required'       => 'File foto wajib diunggah.',
            'image.image'          => 'File yang diunggah harus berupa gambar.',
            'image.max'            => 'Ukuran foto maksimal 2MB.',
        ]);

        $path = $request->file('image')->store('galleries', 'public');
        $title = $this->normalizeTitle($validated['title'] ?? null);

        Gallery::create([
            'category_id' => $validated['category_id'],
            'image_url'   => Storage::disk('public')->url($path),
            'title'       => $title,
            'is_featured' => $request->boolean('is_featured'),
        ]);

        return back()->with('success', 'Foto galeri berhasil diunggah.');
    }

    public function update(Request $request, Gallery $gallery)
    {
        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'title'       => ['nullable', 'string', 'max:255'],
            'image'       => ['nullable', 'image', 'max:2048'],
            'is_featured' => ['boolean'],
        ], [
            'category_id.required' => 'Kategori galeri wajib dipilih.',
            'category_id.exists'   => 'Kategori galeri yang dipilih tidak ditemukan.',
            'image.image'          => 'File pengganti harus berupa gambar.',
            'image.max'            => 'Ukuran foto maksimal 2MB.',
        ]);

        $newPath = null;
        $oldUrl = $gallery->image_url;

        try {
            $updateData = [
                'category_id' => $validated['category_id'],
                'title'       => $this->normalizeTitle($validated['title'] ?? null),
                'is_featured' => $request->boolean('is_featured'),
            ];

            if ($request->hasFile('image')) {
                $newPath = $request->file('image')->store('galleries', 'public');
                $updateData['image_url'] = Storage::disk('public')->url($newPath);
            }

            $gallery->update($updateData);
        } catch (\Throwable $e) {
            if ($newPath !== null) {
                Storage::disk('public')->delete($newPath);
            }
            throw $e;
        }

        if ($newPath !== null && $oldUrl) {
            $this->deleteUploadedGalleryFile($oldUrl);
        }

        return back()->with('success', 'Data foto galeri berhasil diperbarui.');
    }

    public function destroy(Gallery $gallery)
    {
        $oldUrl = $gallery->image_url;
        $gallery->delete();

        if ($oldUrl) {
            $this->deleteUploadedGalleryFile($oldUrl);
        }

        return back()->with('success', 'Foto galeri berhasil dihapus.');
    }

    private function normalizeTitle(?string $title): ?string
    {
        if ($title === null) {
            return null;
        }
        $clean = trim((string) preg_replace('/\s+/', ' ', $title));
        return $clean === '' ? null : $clean;
    }

    private function deleteUploadedGalleryFile(string $imageUrl): void
    {
        $prefix = rtrim(Storage::disk('public')->url(''), '/') . '/';
        if (!str_starts_with($imageUrl, $prefix)) {
            return;
        }

        $relativePath = substr($imageUrl, strlen($prefix));
        if (str_starts_with($relativePath, 'galleries/')) {
            Storage::disk('public')->delete($relativePath);
        }
    }
}
