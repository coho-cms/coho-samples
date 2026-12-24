{{-- One page of a list of posts, with the way to the next. --}}
@use('App\Site')
<ul class="posts">
    @foreach ($list->posts as $post)
        <li>
            <article>
                <h2><a href="{{ $post->path }}">{{ $post->title }}</a></h2>
                <p class="meta"><time datetime="{{ $post->publishedAt->format(DATE_ATOM) }}">{{ Site::date($post->publishedAt) }}</time></p>
                @if (($post->summary ?? $post->seoDescription) !== null)
                    <p>{{ $post->summary ?? $post->seoDescription }}</p>
                @endif
            </article>
            <x-coho-image :src="$post->image" width="160" height="120" fit="fill" alt="" />
        </li>
    @endforeach
</ul>
@if ($list->pages > 1)
    <nav class="pages" aria-label="{{ __('Pages of posts') }}">
        @if ($list->newer() !== null)
            <a href="{{ $list->newer() }}" rel="prev">{{ __('Newer') }}</a>
        @endif
        <span>{{ __('Page :number of :pages', ['number' => $list->number, 'pages' => $list->pages]) }}</span>
        @if ($list->older() !== null)
            <a href="{{ $list->older() }}" rel="next">{{ __('Older') }}</a>
        @endif
    </nav>
@endif
