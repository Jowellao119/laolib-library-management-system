@extends('layouts.app')
@section('title', 'Lend a book')
@section('content')
    <div class="page-head"><div><h1>Lend a book</h1><p>Lending a book takes one copy off the shelf until it is returned.</p></div></div>

    @if ($books->isEmpty())
        <div class="card narrow">
            <x-empty icon="book" title="No copies available" text="Every book is out on loan, or the catalogue is empty.">
                <a class="btn secondary" href="{{ route('books.index') }}">Browse books</a>
            </x-empty>
        </div>
    @else
        <form class="card narrow" method="POST" action="{{ route('borrowings.store') }}">
            @csrf
            <div class="form-grid">
                <div class="field full">
                    <label for="user_id">Member</label>
                    <select id="user_id" name="user_id" required @error('user_id') aria-invalid="true" @enderror>
                        <option value="" disabled @selected(! old('user_id', $selectedMember))>Choose a member</option>
                        @foreach ($members as $m)
                            <option value="{{ $m->id }}" @selected(old('user_id', $selectedMember) == $m->id)>{{ $m->name }} — {{ $m->email }}</option>
                        @endforeach
                    </select>
                    @error('user_id')<div class="error">{{ $message }}</div>@enderror
                </div>
                <div class="field full">
                    <label for="book_id">Book</label>
                    <select id="book_id" name="book_id" required @error('book_id') aria-invalid="true" @enderror>
                        <option value="" disabled @selected(! old('book_id', $selectedBook))>Choose a book</option>
                        @foreach ($books as $b)
                            <option value="{{ $b->id }}" @selected(old('book_id', $selectedBook) == $b->id)>{{ $b->title }} — {{ $b->author }} ({{ $b->available_copies }} available)</option>
                        @endforeach
                    </select>
                    <div class="hint">Only books with at least one available copy are listed.</div>
                    @error('book_id')<div class="error">{{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label for="borrowed_at">Borrow date</label>
                    <input id="borrowed_at" type="date" name="borrowed_at" max="{{ today()->toDateString() }}" value="{{ old('borrowed_at', today()->toDateString()) }}" required @error('borrowed_at') aria-invalid="true" @enderror>
                    @error('borrowed_at')<div class="error">{{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label for="due_at">Due date</label>
                    <input id="due_at" type="date" name="due_at" value="{{ old('due_at', today()->addDays(14)->toDateString()) }}" required @error('due_at') aria-invalid="true" @enderror>
                    <div class="hint">Two weeks from today by default.</div>
                    @error('due_at')<div class="error">{{ $message }}</div>@enderror
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn">Lend book</button>
                <a class="btn secondary" href="{{ route('borrowings.index') }}">Cancel</a>
            </div>
        </form>
    @endif
@endsection
