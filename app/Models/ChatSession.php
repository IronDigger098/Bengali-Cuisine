<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChatSession extends Model
{
    /** Maximum stored constraints; oldest are dropped beyond this. */
    public const MAX_CONSTRAINTS = 15;

    protected $fillable = [
        'user_id',
        'dish_id',
        'constraints',
        'current_step',
        'last_activity_at',
    ];

    protected function casts(): array
    {
        return [
            'constraints' => 'array',
            'last_activity_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function dish(): BelongsTo
    {
        return $this->belongsTo(Dish::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ChatMessage::class);
    }

    public static function findOrStartFor(User $user, Dish $dish): self
    {
        return static::firstOrCreate(
            ['user_id' => $user->id, 'dish_id' => $dish->id],
            ['constraints' => [], 'last_activity_at' => now()],
        );
    }

    /** Merge newly extracted constraints, deduplicated, capped. */
    public function mergeConstraints(array $new): void
    {
        $merged = collect($this->constraints ?? [])
            ->concat($new)
            ->map(fn ($c) => trim(mb_strtolower($c)))
            ->filter()
            ->unique()
            ->take(-self::MAX_CONSTRAINTS)
            ->values()
            ->all();

        $this->constraints = $merged;
    }
}
