<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Dish extends Model
{
    use HasFactory;

    public const CATEGORIES = ['veg', 'non-veg', 'dessert'];

    public const DIFFICULTIES = ['easy', 'medium', 'hard'];

    protected $fillable = [
        'name',
        'slug',
        'category',
        'description',
        'ingredients',
        'spices',
        'steps',
        'prep_time_minutes',
        'cook_time_minutes',
        'servings',
        'difficulty',
        'image',
        'video_url',
        'user_id',
    ];

    protected static function booted(): void
    {
        static::creating(function (Dish $dish) {
            if (blank($dish->slug)) {
                $dish->slug = static::generateUniqueSlug($dish->name);
            }
        });
    }

    public static function generateUniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $counter = 1;

        while (static::where('slug', $slug)->exists()) {
            $slug = $base.'-'.++$counter;
        }

        return $slug;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function favoritedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'favorites')->withTimestamps();
    }

    public function scopeCategory(Builder $query, ?string $category): Builder
    {
        return $query->when(
            $category && in_array($category, self::CATEGORIES, true),
            fn (Builder $q) => $q->where('category', $category)
        );
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        return $query->when($term, function (Builder $q) use ($term) {
            $q->where(function (Builder $inner) use ($term) {
                $inner->where('name', 'like', "%{$term}%")
                    ->orWhere('ingredients', 'like', "%{$term}%")
                    ->orWhere('spices', 'like', "%{$term}%");
            });
        });
    }

    public function getImageUrlAttribute(): string
    {
        if ($this->image && Storage::disk('public')->exists('uploads/dishes/'.$this->image)) {
            return asset('storage/uploads/dishes/'.$this->image);
        }

        return 'https://placehold.co/640x420/fdecd3/b84409?text='.urlencode($this->name);
    }

    /**
     * Convert a YouTube URL (watch, share, or shorts format) into an embeddable URL.
     */
    public function getVideoEmbedUrlAttribute(): ?string
    {
        if (blank($this->video_url)) {
            return null;
        }

        $patterns = [
            '/youtube\.com\/watch\?.*v=([\w-]{11})/',
            '/youtu\.be\/([\w-]{11})/',
            '/youtube\.com\/shorts\/([\w-]{11})/',
            '/youtube\.com\/embed\/([\w-]{11})/',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $this->video_url, $matches)) {
                return 'https://www.youtube-nocookie.com/embed/'.$matches[1];
            }
        }

        return null;
    }

    public function getTotalTimeAttribute(): ?int
    {
        if ($this->prep_time_minutes === null && $this->cook_time_minutes === null) {
            return null;
        }

        return (int) $this->prep_time_minutes + (int) $this->cook_time_minutes;
    }
}
