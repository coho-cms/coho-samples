{{-- A category, or a sector: they are the same thing in Coho, and were two in WordPress. --}}
@extends('layout')

@section('title', $category->name)

@section('content')
    <h1>
        <x-coho-image :src="$category->icon" width="40" height="40" alt="" class="icon" />
        {{ $category->name }}
    </h1>
    @if ($category->description !== null)
        <p class="lead">{{ $category->description }}</p>
    @endif
    @include('parts.projects', ['heading' => __('Projects')])
    @if ($list->posts !== [])
        @if ($projects !== [])
            <h2>{{ __('Field notes') }}</h2>
        @endif
        @include('parts.posts')
    @endif
@endsection
