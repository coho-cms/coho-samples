{{-- Around every page: the header, the menus, and what a search engine reads. --}}
@use('App\Site')
@inject('library', 'App\Library')
@php
    $entry ??= null;
    $title = trim($__env->yieldContent('title'));
    // A page that says Coho could not be read cannot ask Coho for the menus, or for the site's name.
    $settings = $__env->hasSection('no-coho') ? null : $library->settings();
    $name = $settings['name'] ?? config('app.name');
@endphp
<!DOCTYPE html>
<html lang="{{ Site::locale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    {{-- The SEO plugin's title template, "%%title%% | %%sitename%%". It was never content. --}}
    <title>{!! $title === '' ? '' : $title . ' | ' !!}{{ $name }}</title>
    <meta name="description" content="{{ $entry?->seoDescription ?? $entry?->summary ?? $settings['tagline'] ?? '' }}">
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
    @if (($settings['notice'] ?? null) !== null)
        <p class="notice">{{ $settings['notice'] }}</p>
    @endif
    <header class="masthead">
        <a href="/" class="site-name">{{ $name }}</a>
        @if ($settings !== null)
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
        @if ($settings !== null)
            <nav aria-label="Footer">
                @include('parts.menu', ['items' => $library->menu('footer')])
            </nav>
            <address>
                @if ($settings['office'] !== null)
                    <a href="{{ $settings['office']['address'] }}">{{ $settings['office']['title'] }}</a>
                    @foreach ($settings['office']['lines'] as $line)
                        <span>{{ $line }}</span>
                    @endforeach
                @endif
                @if ($settings['phone'] !== null)
                    <a href="{{ Site::tel($settings['phone']) }}">{{ $settings['phone'] }}</a>
                @endif
                @if ($settings['email'] !== null)
                    <a href="mailto:{{ $settings['email'] }}">{{ $settings['email'] }}</a>
                @endif
                @foreach ($settings['elsewhere'] as $link)
                    <a href="{{ $link['address'] }}">{{ $link['label'] }}</a>
                @endforeach
            </address>
            {!! $settings['footer'] !!}
        @endif
    </footer>
</body>
</html>
