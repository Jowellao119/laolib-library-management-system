@extends('layouts.app')
@section('title', 'Categories')
@section('content')
    <div class="page-head"><div><h1>Categories</h1><p>Group books so members can find them faster.</p></div></div>

    @error('reassign_to')
        <div class="flash error" role="alert"><span>{{ $message }}</span></div>
    @enderror

    <div class="grid-side">
        <div class="card flush">
            <form method="GET" action="{{ route('categories.index') }}" class="filters" style="grid-template-columns: 1fr auto">
                <div>
                    <label class="label" for="q">Search categories</label>
                    <input id="q" type="search" name="q" value="{{ request('q') }}" placeholder="Category name">
                </div>
                <div class="filters-actions">
                    <button class="btn" type="submit">Search</button>
                    @if (request('q'))<a class="btn secondary" href="{{ route('categories.index') }}">Clear</a>@endif
                </div>
            </form>

            @if ($categories->isEmpty())
                <x-empty icon="tag" :title="request('q') ? 'No categories match your search' : 'No categories yet'" :text="request('q') ? 'Try a different name.' : 'Add a category using the form.'" />
            @else
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Name</th><th>Books</th><th></th></tr></thead>
                        <tbody>
                        @foreach ($categories as $category)
                            <tr>
                                <td><strong>{{ $category->name }}</strong></td>
                                <td>
                                    @if ($category->books_count > 0)
                                        <a href="{{ route('books.index', ['category' => $category->id]) }}">{{ $category->books_count }} {{ Str::plural('book', $category->books_count) }}</a>
                                    @else
                                        <span class="muted">No books</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="row-actions">
                                        <a class="btn secondary sm" href="{{ route('categories.edit', $category) }}">Rename</a>
                                        @if ($category->books_count === 0)
                                            <form class="inline" method="POST" action="{{ route('categories.destroy', $category) }}"
                                                  data-confirm="“{{ $category->name }}” will be deleted."
                                                  data-confirm-title="Delete this category?" data-confirm-button="Delete category" data-confirm-tone="danger">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="btn danger sm">Delete</button>
                                            </form>
                                        @else
                                            <button type="button" class="btn danger sm" data-open-dialog="move-{{ $category->id }}">Delete</button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                {{ $categories->links('pagination.lumina') }}
            @endif
        </div>

        <form class="card" method="POST" action="{{ route('categories.store') }}">
            @csrf
            <h2 style="margin-bottom:1rem">Add a category</h2>
            <div class="field">
                <label for="name">Name</label>
                <input id="name" type="text" name="name" value="{{ old('name') }}" required maxlength="100" @error('name') aria-invalid="true" @enderror>
                @error('name')<div class="error">{{ $message }}</div>@enderror
            </div>
            <button type="submit" class="btn" style="margin-top:1rem">Add category</button>
        </form>
    </div>

    {{-- Categories with books must move them before being deleted. --}}
    @foreach ($categories->where('books_count', '>', 0) as $category)
        <dialog id="move-{{ $category->id }}">
            <form method="POST" action="{{ route('categories.destroy', $category) }}">
                @csrf @method('DELETE')
                <div class="dialog-body">
                    <h3>Delete “{{ $category->name }}”?</h3>
                    <p class="muted">{{ $category->books_count }} {{ Str::plural('book', $category->books_count) }} still {{ $category->books_count === 1 ? 'uses' : 'use' }} this category. Choose where to move {{ $category->books_count === 1 ? 'it' : 'them' }} first.</p>
                    <label class="label" for="reassign-{{ $category->id }}">Move books to</label>
                    <select id="reassign-{{ $category->id }}" name="reassign_to" required>
                        <option value="" disabled selected>Choose a category</option>
                        @foreach ($allCategories->where('id', '!=', $category->id) as $other)
                            <option value="{{ $other->id }}">{{ $other->name }}</option>
                        @endforeach
                        <option value="none">No category</option>
                    </select>
                </div>
                <div class="dialog-foot">
                    <button type="button" class="btn secondary" data-close-dialog>Cancel</button>
                    <button type="submit" class="btn solid-danger">Move books and delete</button>
                </div>
            </form>
        </dialog>
    @endforeach
@endsection
