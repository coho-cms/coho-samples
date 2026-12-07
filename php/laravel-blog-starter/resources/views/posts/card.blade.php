{{-- One post in a list: its date, author, title and summary, linking to the post. --}}
@use('App\Site')
@php
    // A post read with depth 1 has its author. Without it, the author is only a link.
    $author = Site::author($post);
@endphp
<article class="post-card">
    <p class="meta">
        <time datetime="{{ $post->publishedAt->format(DATE_ATOM) }}">{{ Site::date($post->publishedAt) }}</time>
        @if ($author)
            · {{ $author->fullName }}
        @endif
        @if ($post->featured)
            <span class="badge">Featured</span>
        @endif
    </p>
    <h2>
        <a href="{{ route('post', ['slug' => $post->slug]) }}">{{ $post->title }}</a>
    </h2>
    @if ($post->summary !== null)
        <p>{{ $post->summary }}</p>
    @endif
</article>
