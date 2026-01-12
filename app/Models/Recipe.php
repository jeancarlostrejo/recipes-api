<?php

namespace App\Models;

use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Laravel\Scout\Searchable;

class Recipe extends Model
{
    use Searchable;

    protected $fillable = [
        'title',
        'description',
        'instructions',
        'cuisine',
        'preparation_time',
        'cooking_time',
        'servings',
        'dietary_info'
    ];

    protected function casts(): array
    {
        return [
            'dietary_info' => 'array',
            'preparation_time' => 'integer',
            'cooking_time' => 'integer',
            'servings' => 'integer',
        ];
    }

    public function ingredients(): BelongsToMany
    {
        return $this->belongsToMany(Ingredient::class)->withPivot('quantity', 'unit')->withTimestamps();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    #[Scope]
    protected function withCuisine(Builder $query, $cuisine): void
    {
        $query->where('cuisine', 'LIKE', "%{$cuisine}%");
    }

    #[Scope]
    protected function maxTotalTime(Builder $query, $time): void
    {
        $query->whereRaw('(preparation_time + cooking_time) <= ?', [$time]);
    }

    #[Scope]
    protected function dietary(Builder $query, $dietary): void
    {
        $dietary = Str::of($dietary)->explode(',');

        foreach ($dietary as $info) {
            $query->whereJsonContains('dietary_info', $info);
        }
    }

    #[Scope]
    protected function withIngredient(Builder $query, $ingredientName): void
    {
        $query->whereHas(
            'ingredients',
            fn(Builder $q) => $q->where('name', 'LIKE', "%{$ingredientName}%")
        );
    }

    #[Scope]
    protected function searchTerm(Builder $query, $term): void
    {
        $query->where(function (Builder $q) use ($term) {
            $q->where('title', 'LIKE', "%{$term}%")
                ->orWhere('description', 'LIKE', "%{$term}%")
                ->orWhere('instructions', 'LIKE', "%{$term}%");
        });
    }
}
