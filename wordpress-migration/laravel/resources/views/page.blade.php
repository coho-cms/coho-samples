{{-- A page is its sections, in order. Each kind has a view of its own in sections/. --}}
@extends('layout')

@section('title', $page->seoTitle ?? ($page->path === '/' ? '' : $page->title))

@section('content')
    @if ($page->path !== '/')
        <h1>{{ $page->title }}</h1>
    @endif
    <x-coho-image :src="$page->image" width="960" height="320" fit="fill" loading="eager" class="banner" />
    @include('parts.sections', ['sections' => $page->sections, 'holder' => $page])
@endsection
