{{-- A post, with its author, its categories, and its tags. --}}
@extends('layout')
@use('App\Site')
@use('App\Content\TeamMember')

@section('title', $post->seoTitle ?? $post->title)

@section('content')
    <article>
        <header>
            <h1>{{ $post->title }}</h1>
            <p class="meta">
                <time datetime="{{ $post->publishedAt->format(DATE_ATOM) }}">{{ Site::date($post->publishedAt) }}</time>
                @if ($post->author instanceof TeamMember)
                    {{-- Somebody can write in a language that the page about them is not in. --}}
                    · @if ($post->author->path === null){{ $post->author->fullName }}@else<a href="{{ $post->author->path }}">{{ $post->author->fullName }}</a>@endif

                @endif
                @foreach (Site::here($post->categories) as $category)
                    · <a href="{{ $category->path }}">{{ $category->name }}</a>
                @endforeach
            </p>
        </header>
        <x-coho-image :src="$post->image" width="720" height="300" fit="fill" loading="eager" class="banner" />
        <div class="prose">{{ Site::prose($post, $post->body) }}</div>
        <ul class="tags" aria-label="{{ __('Tags') }}">
            @foreach (Site::here($post->tags) as $tag)
                <li><a href="{{ $tag->path }}">{{ $tag->name }}</a></li>
            @endforeach
        </ul>
        @if (Site::here($post->related) !== [])
            <h2>{{ __('Related notes') }}</h2>
            <ul>
                @foreach (Site::here($post->related) as $other)
                    <li><a href="{{ $other->path }}">{{ $other->title }}</a></li>
                @endforeach
            </ul>
        @endif
    </article>
@endsection
