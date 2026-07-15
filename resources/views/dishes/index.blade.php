@extends('layouts.app')

@section('title', 'Browse Recipes')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold">Browse Recipes</h1>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Search by name, ingredient or spice — filter by category.</p>
        </div>
        @auth
            <a href="{{ route('dishes.create') }}" class="btn-primary">+ Add Recipe</a>
        @endauth
    </div>

    <livewire:dish-search />
@endsection
