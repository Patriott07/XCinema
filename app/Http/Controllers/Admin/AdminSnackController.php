<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Snack;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class AdminSnackController extends Controller
{
    public function index(): View
    {
        $snacks = Snack::orderBy('is_active', 'desc')
            ->orderBy('price')
            ->get();

        return view('admin.snacks.index', ['snacks' => $snacks]);
    }

    public function create(): View
    {
        return view('admin.snacks.form', ['snack' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        if ($image = $this->handleImage($request)) {
            $data['image_url'] = $image;
        }

        Snack::create($data + ['is_active' => $request->boolean('is_active')]);

        return redirect()->route('admin.snacks.index')
            ->with('status', 'Menu snack berhasil ditambahkan.');
    }

    public function edit(Snack $snack): View
    {
        return view('admin.snacks.form', ['snack' => $snack]);
    }

    public function update(Request $request, Snack $snack): RedirectResponse
    {
        $data = $this->validated($request);

        if ($image = $this->handleImage($request)) {
            $this->deleteLocalImage($snack->image_url);
            $data['image_url'] = $image;
        } elseif ($request->boolean('remove_image')) {
            $this->deleteLocalImage($snack->image_url);
            $data['image_url'] = null;
        }

        $snack->update($data + ['is_active' => $request->boolean('is_active')]);

        return redirect()->route('admin.snacks.index')
            ->with('status', 'Menu snack berhasil diperbarui.');
    }

    public function destroy(Snack $snack): RedirectResponse
    {
        if ($snack->bookingSnacks()->exists()) {
            return redirect()->route('admin.snacks.index')
                ->with('status', 'Menu tidak bisa dihapus karena sudah pernah dipesan.');
        }

        $this->deleteLocalImage($snack->image_url);
        $snack->delete();

        return redirect()->route('admin.snacks.index')
            ->with('status', 'Menu snack berhasil dihapus.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'emoji' => ['nullable', 'string', 'max:10'],
            'description' => ['nullable', 'string', 'max:500'],
            'price' => ['required', 'integer', 'min:1', 'max:1000000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'image_url' => ['nullable', 'url', 'max:1000'],
        ]);
    }

    private function handleImage(Request $request): ?string
    {
        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('snack-images', 'public');

            return Storage::url($path);
        }

        if ($request->filled('image_url')) {
            return $request->input('image_url');
        }

        return null;
    }

    private function deleteLocalImage(?string $imageUrl): void
    {
        if (! $imageUrl || ! str_contains($imageUrl, '/storage/snack-images/')) {
            return;
        }

        $relative = str_replace(Storage::url('/'), '', $imageUrl);
        Storage::disk('public')->delete($relative);
    }
}
