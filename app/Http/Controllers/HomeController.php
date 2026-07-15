<?php

namespace App\Http\Controllers;

use App\Models\Dish;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $latestDishes = Dish::with('user')
            ->withAvg('reviews', 'rating')
            ->latest()
            ->take(6)
            ->get();

        $topRated = Dish::with('user')
            ->withAvg('reviews', 'rating')
            ->whereHas('reviews')
            ->orderByDesc('reviews_avg_rating')
            ->take(3)
            ->get();

        return view('home', compact('latestDishes', 'topRated'));
    }
}
