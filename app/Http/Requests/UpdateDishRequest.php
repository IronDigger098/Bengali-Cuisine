<?php

namespace App\Http\Requests;

use App\Models\Dish;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDishRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Fine-grained authorization is handled by DishPolicy in the controller.
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::in(Dish::CATEGORIES)],
            'description' => ['required', 'string'],
            'ingredients' => ['required', 'string'],
            'spices' => ['required', 'string'],
            'steps' => ['required', 'string'],
            'prep_time_minutes' => ['nullable', 'integer', 'min:1', 'max:1440'],
            'cook_time_minutes' => ['nullable', 'integer', 'min:1', 'max:1440'],
            'servings' => ['nullable', 'integer', 'min:1', 'max:100'],
            'difficulty' => ['required', Rule::in(Dish::DIFFICULTIES)],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'video_url' => ['nullable', 'url', 'max:255', 'regex:/(youtube\.com|youtu\.be)/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'video_url.regex' => 'The video link must be a YouTube URL.',
        ];
    }
}
