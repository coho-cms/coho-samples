@extends('layout')
@inject('library', 'App\Library')

@section('title', __('Gone'))

@section('content')
    <h1>{{ __('Gone') }}</h1>
    <p>{{ __('What was at this address has been taken down.') }} <a href="{{ $library->home() }}">{{ __('Go to the home page') }}</a>.</p>
@endsection
