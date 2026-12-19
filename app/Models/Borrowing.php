<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Borrowing extends Model
{
    protected $fillable = ['book_id', 'user_id', 'issued_by', 'borrowed_at', 'due_at', 'returned_at'];

    protected function casts(): array
    {
        return [
            'borrowed_at' => 'date',
            'due_at' => 'date',
            'returned_at' => 'date',
        ];
    }

    public function book()
    {
        return $this->belongsTo(Book::class);
    }

    public function member()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function issuer()
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('returned_at');
    }

    public function scopeOverdue(Builder $query): Builder
    {
        return $query->whereNull('returned_at')->whereDate('due_at', '<', today());
    }

    public function isReturned(): bool
    {
        return $this->returned_at !== null;
    }

    public function isOverdue(): bool
    {
        return $this->returned_at === null && $this->due_at->lt(today());
    }

    /** Days past the due date (until returned, or until today if still out). */
    public function daysOverdue(): int
    {
        $end = $this->returned_at ?? today();

        return (int) max(0, $this->due_at->diffInDays($end, false));
    }

    /** returned | overdue | borrowed */
    public function getStatusAttribute(): string
    {
        if ($this->isReturned()) {
            return 'returned';
        }

        return $this->isOverdue() ? 'overdue' : 'borrowed';
    }
}
