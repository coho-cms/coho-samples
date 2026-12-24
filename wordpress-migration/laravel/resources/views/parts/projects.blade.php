{{-- Projects, with a picture each. --}}
@if ($projects !== [])
    @isset($heading)
        <h2>{{ $heading }}</h2>
    @endisset
    <ul class="cards">
        @foreach ($projects as $project)
            <li>
                <div class="picture"><x-coho-image :src="$project->image" width="400" height="240" fit="fill" alt="" /></div>
                <h3><a href="{{ $project->path }}">{{ $project->title }}</a></h3>
                @if ($project->summary !== null)
                    <p>{{ $project->summary }}</p>
                @endif
            </li>
        @endforeach
    </ul>
@endif
