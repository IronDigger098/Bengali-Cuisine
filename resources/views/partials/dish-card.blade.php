{{-- Expects: $dish (with user loaded, reviews_avg_rating aggregate) --}}
<article class="card group overflow-hidden transition hover:shadow-md">
    <a href="{{ route('dishes.show', $dish) }}">
        <img src="{{ $dish->image_url }}" alt="{{ $dish->name }}" loading="lazy"
            class="h-48 w-full object-cover transition duration-300 group-hover:scale-105">
    </a>
    <div class="p-4">
        <div class="mb-2 flex items-center justify-between gap-2">
            <span @class([
                'badge',
                'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300' => $dish->category === 'veg',
                'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300' => $dish->category === 'non-veg',
                'bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300' => $dish->category === 'dessert',
            ])>{{ ucfirst($dish->category) }}</span>

            <span class="flex items-center gap-1 text-sm text-amber-500">
                &#9733;
                <span class="font-medium text-gray-700 dark:text-gray-300">
                    {{ $dish->reviews_avg_rating ? number_format($dish->reviews_avg_rating, 1) : 'New' }}
                </span>
            </span>
        </div>

        <a href="{{ route('dishes.show', $dish) }}">
            <h3 class="text-lg font-semibold transition group-hover:text-brand-600 dark:group-hover:text-brand-400">
                {{ $dish->name }}
            </h3>
        </a>

        <p class="mt-1 line-clamp-2 text-sm text-gray-500 dark:text-gray-400">{{ $dish->description }}</p>

        <div class="mt-3 flex items-center justify-between text-xs text-gray-500 dark:text-gray-400">
            <span>By {{ $dish->user->name }}</span>
            <span>{{ $dish->created_at->diffForHumans() }}</span>
        </div>
    </div>
</article>
