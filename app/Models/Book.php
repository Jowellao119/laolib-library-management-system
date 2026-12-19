<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Book extends Model
{
    use HasFactory;

    protected $fillable = [
        'title', 'author', 'isbn', 'publisher', 'year', 'description',
        'cover', 'category_id', 'total_copies', 'available_copies',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'total_copies' => 'integer',
            'available_copies' => 'integer',
        ];
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function borrowings()
    {
        return $this->hasMany(Borrowing::class);
    }

    public function isAvailable(): bool
    {
        return $this->available_copies > 0;
    }

    public function getCoverUrlAttribute(): ?string
    {
        return $this->cover ? asset('storage/' . $this->cover) : null;
    }

    /**
     * Search + filters. All filters combine with AND.
     * Search is grouped so the OR conditions never leak out of the other filters.
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['q'] ?? null, function ($q, $term) {
                $q->where(function ($w) use ($term) {
                    $w->where('title', 'like', "%{$term}%")
                        ->orWhere('author', 'like', "%{$term}%")
                        ->orWhere('isbn', 'like', "%{$term}%");
                });
            })
            ->when($filters['category'] ?? null, function ($q, $category) {
                $category === 'none'
                    ? $q->whereNull('category_id')
                    : $q->where('category_id', $category);
            })
            ->when($filters['year'] ?? null, fn ($q, $year) => $q->where('year', $year))
            ->when(($filters['availability'] ?? null) === 'available', fn ($q) => $q->where('available_copies', '>', 0))
            ->when(($filters['availability'] ?? null) === 'unavailable', fn ($q) => $q->where('available_copies', '<=', 0));
    }

    public function scopeSortBy(Builder $query, ?string $sort): Builder
    {
        return match ($sort) {
            'author' => $query->orderBy('author')->orderBy('title'),
            'newest' => $query->orderByDesc('created_at')->orderByDesc('id'),
            'year' => $query->orderByDesc('year')->orderBy('title'),
            default => $query->orderBy('title'),
        };
    }
}
