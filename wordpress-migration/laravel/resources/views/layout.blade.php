{{-- Around every page: the header, the menus, and what a search engine reads. --}}
@use('App\Site')
@inject('library', 'App\Library')
@php
    $entry ??= null;
    $title = trim($__env->yieldContent('title'));
@endphp
<!DOCTYPE html>
<html lang="{{ Site::locale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    {{-- The SEO plugin's title template, "%%title%% | %%sitename%%". It was never content. --}}
    <title>{!! $title === '' ? '' : $title . ' | ' !!}{{ Site::name() }}</title>
    <meta name="description" content="{{ $entry?->seoDescription ?? $entry?->summary ?? config('site.description') }}">
    @if ($entry?->noIndex ?? false)
        <meta name="robots" content="noindex">
    @endif
    @isset($canonical)
        <link rel="canonical" href="{{ rtrim(config('app.url'), '/') . $canonical }}">
    @endisset
    <link rel="stylesheet" href="{{ asset('site.css') }}">
</head>
<body>
    <a class="skip" href="#content">Skip to the content</a>
    <header class="masthead">
        <a href="/" class="site-name">{{ Site::name() }}</a>
        {{-- A page that says Coho could not be read cannot ask Coho for the menus. --}}
        @sectionMissing('no-menus')
            <nav aria-label="Main">
                @include('parts.menu', ['items' => $library->menu('main')])
            </nav>
        @endif
    </header>
    <main id="content">
        @if (!empty($above))
            <nav class="above" aria-label="Breadcrumb">
                <ol>
                    @foreach ($above as $address => $name)
                        <li><a href="{{ $address }}">{{ $name }}</a></li>
                    @endforeach
                </ol>
            </nav>
        @endif
        @yield('content')
    </main>
    <footer class="site-footer">
        @sectionMissing('no-menus')
            <nav aria-label="Footer">
                @include('parts.menu', ['items' => $library->menu('footer')])
            </nav>
        @endif
        <p>{{ Site::name() }}. Published with Coho.</p>
    </footer>
</body>
</html>
