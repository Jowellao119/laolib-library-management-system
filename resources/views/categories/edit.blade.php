@extends('layouts.app')
@section('title', 'Rename category')
@section('content')
    <div class="page-head"><div><h1>Rename category</h1><p>{{ $category->name }}</p></div></div>
    <form class="card narrow" method="POST" action="{{ route('categories.update', $category) }}" style="max-width:480px">
        @csrf @method('PUT')
        <div class="field">
            <label for="name">Name</label>
            <input id="name" type="text" name="name" value="{{ old('name', $category->name) }}" required maxlength="100" @error('name') aria-invalid="true" @enderror>
            @error('name')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="form-actions">
            <button type="submit" class="btn">Save changes</button>
            <a class="btn secondary" href="{{ route('categories.index') }}">Cancel</a>
        </div>
    </form>
@endsection
