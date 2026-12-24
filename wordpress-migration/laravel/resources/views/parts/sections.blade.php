{{-- Sections, in order, each drawn by the view that has its component's name. $holder is the
     entry they are in, which has the pictures their words name. --}}
@foreach ($sections as $section)
    @includeIf("sections.{$section->type}")
@endforeach
