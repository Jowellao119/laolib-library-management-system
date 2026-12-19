<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookRequest;
use App\Models\ActivityLog;
use App\Models\Book;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BookController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->only(['q', 'category', 'year', 'availability', 'sort']);

        $books = Book::with('category')
            ->filter($filters)
            ->sortBy($filters['sort'] ?? null)
            ->paginate(10)
            ->withQueryString();

        return view('books.index', [
            'books' => $books,
            'categories' => Category::orderBy('name')->get(),
            'years' => Book::whereNotNull('year')->distinct()->orderByDesc('year')->pluck('year'),
            'filters' => $filters,
            'hasFilters' => collect($filters)->except('sort')->filter()->isNotEmpty(),
        ]);
    }

    public function export(Request $request)
    {
        $filters = $request->only([
            'q',
            'category',
            'year',
            'availability',
            'sort'
        ]);

        $books = Book::with('category')
            ->filter($filters)
            ->sortBy($filters['sort'] ?? null)
            ->get();

        $filename = 'lumina-library-books-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($books) {
            $file = fopen('php://output', 'w');

            // UTF-8 BOM for better Excel compatibility.
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($file, [
                'Book ID',
                'Title',
                'Author',
                'ISBN',
                'Category',
                'Year',
                'Total Copies',
                'Available Copies',
            ]);

            foreach ($books as $book) {
                fputcsv($file, [
                    $book->id,
                    $book->title,
                    $book->author,
                    $book->isbn,
                    $book->category?->name ?? 'Uncategorized',
                    $book->year,
                    $book->total_copies,
                    $book->available_copies,
                ]);
            }

            fclose($file);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function create()
    {
        $categories = Category::orderBy('name')->get();

        return view('books.create', compact('categories'));
    }

    public function store(StoreBookRequest $request)
    {
        $data = $request->validated();
        $data['available_copies'] = $data['total_copies'];

        if ($request->hasFile('cover')) {
            $data['cover'] = $request->file('cover')->store('covers', 'public');
        }

        $book = Book::create($data);

        $copyText = Str::plural('copy', $book->total_copies);

        ActivityLog::record(
            'book.created',
            "Added book \"{$book->title}\" ({$book->total_copies} {$copyText})."
        );

        return redirect()->route('books.show', $book)
            ->with('success', 'Book added.');
    }

    public function show(Book $book)
    {
        $book->load('category');

        return view('books.show', [
            'book' => $book,
            'current' => $book->borrowings()->active()->with('member')->orderBy('due_at')->get(),
            'history' => $book->borrowings()->whereNotNull('returned_at')->with('member')->latest('returned_at')->limit(10)->get(),
        ]);
    }

    public function edit(Book $book)
    {
        $categories = Category::orderBy('name')->get();

        return view('books.edit', compact('book', 'categories'));
    }

    public function update(StoreBookRequest $request, Book $book)
    {
        $data = $request->validated();

        // Copies currently out on loan stay out: available = total - on loan.
        $onLoan = $book->borrowings()->active()->count();
        $data['available_copies'] = $data['total_copies'] - $onLoan;

        if ($request->hasFile('cover')) {
            if ($book->cover) {
                Storage::disk('public')->delete($book->cover);
            }

            $data['cover'] = $request->file('cover')->store('covers', 'public');
        } else {
            unset($data['cover']);
        }

        $book->update($data);

        ActivityLog::record('book.updated', "Edited book \"{$book->title}\".");

        return redirect()->route('books.show', $book)
            ->with('success', 'Book updated.');
    }

    public function destroy(Book $book)
    {
        if ($book->borrowings()->active()->exists()) {
            return redirect()->route('books.index')
                ->with('error', "\"{$book->title}\" has copies on loan. Wait until they are returned before deleting it.");
        }

        $title = $book->title;

        if ($book->cover) {
            Storage::disk('public')->delete($book->cover);
        }

        $book->delete();

        ActivityLog::record('book.deleted', "Deleted book \"{$title}\".");

        return redirect()->route('books.index')
            ->with('success', 'Book deleted.');
    }
}
