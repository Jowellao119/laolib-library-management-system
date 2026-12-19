@extends('layouts.app')
@section('title', 'Add book')
@section('content')
    <div class="page-head"><div><h1>Add a book</h1><p>New books start with every copy available.</p></div></div>
    <form class="card narrow" method="POST" action="{{ route('books.store') }}" enctype="multipart/form-data">
        @csrf
        @include('books._form')
        <div class="form-actions">
            <button type="submit" class="btn">Save book</button>
            <a class="btn secondary" href="{{ route('books.index') }}">Cancel</a>
        </div>
    </form>
@endsection
