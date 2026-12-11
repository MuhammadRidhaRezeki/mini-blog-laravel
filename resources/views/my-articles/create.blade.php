@extends('layouts.app')

@section('title', 'New article')

@section('content')
    <h1 class="h3 mb-4">New article</h1>

    <form method="POST" action="{{ route('my-articles.store') }}">
        @csrf
        @include('my-articles._form', ['submitLabel' => 'Create article'])
    </form>
@endsection
