@extends('layout')

@section('title', $tag->name)

@section('content')
    <h1>{{ $tag->name }}</h1>
    @if ($tag->description !== null)
        <p class="lead">{{ $tag->description }}</p>
    @endif
    @include('parts.posts')
@endsection
