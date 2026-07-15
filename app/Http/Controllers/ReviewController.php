<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReviewRequest;
use App\Models\Dish;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;

class ReviewController extends Controller
{
    public function store(StoreReviewRequest $request, Dish $dish): RedirectResponse
    {
        if ($dish->user_id === $request->user()->id) {
            return back()->with('error', 'You cannot review your own recipe.');
        }

        if ($dish->reviews()->where('user_id', $request->user()->id)->exists()) {
            return back()->with('error', 'You have already reviewed this recipe.');
        }

        $dish->reviews()->create([
            'user_id' => $request->user()->id,
            'rating' => $request->integer('rating'),
            'body' => $request->input('body'),
        ]);

        return back()->with('success', 'Thanks for your review!');
    }

    public function destroy(Review $review): RedirectResponse
    {
        $this->authorize('delete', $review);

        $review->delete();

        return back()->with('success', 'Review removed.');
    }
}
