@extends('layouts.app')

@section('title', 'New category')

@section('content')
    <h1 class="h3 mb-4">New category</h1>

    <form method="POST" action="{{ route('categories.store') }}">
        @csrf
        @include('categories._form', ['submitLabel' => 'Create category'])
    </form>
@endsection
