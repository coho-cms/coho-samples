{{-- Around every page: the header, the menus, and what a search engine reads. --}}
@use('App\Site')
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
    @isset($canonical)
        <link rel="canonical" href="{{ rtrim(config('app.url'), '/') . $canonical }}">
    @endisset
    <link rel="stylesheet" href="{{ asset('site.css') }}">
</head>
<body>
    <a class="skip" href="#content">Skip to the content</a>
    <header class="masthead">
        <a href="/" class="site-name">{{ Site::name() }}</a>
        <nav aria-label="Main">
            <ul>
                @foreach (config('site.menu') as $address => $label)
                    <li><a href="{{ $address }}" @if (str_starts_with(request()->getPathInfo(), $address)) aria-current="true" @endif>{{ $label }}</a></li>
                @endforeach
            </ul>
        </nav>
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
        <nav aria-label="Footer">
            <ul>
                @foreach (config('site.footer') as $address => $label)
                    <li><a href="{{ $address }}">{{ $label }}</a></li>
                @endforeach
            </ul>
        </nav>
        <p>{{ Site::name() }}. Published with Coho.</p>
    </footer>
</body>
</html>
