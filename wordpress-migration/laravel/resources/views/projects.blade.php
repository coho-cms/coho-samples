@extends('layout')

@section('title', __('Projects'))

@section('content')
    <h1>{{ __('Projects') }}</h1>
    @include('parts.projects')
@endsection
