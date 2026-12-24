{{-- Somebody at the firm: what they do, and what they wrote and worked on. --}}
@extends('layout')
@use('App\Site')
@use('App\Listing')

@section('title', $person->fullName)

@section('content')
    <header class="person">
        <x-coho-image :src="$person->photo" width="160" height="160" fit="fill" loading="eager" />
        <div>
            <h1>{{ $person->fullName }}</h1>
            @if ($person->title !== null)
                <p class="lead">{{ $person->title }}</p>
            @endif
        </div>
    </header>
    @if ($person->bio !== null)
        <div class="prose">{{ Site::prose($person, $person->bio) }}</div>
    @endif
    @include('parts.projects', ['heading' => __('Projects')])
    @if ($posts !== [])
        <h2>{{ __('Field notes') }}</h2>
        @include('parts.posts', ['list' => Listing::first($posts, count($posts))])
    @endif
@endsection
