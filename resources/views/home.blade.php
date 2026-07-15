@extends('layouts.app')

@section('title', 'Home')

@section('content')
    {{-- Hero --}}
    <section class="rounded-2xl bg-gradient-to-br from-brand-600 to-brand-800 px-6 py-16 text-center text-white sm:py-24">
        <h1 class="text-3xl font-bold sm:text-5xl">Authentic Bengali Recipes</h1>
        <p class="mx-auto mt-4 max-w-2xl text-brand-100 sm:text-lg">
            Discover, share and rate traditional Bengali dishes &mdash; from everyday veg meals to festive desserts.
        </p>
        <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
            <a href="{{ route('dishes.index') }}" class="btn-primary !bg-white !text-brand-700 hover:!bg-brand-50">Browse Recipes</a>
            @guest
                <a href="{{ route('register') }}" class="btn-secondary !border-white/40 !bg-transparent !text-white hover:!bg-white/10">Join the community</a>
            @else
                <a href="{{ route('dishes.create') }}" class="btn-secondary !border-white/40 !bg-transparent !text-white hover:!bg-white/10">Share a Recipe</a>
            @endguest
        </div>
    </section>

    {{-- Top rated --}}
    @if ($topRated->isNotEmpty())
        <section class="mt-12">
            <h2 class="mb-4 text-2xl font-bold">Top Rated</h2>
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($topRated as $dish)
                    @include('partials.dish-card', ['dish' => $dish])
                @endforeach
            </div>
        </section>
    @endif

    {{-- Latest --}}
    <section class="mt-12">
        <div class="mb-4 flex items-center justify-between">
            <h2 class="text-2xl font-bold">Latest Recipes</h2>
            <a href="{{ route('dishes.index') }}" class="text-sm font-medium text-brand-600 hover:underline dark:text-brand-400">View all &rarr;</a>
        </div>

        @if ($latestDishes->isEmpty())
            <p class="text-gray-500 dark:text-gray-400">No recipes yet. Be the first to share one!</p>
        @else
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($latestDishes as $dish)
                    @include('partials.dish-card', ['dish' => $dish])
                @endforeach
            </div>
        @endif
    </section>
@endsection
