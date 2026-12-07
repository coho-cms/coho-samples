@extends('layout')

@section('title', 'Not found')

@section('content')
    <h1 class="page-title">Not found</h1>
    <p>
        There is nothing at this address. <a href="{{ route('home') }}">See the latest posts</a>.
    </p>
@endsection
