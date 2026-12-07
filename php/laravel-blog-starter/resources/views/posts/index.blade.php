{{-- The home page: the latest posts. --}}
@extends('layout')

@section('content')
    <h1 class="page-title">Latest posts</h1>
    <ul class="post-list">
        @foreach ($posts as $post)
            <li>@include('posts.card', ['post' => $post])</li>
        @endforeach
    </ul>
@endsection
