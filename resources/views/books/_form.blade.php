{{-- Shared by create + edit. Expects $categories and optional $book. --}}
@php($book = $book ?? null)
<div class="form-grid">
    <div class="field full">
        <span class="label">Cover image</span>
        <div class="cover-field">
            <div class="cover-preview" data-cover-preview>
                @if ($book?->cover_url)
                    <img src="{{ $book->cover_url }}" alt="Current cover">
                @else
                    No cover
                @endif
            </div>
            <div>
                <input type="file" name="cover" accept="image/png,image/jpeg,image/webp" data-cover-input aria-label="Cover image">
                <div class="hint">JPG, PNG or WebP, up to 2 MB.@if ($book?->cover) Leave empty to keep the current cover.@endif</div>
                @error('cover')<div class="error">{{ $message }}</div>@enderror
            </div>
        </div>
    </div>

    <div class="field full">
        <label for="title">Title</label>
        <input id="title" type="text" name="title" value="{{ old('title', $book?->title) }}" required @error('title') aria-invalid="true" @enderror>
        @error('title')<div class="error">{{ $message }}</div>@enderror
    </div>
    <div class="field">
        <label for="author">Author</label>
        <input id="author" type="text" name="author" value="{{ old('author', $book?->author) }}" required @error('author') aria-invalid="true" @enderror>
        @error('author')<div class="error">{{ $message }}</div>@enderror
    </div>
    <div class="field">
        <label for="isbn">ISBN <span class="muted">(optional)</span></label>
        <input id="isbn" type="text" name="isbn" value="{{ old('isbn', $book?->isbn) }}" placeholder="9780140449136" @error('isbn') aria-invalid="true" @enderror>
        @error('isbn')<div class="error">{{ $message }}</div>@enderror
    </div>
    <div class="field">
        <label for="category_id">Category</label>
        <select id="category_id" name="category_id" @error('category_id') aria-invalid="true" @enderror>
            <option value="">No category</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected(old('category_id', $book?->category_id) == $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
        @error('category_id')<div class="error">{{ $message }}</div>@enderror
    </div>
    <div class="field">
        <label for="publisher">Publisher</label>
        <input id="publisher" type="text" name="publisher" value="{{ old('publisher', $book?->publisher) }}" @error('publisher') aria-invalid="true" @enderror>
        @error('publisher')<div class="error">{{ $message }}</div>@enderror
    </div>
    <div class="field">
        <label for="year">Publication year</label>
        <input id="year" type="number" name="year" min="1000" max="{{ date('Y') }}" value="{{ old('year', $book?->year) }}" @error('year') aria-invalid="true" @enderror>
        @error('year')<div class="error">{{ $message }}</div>@enderror
    </div>
    <div class="field">
        <label for="total_copies">Total copies</label>
        <input id="total_copies" type="number" name="total_copies" min="1" max="1000" value="{{ old('total_copies', $book?->total_copies ?? 1) }}" required @error('total_copies') aria-invalid="true" @enderror>
        @if ($book)<div class="hint">{{ $book->total_copies - $book->available_copies }} currently on loan.</div>@endif
        @error('total_copies')<div class="error">{{ $message }}</div>@enderror
    </div>
    <div class="field full">
        <label for="description">Description</label>
        <textarea id="description" name="description" @error('description') aria-invalid="true" @enderror>{{ old('description', $book?->description) }}</textarea>
        @error('description')<div class="error">{{ $message }}</div>@enderror
    </div>
</div>
