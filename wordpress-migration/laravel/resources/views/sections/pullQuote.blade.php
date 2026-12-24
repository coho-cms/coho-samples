<figure class="quote">
    <blockquote>{{ $section->words }}</blockquote>
    @if ($section->attribution !== null)
        <figcaption>{{ $section->attribution }}</figcaption>
    @endif
</figure>
