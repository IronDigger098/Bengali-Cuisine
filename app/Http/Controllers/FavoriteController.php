<?php

namespace App\Http\Controllers;

use App\Models\Dish;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    public function toggle(Request $request, Dish $dish): RedirectResponse
    {
        $result = $request->user()->favorites()->toggle($dish->id);

        $message = count($result['attached']) > 0
            ? 'Added to your favorites.'
            : 'Removed from your favorites.';

        return back()->with('success', $message);
    }
}
