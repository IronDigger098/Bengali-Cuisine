@extends('layouts.app')

@section('title', $dish->name)

@section('content')
    <div class="mx-auto max-w-4xl">
        {{-- Header --}}
        <div class="card overflow-hidden">
            <img src="{{ $dish->image_url }}" alt="{{ $dish->name }}" class="h-72 w-full object-cover sm:h-96">

            <div class="p-6 sm:p-8">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <div class="mb-2 flex flex-wrap items-center gap-2">
                            <span @class([
                                'badge',
                                'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300' => $dish->category === 'veg',
                                'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300' => $dish->category === 'non-veg',
                                'bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300' => $dish->category === 'dessert',
                            ])>{{ ucfirst($dish->category) }}</span>
                            @if ($dish->difficulty)
                                <span class="badge bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300">{{ ucfirst($dish->difficulty) }}</span>
                            @endif
                            @if ($dish->total_time)
                                <span class="badge bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300">&#9202; {{ $dish->total_time }} min</span>
                            @endif
                            @if ($dish->servings)
                                <span class="badge bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300">Serves {{ $dish->servings }}</span>
                            @endif
                        </div>

                        <h1 class="text-3xl font-bold">{{ $dish->name }}</h1>

                        <div class="mt-2 flex items-center gap-3 text-sm text-gray-500 dark:text-gray-400">
                            <img src="{{ $dish->user->photo_url }}" alt="{{ $dish->user->name }}" class="h-7 w-7 rounded-full object-cover">
                            <span>By <strong class="text-gray-700 dark:text-gray-300">{{ $dish->user->name }}</strong></span>
                            <span>&middot;</span>
                            <span>{{ $dish->created_at->diffForHumans() }}</span>
                        </div>

                        <div class="mt-3 flex items-center gap-4 text-sm">
                            <span class="flex items-center gap-1 text-amber-500">
                                &#9733;
                                <strong class="text-gray-800 dark:text-gray-200">
                                    {{ $dish->reviews_avg_rating ? number_format($dish->reviews_avg_rating, 1) : 'No ratings yet' }}
                                </strong>
                                @if ($dish->reviews->count())
                                    <span class="text-gray-500 dark:text-gray-400">({{ $dish->reviews->count() }} {{ Str::plural('review', $dish->reviews->count()) }})</span>
                                @endif
                            </span>
                            <span class="text-gray-500 dark:text-gray-400">&#10084; {{ $dish->favorited_by_count }} {{ Str::plural('favorite', $dish->favorited_by_count) }}</span>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        @auth
                            <form method="POST" action="{{ route('dishes.favorite', $dish) }}">
                                @csrf
                                <button type="submit" class="btn-secondary">
                                    @if (auth()->user()->hasFavorited($dish)) &#10084; Favorited @else &#9825; Favorite @endif
                                </button>
                            </form>
                        @endauth

                        @can('update', $dish)
                            <a href="{{ route('dishes.edit', $dish) }}" class="btn-secondary">Edit</a>
                        @endcan

                        @can('delete', $dish)
                            <form method="POST" action="{{ route('dishes.destroy', $dish) }}"
                                onsubmit="return confirm('Delete this recipe permanently?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-danger">Delete</button>
                            </form>
                        @endcan
                    </div>
                </div>

                <p class="mt-6 text-gray-700 dark:text-gray-300">{{ $dish->description }}</p>

                {{-- Ingredients / Spices / Steps --}}
                <div class="mt-8 grid gap-8 sm:grid-cols-2">
                    @if (trim($dish->ingredients ?? '') !== '')
                        <div>
                            <h2 class="mb-3 text-lg font-semibold">Ingredients</h2>
                            <ul class="space-y-1.5 text-sm text-gray-700 dark:text-gray-300">
                                @foreach (preg_split('/\r\n|\r|\n/', trim($dish->ingredients)) as $line)
                                    @if (trim($line) !== '')
                                        <li class="flex gap-2"><span class="text-brand-500">&#8226;</span> {{ trim($line) }}</li>
                                    @endif
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if (trim($dish->spices ?? '') !== '')
                        <div>
                            <h2 class="mb-3 text-lg font-semibold">Spices</h2>
                            <ul class="space-y-1.5 text-sm text-gray-700 dark:text-gray-300">
                                @foreach (preg_split('/\r\n|\r|\n/', trim($dish->spices)) as $line)
                                    @if (trim($line) !== '')
                                        <li class="flex gap-2"><span class="text-brand-500">&#8226;</span> {{ trim($line) }}</li>
                                    @endif
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>

                @if ($dish->video_embed_url)
                    <div class="mt-8">
                        <h2 class="mb-3 text-lg font-semibold">Video Tutorial</h2>
                        <div class="aspect-video overflow-hidden rounded-xl">
                            <iframe src="{{ $dish->video_embed_url }}" title="Video tutorial for {{ $dish->name }}"
                                class="h-full w-full" frameborder="0" loading="lazy"
                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                allowfullscreen></iframe>
                        </div>
                    </div>
                @endif

                @if (trim($dish->steps ?? '') !== '')
                    <div class="mt-8">
                        <h2 class="mb-3 text-lg font-semibold">Cooking Steps</h2>
                        <ol class="space-y-3 text-sm text-gray-700 dark:text-gray-300">
                            @foreach (preg_split('/\r\n|\r|\n/', trim($dish->steps)) as $step)
                                @if (trim($step) !== '')
                                    <li class="flex gap-3">
                                        <span class="flex h-6 w-6 flex-none items-center justify-center rounded-full bg-brand-100 text-xs font-bold text-brand-700 dark:bg-brand-900/40 dark:text-brand-300">{{ $loop->iteration }}</span>
                                        <span class="pt-0.5">{{ trim($step) }}</span>
                                    </li>
                                @endif
                            @endforeach
                        </ol>
                    </div>
                @endif
            </div>
        </div>

        {{-- Reviews --}}
        <section class="mt-8">
            <h2 class="mb-4 text-xl font-bold">Reviews</h2>

            @auth
                @if ($dish->user_id !== auth()->id() && !$userReview)
                    <form method="POST" action="{{ route('reviews.store', $dish) }}" class="card mb-6 p-6">
                        @csrf
                        <div class="mb-3">
                            <label for="rating" class="form-label">Your rating</label>
                            <select id="rating" name="rating" required class="form-input-base sm:w-48">
                                <option value="">Choose...</option>
                                @for ($i = 5; $i >= 1; $i--)
                                    <option value="{{ $i }}" @selected(old('rating') == $i)>{{ str_repeat('★', $i) }} ({{ $i }})</option>
                                @endfor
                            </select>
                            @error('rating')
                                <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="mb-3">
                            <label for="body" class="form-label">Comment <span class="text-gray-400">(optional)</span></label>
                            <textarea id="body" name="body" rows="3" class="form-input-base" placeholder="How did it turn out?">{{ old('body') }}</textarea>
                            @error('body')
                                <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </div>
                        <button type="submit" class="btn-primary">Submit Review</button>
                    </form>
                @endif
            @else
                <p class="mb-6 text-sm text-gray-500 dark:text-gray-400">
                    <a href="{{ route('login') }}" class="font-medium text-brand-600 hover:underline dark:text-brand-400">Log in</a>
                    to leave a review.
                </p>
            @endauth

            @if ($dish->reviews->isEmpty())
                <p class="text-sm text-gray-500 dark:text-gray-400">No reviews yet.</p>
            @else
                <div class="space-y-4">
                    @foreach ($dish->reviews->sortByDesc('created_at') as $review)
                        <div class="card p-5">
                            <div class="flex items-start justify-between gap-4">
                                <div class="flex items-center gap-3">
                                    <img src="{{ $review->user->photo_url }}" alt="{{ $review->user->name }}" class="h-9 w-9 rounded-full object-cover">
                                    <div>
                                        <p class="text-sm font-semibold">{{ $review->user->name }}</p>
                                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ $review->created_at->diffForHumans() }}</p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-3">
                                    <span class="text-sm text-amber-500">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</span>
                                    @can('delete', $review)
                                        <form method="POST" action="{{ route('reviews.destroy', $review) }}"
                                            onsubmit="return confirm('Delete this review?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs text-red-500 hover:underline">Delete</button>
                                        </form>
                                    @endcan
                                </div>
                            </div>
                            @if ($review->body)
                                <p class="mt-3 text-sm text-gray-700 dark:text-gray-300">{{ $review->body }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>

    {{-- AI Cooking Assistant (logged-in users only) --}}
    @auth
        <livewire:cooking-assistant :dish="$dish" />
    @endauth
@endsection
