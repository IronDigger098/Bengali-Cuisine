@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="mb-8 flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-4">
            <img src="{{ auth()->user()->photo_url }}" alt="{{ auth()->user()->name }}"
                class="h-16 w-16 rounded-full object-cover ring-4 ring-brand-500/30">
            <div>
                <h1 class="text-2xl font-bold">Hi, {{ auth()->user()->name }} 👋</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400">{{ '@' . auth()->user()->username }}
                    @if (auth()->user()->isAdmin())
                        <span class="badge ml-1 bg-brand-100 text-brand-800 dark:bg-brand-900/40 dark:text-brand-300">Admin</span>
                    @endif
                </p>
            </div>
        </div>
        <a href="{{ route('dishes.create') }}" class="btn-primary">+ Add Recipe</a>
    </div>

    {{-- Stats --}}
    <div class="grid gap-4 sm:grid-cols-3">
        <div class="card p-6">
            <p class="text-sm text-gray-500 dark:text-gray-400">Recipes shared</p>
            <p class="mt-1 text-3xl font-bold text-brand-600 dark:text-brand-400">{{ $stats['dishes'] }}</p>
        </div>
        <div class="card p-6">
            <p class="text-sm text-gray-500 dark:text-gray-400">Favorites received</p>
            <p class="mt-1 text-3xl font-bold text-brand-600 dark:text-brand-400">{{ $stats['favorites_received'] }}</p>
        </div>
        <div class="card p-6">
            <p class="text-sm text-gray-500 dark:text-gray-400">Reviews written</p>
            <p class="mt-1 text-3xl font-bold text-brand-600 dark:text-brand-400">{{ $stats['reviews_written'] }}</p>
        </div>
    </div>

    {{-- My recipes --}}
    <section class="mt-10">
        <h2 class="mb-4 text-xl font-bold">My Recipes</h2>

        @if ($myDishes->isEmpty())
            <div class="card p-8 text-center text-gray-500 dark:text-gray-400">
                <p>You haven't shared any recipes yet.</p>
                <a href="{{ route('dishes.create') }}" class="btn-primary mt-4">Share your first recipe</a>
            </div>
        @else
            <div class="card overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-700 dark:text-gray-400">
                        <tr>
                            <th class="px-6 py-3">Recipe</th>
                            <th class="px-6 py-3">Category</th>
                            <th class="px-6 py-3">Rating</th>
                            <th class="px-6 py-3">Favorites</th>
                            <th class="px-6 py-3">Published</th>
                            <th class="px-6 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @foreach ($myDishes as $dish)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/40">
                                <td class="px-6 py-4">
                                    <a href="{{ route('dishes.show', $dish) }}" class="font-medium text-brand-600 hover:underline dark:text-brand-400">
                                        {{ $dish->name }}
                                    </a>
                                </td>
                                <td class="px-6 py-4">{{ ucfirst($dish->category) }}</td>
                                <td class="px-6 py-4">
                                    <span class="text-amber-500">&#9733;</span>
                                    {{ $dish->reviews_avg_rating ? number_format($dish->reviews_avg_rating, 1) : '—' }}
                                </td>
                                <td class="px-6 py-4">{{ $dish->favorited_by_count }}</td>
                                <td class="px-6 py-4 text-gray-500 dark:text-gray-400">{{ $dish->created_at->diffForHumans() }}</td>
                                <td class="px-6 py-4">
                                    <div class="flex justify-end gap-3">
                                        <a href="{{ route('dishes.edit', $dish) }}" class="text-brand-600 hover:underline dark:text-brand-400">Edit</a>
                                        <form method="POST" action="{{ route('dishes.destroy', $dish) }}"
                                            onsubmit="return confirm('Delete this recipe permanently?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-500 hover:underline">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    {{-- Favorites --}}
    <section class="mt-10">
        <h2 class="mb-4 text-xl font-bold">My Favorites</h2>

        @if ($favorites->isEmpty())
            <p class="text-sm text-gray-500 dark:text-gray-400">
                No favorites yet — browse <a href="{{ route('dishes.index') }}" class="text-brand-600 hover:underline dark:text-brand-400">recipes</a> and tap the heart.
            </p>
        @else
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($favorites as $dish)
                    @include('partials.dish-card', ['dish' => $dish])
                @endforeach
            </div>
        @endif
    </section>
@endsection
