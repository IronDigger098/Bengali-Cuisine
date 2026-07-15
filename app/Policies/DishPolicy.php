<?php

namespace App\Policies;

use App\Models\Dish;
use App\Models\User;

class DishPolicy
{
    /**
     * Admins can do anything.
     */
    public function before(User $user, string $ability): ?bool
    {
        return $user->isAdmin() ? true : null;
    }

    public function update(User $user, Dish $dish): bool
    {
        return $user->id === $dish->user_id;
    }

    public function delete(User $user, Dish $dish): bool
    {
        return $user->id === $dish->user_id;
    }
}
