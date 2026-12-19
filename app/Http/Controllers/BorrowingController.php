<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Book;
use App\Models\Borrowing;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BorrowingController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->only(['q', 'status', 'from', 'to']);

        $borrowings = Borrowing::with(['book', 'member'])
            ->when($filters['q'] ?? null, function ($query, $term) {
                $query->where(function ($w) use ($term) {
                    $w->whereHas('member', fn ($m) => $m->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%"))
                        ->orWhereHas('book', fn ($b) => $b->where('title', 'like', "%{$term}%")->orWhere('isbn', 'like', "%{$term}%"));
                });
            })
            ->when(($filters['status'] ?? null) === 'borrowed', fn ($q) => $q->active())
            ->when(($filters['status'] ?? null) === 'overdue', fn ($q) => $q->overdue())
            ->when(($filters['status'] ?? null) === 'returned', fn ($q) => $q->whereNotNull('returned_at'))
            ->when($filters['from'] ?? null, fn ($q, $d) => $q->whereDate('borrowed_at', '>=', $d))
            ->when($filters['to'] ?? null, fn ($q, $d) => $q->whereDate('borrowed_at', '<=', $d))
            ->latest('borrowed_at')->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('borrowings.index', [
            'borrowings' => $borrowings,
            'filters' => $filters,
            'hasFilters' => collect($filters)->filter()->isNotEmpty(),
            'counts' => [
                'borrowed' => Borrowing::active()->count(),
                'overdue' => Borrowing::overdue()->count(),
                'returned' => Borrowing::whereNotNull('returned_at')->count(),
            ],
        ]);
    }

    public function export(Request $request)
    {
        $filters = $request->only(['q', 'status', 'from', 'to']);

        $borrowings = Borrowing::with(['book', 'member'])
            ->when($filters['q'] ?? null, function ($query, $term) {
                $query->where(function ($w) use ($term) {
                    $w->whereHas('member', fn ($m) => $m->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%"))
                        ->orWhereHas('book', fn ($b) => $b->where('title', 'like', "%{$term}%")->orWhere('isbn', 'like', "%{$term}%"));
                });
            })
            ->when(($filters['status'] ?? null) === 'borrowed', fn ($q) => $q->active())
            ->when(($filters['status'] ?? null) === 'overdue', fn ($q) => $q->overdue())
            ->when(($filters['status'] ?? null) === 'returned', fn ($q) => $q->whereNotNull('returned_at'))
            ->when($filters['from'] ?? null, fn ($q, $d) => $q->whereDate('borrowed_at', '>=', $d))
            ->when($filters['to'] ?? null, fn ($q, $d) => $q->whereDate('borrowed_at', '<=', $d))
            ->latest('borrowed_at')->latest('id')
            ->get();

        $filename = 'lumina-library-borrowings-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($borrowings) {
            $file = fopen('php://output', 'w');

            // UTF-8 BOM for better Excel compatibility.
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($file, [
                'Borrowing ID',
                'Book Title',
                'ISBN',
                'Member Name',
                'Member Email',
                'Borrowed Date',
                'Due Date',
                'Returned Date',
                'Status',
            ]);

            foreach ($borrowings as $borrowing) {
                $status = $borrowing->isReturned()
                    ? 'Returned'
                    : ($borrowing->due_at->lt(today()) ? 'Overdue' : 'On Loan');

                fputcsv($file, [
                    $borrowing->id,
                    $borrowing->book?->title ?? 'Deleted book',
                    $borrowing->book?->isbn ?? '',
                    $borrowing->member?->name ?? 'Deleted member',
                    $borrowing->member?->email ?? '',
                    $borrowing->borrowed_at?->format('Y-m-d'),
                    $borrowing->due_at?->format('Y-m-d'),
                    $borrowing->returned_at?->format('Y-m-d') ?? '',
                    $status,
                ]);
            }

            fclose($file);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function create(Request $request)
    {
        return view('borrowings.create', [
            'members' => User::orderBy('name')->get(['id', 'name', 'email']),
            'books' => Book::where('available_copies', '>', 0)->orderBy('title')->get(['id', 'title', 'author', 'available_copies']),
            'selectedBook' => $request->query('book'),
            'selectedMember' => $request->query('member'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'user_id' => 'required|exists:users,id',
            'book_id' => 'required|exists:books,id',
            'borrowed_at' => 'required|date|before_or_equal:today',
            'due_at' => 'required|date|after_or_equal:borrowed_at',
        ], [
            'borrowed_at.before_or_equal' => 'The borrow date cannot be in the future.',
            'due_at.after_or_equal' => 'The due date cannot be before the borrow date.',
        ]);

        $borrowing = DB::transaction(function () use ($data) {
            $book = Book::lockForUpdate()->findOrFail($data['book_id']);

            if ($book->available_copies < 1) {
                throw ValidationException::withMessages([
                    'book_id' => "No copies of \"{$book->title}\" are available right now.",
                ]);
            }

            $alreadyHasIt = Borrowing::active()
                ->where('book_id', $book->id)
                ->where('user_id', $data['user_id'])
                ->exists();

            if ($alreadyHasIt) {
                throw ValidationException::withMessages([
                    'book_id' => 'This member already has a copy of this book and has not returned it yet.',
                ]);
            }

            $book->decrement('available_copies');

            return Borrowing::create($data + ['issued_by' => auth()->id()])->load(['book', 'member']);
        });

        ActivityLog::record(
            'borrowing.created',
            "Lent \"{$borrowing->book->title}\" to {$borrowing->member->name}, due {$borrowing->due_at->format('M j, Y')}."
        );

        return redirect()->route('borrowings.index')
            ->with('success', "\"{$borrowing->book->title}\" lent to {$borrowing->member->name}. Due {$borrowing->due_at->format('M j, Y')}.");
    }

    public function returnBook(Borrowing $borrowing)
    {
        $result = DB::transaction(function () use ($borrowing) {
            $fresh = Borrowing::lockForUpdate()->with(['book', 'member'])->findOrFail($borrowing->id);

            if ($fresh->isReturned()) {
                return null;
            }

            $fresh->update(['returned_at' => today()]);
            $fresh->book()->increment('available_copies');

            return $fresh->refresh();
        });

        if (! $result) {
            return back()->with('error', 'This book was already returned.');
        }

        $late = $result->daysOverdue();
        $lateText = $late > 0 ? " It was {$late} day" . ($late === 1 ? '' : 's') . ' overdue.' : '';

        ActivityLog::record(
            'borrowing.returned',
            "{$result->member->name} returned \"{$result->book->title}\".{$lateText}"
        );

        return back()->with('success', "\"{$result->book->title}\" returned.{$lateText}");
    }
}
