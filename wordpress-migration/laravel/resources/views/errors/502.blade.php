@extends('layout')

@section('title', __('Something went wrong'))

@section('no-coho', '-')

@section('content')
    <h1>{{ __('Something went wrong') }}</h1>
    <p>{{ __('This page could not be shown: its content could not be read.') }} <a href="/">{{ __('Go to the home page') }}</a>.</p>
@endsection
