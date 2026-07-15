{{-- Shared dish form fields. Expects optional $dish for edit mode. --}}
@php($dish = $dish ?? null)

<div class="grid gap-4 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <label for="name" class="form-label">Dish name</label>
        <input id="name" type="text" name="name" value="{{ old('name', $dish?->name) }}" required class="form-input-base">
        @error('name')
            <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="category" class="form-label">Category</label>
        <select id="category" name="category" required class="form-input-base">
            @foreach (\App\Models\Dish::CATEGORIES as $cat)
                <option value="{{ $cat }}" @selected(old('category', $dish?->category) === $cat)>{{ ucfirst($cat) }}</option>
            @endforeach
        </select>
        @error('category')
            <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="difficulty" class="form-label">Difficulty</label>
        <select id="difficulty" name="difficulty" required class="form-input-base">
            @foreach (\App\Models\Dish::DIFFICULTIES as $level)
                <option value="{{ $level }}" @selected(old('difficulty', $dish?->difficulty ?? 'medium') === $level)>{{ ucfirst($level) }}</option>
            @endforeach
        </select>
        @error('difficulty')
            <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="prep_time_minutes" class="form-label">Prep time (minutes)</label>
        <input id="prep_time_minutes" type="number" min="1" name="prep_time_minutes"
            value="{{ old('prep_time_minutes', $dish?->prep_time_minutes) }}" class="form-input-base">
        @error('prep_time_minutes')
            <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="cook_time_minutes" class="form-label">Cook time (minutes)</label>
        <input id="cook_time_minutes" type="number" min="1" name="cook_time_minutes"
            value="{{ old('cook_time_minutes', $dish?->cook_time_minutes) }}" class="form-input-base">
        @error('cook_time_minutes')
            <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="servings" class="form-label">Servings</label>
        <input id="servings" type="number" min="1" name="servings" value="{{ old('servings', $dish?->servings) }}" class="form-input-base">
        @error('servings')
            <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="image" class="form-label">
            Photo @if ($dish) <span class="text-gray-400">(leave empty to keep current)</span> @endif
        </label>
        <input id="image" type="file" name="image" accept="image/*" @required(!$dish)
            class="block w-full text-sm text-gray-500 file:mr-4 file:rounded-lg file:border-0 file:bg-brand-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-brand-700 hover:file:bg-brand-100 dark:text-gray-400">
        @error('image')
            <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
        @enderror
    </div>

    <div class="sm:col-span-2">
        <label for="video_url" class="form-label">YouTube video link <span class="text-gray-400">(optional)</span></label>
        <input id="video_url" type="url" name="video_url" value="{{ old('video_url', $dish?->video_url) }}"
            placeholder="https://www.youtube.com/watch?v=..." class="form-input-base">
        @error('video_url')
            <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
        @enderror
    </div>

    <div class="sm:col-span-2">
        <label for="description" class="form-label">Description</label>
        <textarea id="description" name="description" rows="3" required class="form-input-base"
            placeholder="A short story about this dish...">{{ old('description', $dish?->description) }}</textarea>
        @error('description')
            <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="ingredients" class="form-label">Ingredients <span class="text-gray-400">(one per line)</span></label>
        <textarea id="ingredients" name="ingredients" rows="6" required class="form-input-base"
            placeholder="500g hilsa fish&#10;2 tbsp mustard oil">{{ old('ingredients', $dish?->ingredients) }}</textarea>
        @error('ingredients')
            <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="spices" class="form-label">Spices <span class="text-gray-400">(one per line)</span></label>
        <textarea id="spices" name="spices" rows="6" required class="form-input-base"
            placeholder="Turmeric&#10;Mustard seeds&#10;Green chilli">{{ old('spices', $dish?->spices) }}</textarea>
        @error('spices')
            <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
        @enderror
    </div>

    <div class="sm:col-span-2">
        <label for="steps" class="form-label">Cooking steps <span class="text-gray-400">(one per line)</span></label>
        <textarea id="steps" name="steps" rows="8" required class="form-input-base"
            placeholder="Marinate the fish with turmeric and salt...">{{ old('steps', $dish?->steps) }}</textarea>
        @error('steps')
            <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
        @enderror
    </div>
</div>
