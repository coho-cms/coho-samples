@extends('layout')

@section('title', 'Something went wrong')

@section('content')
    <h1 class="page-title">Something went wrong</h1>
    <p>
        This page could not be shown: its content could not be read. <a href="{{ route('home') }}">See the latest posts</a>.
    </p>
@endsection
