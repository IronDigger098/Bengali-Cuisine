<?php

namespace App\Observers;

use App\Jobs\SyncDishIndex;
use App\Models\Dish;

/**
 * Keeps the AI index in sync without touching DishController.
 */
class DishObserver
{
    public function created(Dish $dish): void
    {
        SyncDishIndex::dispatchAfterResponse($dish->id);
    }

    public function updated(Dish $dish): void
    {
        SyncDishIndex::dispatchAfterResponse($dish->id);
    }

    public function deleted(Dish $dish): void
    {
        SyncDishIndex::dispatchAfterResponse($dish->id, delete: true);
    }
}
