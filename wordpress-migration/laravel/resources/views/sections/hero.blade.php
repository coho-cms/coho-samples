@use('App\Site')
<section class="hero">
    <div>
        <h1>{{ $section->heading }}</h1>
        @if ($section->text !== null)
            <div class="prose">{{ Site::prose($holder, $section->text) }}</div>
        @endif
    </div>
    <x-coho-image :src="$section->image" width="960" height="400" fit="fill" loading="eager" />
</section>
