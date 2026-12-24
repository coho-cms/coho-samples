{{-- This is not HTML, so nothing in it is escaped. --}}
@foreach ($lines as $line)
{!! $line['label'] !!}
{!! $line['answer'] === '' ? '(nothing)' : $line['answer'] !!}

@endforeach
