@extends('layout')
@inject('library', 'App\Library')

@section('title', __('Not found'))

@section('content')
    <h1>{{ __('Not found') }}</h1>
    <p>{{ __('There is nothing at this address.') }} <a href="{{ $library->home() }}">{{ __('Go to the home page') }}</a>.</p>
@endsection
