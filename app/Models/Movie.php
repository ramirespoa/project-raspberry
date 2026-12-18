<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Movie extends Model
{
    protected $fillable = [
        'year',
        'title',
        'winner',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'winner' => 'boolean',
        ];
    }

    public function producers(): BelongsToMany
    {
        return $this->belongsToMany(Producer::class, 'movie_producer');
    }
}
