<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Recipe extends Model
{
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
}
