{{-- A post, with its author, its categories, and its tags. --}}
@extends('layout')
@use('App\Site')
@use('App\Content\TeamMember')
@use('Coho\Delivery\Unresolved')

@section('title', $post->seoTitle ?? $post->title)

@section('content')
    <article>
        <header>
            <h1>{{ $post->title }}</h1>
            <p class="meta">
                <time datetime="{{ $post->publishedAt->format(DATE_ATOM) }}">{{ Site::date($post->publishedAt) }}</time>
                @if ($post->author instanceof TeamMember)
                    · <a href="{{ $post->author->path }}">{{ $post->author->fullName }}</a>
                @endif
                @foreach (Unresolved::resolved($post->categories) as $category)
                    · <a href="{{ $category->path }}">{{ $category->name }}</a>
                @endforeach
            </p>
        </header>
        <x-coho-image :src="$post->image" width="720" height="300" fit="fill" loading="eager" class="banner" />
        <div class="prose">{{ Site::prose($post, $post->body) }}</div>
        <ul class="tags" aria-label="Tags">
            @foreach (Unresolved::resolved($post->tags) as $tag)
                <li><a href="{{ $tag->path }}">{{ $tag->name }}</a></li>
            @endforeach
        </ul>
        @if (Unresolved::resolved($post->related) !== [])
            <h2>Related notes</h2>
            <ul>
                @foreach (Unresolved::resolved($post->related) as $other)
                    <li><a href="{{ $other->path }}">{{ $other->title }}</a></li>
                @endforeach
            </ul>
        @endif
    </article>
@endsection
