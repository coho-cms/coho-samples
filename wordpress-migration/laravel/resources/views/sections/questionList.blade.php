@use('App\Site')
<div class="questions">
    @foreach ($section->questions as $each)
        <h3>{{ $each->question }}</h3>
        <div class="prose">{{ Site::prose($holder, $each->answer) }}</div>
    @endforeach
</div>
