@extends('layouts.app')

@section('title', 'Edit article')

@section('content')
    <h1 class="h3 mb-4">Edit article</h1>

    <form method="POST" enctype="multipart/form-data" action="{{ route('my-articles.update', $article) }}">
        @csrf
        @method('PUT')
        @include('my-articles._form', ['submitLabel' => 'Save changes'])
    </form>
@endsection
