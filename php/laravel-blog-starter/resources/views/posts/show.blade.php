{{-- A post, with its author, its tags and its related posts. --}}
@extends('layout')
@use('App\Site')
@php
    $author = Site::author($post);
@endphp

@section('title', $post->title)
@section('description', $post->seoDescription ?? $post->summary ?? 'Notes from our work, published with Coho.')

@section('content')
    <article class="post" data-layout="{{ $post->layout }}">
        <header>
            <h1>{{ $post->title }}</h1>
            <p class="meta">
                <time datetime="{{ $post->publishedAt->format(DATE_ATOM) }}">{{ Site::date($post->publishedAt) }}</time>
                @if ($author)
                    · {{ $author->fullName }}
                @endif
                @if ($post->readingMinutes !== null)
                    · {{ $post->readingMinutes }} min read
                @endif
            </p>
            <ul class="tags">
                @foreach ($tags as $tag)
                    <li>{{ $tag->name }}</li>
                @endforeach
            </ul>
        </header>

        {{-- prose() turns an image an author placed in the body into its URL. --}}
        <div class="prose">{{ Site::markdown($post->prose($post->body)) }}</div>

        @if ($author)
            <aside class="author">
                <h2>{{ $author->fullName }}</h2>
                @if ($author->title !== null)
                    <p class="meta">{{ $author->title }}</p>
                @endif
                <div class="prose">{{ Site::markdown($author->prose($author->bio)) }}</div>
            </aside>
        @endif

        @if ($related !== [])
            <section class="related">
                <h2>Related posts</h2>
                <ul>
                    @foreach ($related as $other)
                        <li><a href="{{ route('post', ['slug' => $other->slug]) }}">{{ $other->title }}</a></li>
                    @endforeach
                </ul>
            </section>
        @endif
    </article>
@endsection
