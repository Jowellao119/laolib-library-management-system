<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Borrowing;
use App\Models\Category;
use App\Models\User;

class DashboardController extends Controller
{
    public function index()
    {
        // Last 6 months, oldest first, including months with zero borrowings.
        $start = now()->startOfMonth()->subMonths(5);
        $perMonth = Borrowing::where('borrowed_at', '>=', $start)
            ->get(['borrowed_at'])
            ->groupBy(fn ($b) => $b->borrowed_at->format('Y-m'))
            ->map->count();

        $monthly = collect(range(0, 5))->map(function ($i) use ($start, $perMonth) {
            $month = $start->copy()->addMonths($i);

            return ['label' => $month->format('M'), 'count' => $perMonth->get($month->format('Y-m'), 0)];
        });

        return view('dashboard', [
            'totalBooks' => Book::count(),
            'totalCopies' => (int) Book::sum('total_copies'),
            'totalCategories' => Category::count(),
            'totalMembers' => User::count(),
            'availableCopies' => (int) Book::sum('available_copies'),
            'borrowedCount' => Borrowing::active()->count(),
            'overdueCount' => Borrowing::overdue()->count(),
            'recentBooks' => Book::with('category')->latest()->limit(5)->get(),
            'recentBorrowings' => Borrowing::with(['book', 'member'])->latest()->limit(6)->get(),
            'popularBooks' => Book::withCount('borrowings')->whereHas('borrowings')
                ->orderByDesc('borrowings_count')->orderBy('title')->limit(5)->get(),
            'categoryStats' => Category::withCount('books')->orderByDesc('books_count')->orderBy('name')->get(),
            'uncategorized' => Book::whereNull('category_id')->count(),
            'monthly' => $monthly,
        ]);
    }
}
