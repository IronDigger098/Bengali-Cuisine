<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $myDishes = $user->dishes()
            ->withAvg('reviews', 'rating')
            ->withCount('favoritedBy')
            ->latest()
            ->get();

        $favorites = $user->favorites()
            ->with('user')
            ->withAvg('reviews', 'rating')
            ->latest('favorites.created_at')
            ->get();

        $stats = [
            'dishes' => $myDishes->count(),
            'favorites_received' => $myDishes->sum('favorited_by_count'),
            'reviews_written' => $user->reviews()->count(),
        ];

        return view('dashboard', compact('myDishes', 'favorites', 'stats'));
    }
}
