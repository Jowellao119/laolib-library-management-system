<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index(Request $request)
    {
        $categories = Category::withCount('books')
            ->when($request->q, fn ($q, $term) => $q->where('name', 'like', "%{$term}%"))
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('categories.index', [
            'categories' => $categories,
            'allCategories' => Category::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100|unique:categories,name',
        ]);

        $category = Category::create($data);

        ActivityLog::record('category.created', "Added category \"{$category->name}\".");

        return redirect()->route('categories.index')->with('success', 'Category added.');
    }

    public function edit(Category $category)
    {
        return view('categories.edit', compact('category'));
    }

    public function update(Request $request, Category $category)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('categories', 'name')->ignore($category->id)],
        ]);

        $old = $category->name;
        $category->update($data);

        ActivityLog::record('category.updated', "Renamed category \"{$old}\" to \"{$category->name}\".");

        return redirect()->route('categories.index')->with('success', 'Category updated.');
    }

    /**
     * A category that still has books can only be deleted by moving
     * those books to another category (or to "no category") first.
     */
    public function destroy(Request $request, Category $category)
    {
        $count = $category->books()->count();

        if ($count > 0) {
            $request->validate([
                'reassign_to' => ['required', Rule::when(
                    $request->input('reassign_to') !== 'none',
                    ['exists:categories,id', Rule::notIn([$category->id])]
                )],
            ], [
                'reassign_to.required' => 'Choose where to move the books before deleting this category.',
                'reassign_to.exists' => 'The category you chose does not exist.',
                'reassign_to.not_in' => 'Choose a different category to move the books to.',
            ]);
        }

        DB::transaction(function () use ($request, $category, $count) {
            if ($count > 0) {
                $target = $request->input('reassign_to');
                $category->books()->update(['category_id' => $target === 'none' ? null : $target]);
            }
            $category->delete();
        });

        $note = $count > 0 ? " {$count} book(s) were moved." : '';
        ActivityLog::record('category.deleted', "Deleted category \"{$category->name}\".{$note}");

        return redirect()->route('categories.index')->with('success', 'Category deleted.' . $note);
    }
}
