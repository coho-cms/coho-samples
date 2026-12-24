{{-- A page is its sections, in order. Each kind has a view of its own in sections/. A hero at the top
     has the page's first heading in it. --}}
@extends('layout')

@use('App\Site')
@php($sections = Site::spoken($page->sections))

@section('title', $page->seoTitle ?? ($isHome ? '' : $page->title))

@section('content')
    @if (!$isHome && ($sections[0]->type ?? null) !== 'hero')
        <h1>{{ $page->title }}</h1>
    @endif
    <x-coho-image :src="$page->image" width="960" height="320" fit="fill" loading="eager" class="banner" />
    @include('parts.sections', ['sections' => $sections, 'holder' => $page])
@endsection
