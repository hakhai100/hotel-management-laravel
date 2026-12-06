<?php

namespace App\Http\Controllers;

use App\Models\HotelReview;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class HotelReviewController extends Controller
{
    public function index(Request $request)
    {
        $role = $request->user()->role_name ?? '';
        if (!in_array($role, ['Admin', 'Cashier'], true)) {
            abort(403);
        }

        $starFilter = (int) $request->query('stars', 0);

        $reviews = HotelReview::with(['user', 'room'])
            ->when($starFilter >= 1 && $starFilter <= 5, fn ($q) => $q->where('rating', $starFilter))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $avgRating = round((float) (HotelReview::avg('rating') ?? 0), 1);
        $totalReviews = HotelReview::count();
        $unreadReviews = Schema::hasColumn('hotel_reviews', 'is_read')
            ? HotelReview::where('is_read', false)->count()
            : 0;

        return view('reviews.index', compact(
            'reviews',
            'avgRating',
            'totalReviews',
            'unreadReviews',
            'starFilter'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'room_id' => ['nullable', 'exists:rooms,id'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:500'],
        ]);

        $payload = [
            'user_id' => $request->user()->id ?? null,
            'room_id' => !empty($validated['room_id']) ? (int) $validated['room_id'] : null,
            'rating' => (int) $validated['rating'],
            'comment' => $validated['comment'] ?? null,
        ];

        if (Schema::hasColumn('hotel_reviews', 'is_read')) {
            $payload['is_read'] = false;
        }

        HotelReview::create($payload);

        return back()->with('success', 'Thank you for submitting your rating!');
    }

    public function toggleRead(Request $request, HotelReview $review)
    {
        $role = $request->user()->role_name ?? '';
        if (!in_array($role, ['Admin', 'Cashier'], true)) {
            abort(403);
        }

        if (!Schema::hasColumn('hotel_reviews', 'is_read')) {
            return back()->with('error', 'Column is_read មិនទាន់មានក្នុង database ទេ។ សូមរត់ php artisan migrate ជាមុន។');
        }

        $nextState = !((bool) $review->is_read);
        $review->update(['is_read' => $nextState]);

        return back()->with(
            'success',
            $nextState ? 'បានសម្គាល់ Review ថា READ រួចរាល់។' : 'បានប្តូរ Review ទៅ UNREAD វិញ។'
        );
    }

    public function markAllRead(Request $request)
    {
        $role = $request->user()->role_name ?? '';
        if (!in_array($role, ['Admin', 'Cashier'], true)) {
            abort(403);
        }

        if (Schema::hasColumn('hotel_reviews', 'is_read')) {
            HotelReview::where('is_read', false)->update(['is_read' => true]);
        }

        return back()->with('success', 'បានសម្គាល់ Reviews ទាំងអស់ថា READ រួចរាល់។');
    }
}