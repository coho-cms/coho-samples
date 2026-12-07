{{-- Around every page: the header, the footer and the title. --}}
@use('App\Site')
<!DOCTYPE html>
<html lang="{{ Site::locale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@hasSection('title')@yield('title') · @endif{{ Site::name() }}</title>
    <meta name="description" content="@yield('description', 'Notes from our work, published with Coho.')">
    <link rel="stylesheet" href="{{ asset('site.css') }}">
</head>
<body>
    <header class="site-header">
        <a href="{{ route('home') }}" class="site-name">{{ Site::name() }}</a>
    </header>
    <main class="site-main">@yield('content')</main>
    <footer class="site-footer">Published with Coho.</footer>
</body>
</html>
