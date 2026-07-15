<div>
    {{-- Filters --}}
    <div class="mb-6 grid gap-3 sm:grid-cols-3">
        <div class="sm:col-span-1">
            <label for="search" class="sr-only">Search</label>
            <input id="search" type="search" placeholder="Search recipes, ingredients, spices..."
                wire:model.live.debounce.300ms="search" class="form-input-base">
        </div>

        <div>
            <label for="category" class="sr-only">Category</label>
            <select id="category" wire:model.live="category" class="form-input-base">
                <option value="">All categories</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat }}">{{ ucfirst($cat) }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="sort" class="sr-only">Sort</label>
            <select id="sort" wire:model.live="sort" class="form-input-base">
                <option value="latest">Newest first</option>
                <option value="rating">Highest rated</option>
            </select>
        </div>
    </div>

    {{-- Loading indicator --}}
    <div wire:loading class="mb-4 text-sm text-brand-600 dark:text-brand-400">Searching&hellip;</div>

    {{-- Results --}}
    @if ($dishes->isEmpty())
        <div class="card p-12 text-center text-gray-500 dark:text-gray-400">
            <p class="text-lg font-medium">No recipes found</p>
            <p class="mt-1 text-sm">Try a different search term or category.</p>
        </div>
    @else
        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($dishes as $dish)
                @include('partials.dish-card', ['dish' => $dish])
            @endforeach
        </div>

        <div class="mt-8">
            {{ $dishes->links() }}
        </div>
    @endif
</div>
