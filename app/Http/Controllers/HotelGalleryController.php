<?php

namespace App\Http\Controllers;

use App\Models\HotelGalleryImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class HotelGalleryController extends Controller
{
    public const CATEGORIES = [
        'Rooms',
        'Lobby & Pool',
        'Dining',
        'Exterior',
    ];

    public function store(Request $request)
    {
        if (($request->user()->role_name ?? '') !== 'Admin') {
            abort(403);
        }

        $validated = $request->validate([
            'category' => ['required', 'string', 'max:60'],
            'title' => ['nullable', 'string', 'max:150'],
            'images' => ['required', 'array', 'min:1'],
            'images.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
        ]);

        $uploadedCount = 0;

        foreach ($request->file('images', []) as $file) {
            $path = $file->store('hotel-gallery', 'public');

            HotelGalleryImage::create([
                'category' => $validated['category'],
                'title' => $validated['title'] ?? null,
                'image_path' => $path,
            ]);

            $uploadedCount++;
        }

        return back()->with('success', "បាន Upload រូបភាពចូល Category ({$validated['category']}) ចំនួន {$uploadedCount} រូបដោយជោគជ័យ!");
    }

    public function destroy(Request $request, HotelGalleryImage $galleryImage)
    {
        if (($request->user()->role_name ?? '') !== 'Admin') {
            abort(403);
        }

        if ($galleryImage->image_path && !preg_match('#^https?://#i', (string) $galleryImage->image_path)) {
            $cleanPath = preg_replace('#^storage/#', '', ltrim((string) $galleryImage->image_path, '/'));
            if (Storage::disk('public')->exists($cleanPath)) {
                Storage::disk('public')->delete($cleanPath);
            }
        }

        $galleryImage->delete();

        return back()->with('success', 'បានលុបរូបភាពចេញពី Gallery រួចរាល់។');
    }
}