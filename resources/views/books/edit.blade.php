@extends('layouts.app')
@section('title', 'Edit ' . $book->title)
@section('content')
    <div class="page-head"><div><h1>Edit book</h1><p>{{ $book->title }}</p></div></div>
    <form class="card narrow" method="POST" action="{{ route('books.update', $book) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('books._form')
        <div class="form-actions">
            <button type="submit" class="btn">Save changes</button>
            <a class="btn secondary" href="{{ route('books.show', $book) }}">Cancel</a>
        </div>
    </form>
@endsection
