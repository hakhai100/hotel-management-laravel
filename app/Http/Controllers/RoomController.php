<?php

namespace App\Http\Controllers;

use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class RoomController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', '');
        $roomType = trim((string) $request->query('room_type', ''));

        $roomTypes = Room::whereNotNull('room_type')
            ->where('room_type', '!=', '')
            ->distinct()
            ->orderBy('room_type')
            ->pluck('room_type');

        $query = Room::withCount('bookings')
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('room_number', 'like', "%{$search}%")
                        ->orWhere('room_type', 'like', "%{$search}%");
                });
            })
            ->when($status !== '' && $status !== 'ALL', fn ($q) => $q->where('status', $status))
            ->when($roomType !== '' && $roomType !== 'ALL', fn ($q) => $q->where('room_type', $roomType))
            ->latest();

        if ($request->query('export') === 'csv') {
            $rows = $query->get();
            $filename = 'rooms-report-' . now()->format('Y-m-d') . '.csv';

            return response()->stream(function () use ($rows) {
                $out = fopen('php://output', 'w');
                fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF)); // UTF-8 BOM for Excel & Khmer

                fputcsv($out, ['ID', 'Room Number', 'Room Type', 'Price Per Night', 'Status', 'Total Bookings']);

                foreach ($rows as $r) {
                    fputcsv($out, [
                        $r->id,
                        $r->room_number,
                        $r->room_type,
                        number_format((float) $r->price_per_night, 2, '.', ''),
                        $r->status,
                        $r->bookings_count ?? 0,
                    ]);
                }

                fclose($out);
            }, 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            ]);
        }

        $rooms = $query->get();

        return view('rooms.index', compact('rooms', 'roomTypes', 'search', 'status', 'roomType'));
    }

    public function show(Room $room)
    {
        $room->load(['bookings' => fn ($q) => $q->latest()]);

        return view('rooms.show', compact('room'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'room_number' => ['required', 'string', 'max:50', 'unique:rooms,room_number'],
            'room_type' => ['required', 'string', 'max:100'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'price_per_night' => ['required', 'numeric', 'min:0'],
            'status' => ['required', 'in:available,booked,cleaning,dirty,maintenance'],
        ]);

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('rooms', 'public');
        }

        Room::create($validated);

        return back()->with('success', 'បានបន្ថែមបន្ទប់ និងរូបភាពដោយជោគជ័យ។');
    }

    public function update(Request $request, Room $room)
    {
        $validated = $request->validate([
            'room_number' => [
                'required',
                'string',
                'max:50',
                Rule::unique('rooms', 'room_number')->ignore($room->id),
            ],
            'room_type' => ['required', 'string', 'max:100'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'price_per_night' => ['required', 'numeric', 'min:0'],
            'status' => ['required', 'in:available,booked,cleaning,dirty,maintenance'],
        ]);

        if ($request->hasFile('image')) {
            if ($room->image && Storage::disk('public')->exists($room->image)) {
                Storage::disk('public')->delete($room->image);
            }
            $validated['image'] = $request->file('image')->store('rooms', 'public');
        } else {
            unset($validated['image']);
        }

        $room->update($validated);

        return redirect()->route('rooms.index')->with('success', 'បានកែប្រែព័ត៌មានបន្ទប់ដោយជោគជ័យ។');
    }

    public function updateStatus(Request $request, Room $room)
    {
        $validated = $request->validate([
            'status' => ['required', 'in:available,booked,cleaning,dirty,maintenance'],
        ]);

        $room->update($validated);

        return back()->with('success', 'បានកែប្រែស្ថានភាពបន្ទប់។');
    }

    public function destroy(Room $room)
    {
        if ($room->bookings()->exists()) {
            return back()->withErrors([
                'room' => 'មិនអាចលុបបន្ទប់នេះបានទេ ព្រោះមានប្រវត្តិ Booking រួចហើយ។',
            ]);
        }

        if ($room->image && Storage::disk('public')->exists($room->image)) {
            Storage::disk('public')->delete($room->image);
        }

        $room->delete();

        return redirect()->route('rooms.index')->with('success', 'បានលុបបន្ទប់ដោយជោគជ័យ។');
    }
}