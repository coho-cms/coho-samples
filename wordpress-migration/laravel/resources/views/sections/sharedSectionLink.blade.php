{{-- One entry that many pages show. Edit it once, and it changes on all of them. --}}
@use('App\Site')
@if ($section->section instanceof \App\Content\SharedSection)
    <aside class="shared">
        <div class="prose">{{ Site::prose($section->section, $section->section->body) }}</div>
    </aside>
@endif
