<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDishRequest;
use App\Http\Requests\UpdateDishRequest;
use App\Models\Dish;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class DishController extends Controller
{
    public function index(): View
    {
        // Listing, search and filtering are handled by the DishSearch Livewire component.
        return view('dishes.index');
    }

    public function create(): View
    {
        return view('dishes.create');
    }

    public function store(StoreDishRequest $request): RedirectResponse
    {
        $data = $request->safe()->except('image');
        $data['user_id'] = $request->user()->id;
        $data['image'] = $this->storeImage($request->file('image'));

        $dish = Dish::create($data);

        return redirect()
            ->route('dishes.show', $dish)
            ->with('success', 'Recipe published successfully.');
    }

    public function show(Dish $dish): View
    {
        $dish->load(['user', 'reviews.user'])
            ->loadAvg('reviews', 'rating')
            ->loadCount('favoritedBy');

        $userReview = auth()->check()
            ? $dish->reviews->firstWhere('user_id', auth()->id())
            : null;

        return view('dishes.show', compact('dish', 'userReview'));
    }

    public function edit(Dish $dish): View
    {
        $this->authorize('update', $dish);

        return view('dishes.edit', compact('dish'));
    }

    public function update(UpdateDishRequest $request, Dish $dish): RedirectResponse
    {
        $this->authorize('update', $dish);

        $data = $request->safe()->except('image');

        if ($request->hasFile('image')) {
            $this->deleteImage($dish);
            $data['image'] = $this->storeImage($request->file('image'));
        }

        $dish->update($data);

        return redirect()
            ->route('dishes.show', $dish)
            ->with('success', 'Recipe updated successfully.');
    }

    public function destroy(Dish $dish): RedirectResponse
    {
        $this->authorize('delete', $dish);

        $this->deleteImage($dish);
        $dish->delete();

        return redirect()
            ->route('dishes.index')
            ->with('success', 'Recipe deleted.');
    }

    private function storeImage(UploadedFile $image): string
    {
        $filename = uniqid('dish_').'.'.$image->getClientOriginalExtension();
        $image->storeAs('uploads/dishes', $filename, 'public');

        return $filename;
    }

    private function deleteImage(Dish $dish): void
    {
        if ($dish->image) {
            Storage::disk('public')->delete('uploads/dishes/'.$dish->image);
        }
    }
}
