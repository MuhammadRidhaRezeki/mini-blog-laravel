@extends('layouts.app')

@section('title', 'Edit category')

@section('content')
    <h1 class="h3 mb-4">Edit category</h1>

    <form method="POST" action="{{ route('categories.update', $category) }}">
        @csrf
        @method('PUT')
        @include('categories._form', ['submitLabel' => 'Save changes'])
    </form>
@endsection
