@extends('layout')
@use('App\Site')

@section('title', $office->title)

@section('content')
    <h1>{{ $office->title }}</h1>
    <x-coho-image :src="$office->image" width="720" height="300" fit="fill" loading="eager" class="banner" />
    @if ($office->body !== null)
        <div class="prose">{{ Site::prose($office, $office->body) }}</div>
    @endif
    <dl class="facts">
        @foreach (['Address' => $office->address, 'Post' => $office->postalAddress] as $label => $addresses)
            @foreach ($addresses as $address)
                <div>
                    <dt>{{ $label }}</dt>
                    <dd>{{ implode(', ', array_filter([$address->street, $address->city, $address->postcode, $address->country])) }}</dd>
                </div>
            @endforeach
        @endforeach
        @if ($office->phone !== null)
            <div><dt>Phone</dt><dd><a href="tel:{{ preg_replace('/[^+\d]/', '', $office->phone) }}">{{ $office->phone }}</a></dd></div>
        @endif
    </dl>
    @include('parts.projects', ['heading' => 'Projects from here'])
@endsection
