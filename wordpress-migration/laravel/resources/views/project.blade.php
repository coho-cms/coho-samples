{{-- A project. In WordPress this was a page builder's rows; here each part has a name. --}}
@extends('layout')
@use('App\Site')
@use('App\Content\Office')
@use('Coho\Delivery\Unresolved')

@section('title', $project->seoTitle ?? $project->title)

@section('content')
    <article>
        <h1>{{ $project->title }}</h1>
        @if ($project->summary !== null)
            <p class="lead">{{ $project->summary }}</p>
        @endif
        <x-coho-image :src="$project->image" width="960" height="400" fit="fill" loading="eager" class="banner" />

        <dl class="facts">
            @if ($project->reference !== null)
                <div><dt>Reference</dt><dd>{{ $project->reference }}</dd></div>
            @endif
            <div><dt>Stage</dt><dd>{{ ucfirst($project->stage) }}</dd></div>
            @if ($project->startedAt !== null)
                <div><dt>Started</dt><dd>{{ Site::date($project->startedAt) }}</dd></div>
            @endif
            @if ($project->finishedAt !== null)
                <div><dt>Finished</dt><dd>{{ Site::date($project->finishedAt) }}</dd></div>
            @endif
            @if ($project->contractValue !== null)
                <div><dt>Value</dt><dd>{{ Site::money($project->contractValue) }}</dd></div>
            @endif
            @if ($project->office instanceof Office)
                <div><dt>Office</dt><dd><a href="{{ $project->office->path }}">{{ $project->office->title }}</a></dd></div>
            @endif
            @if (Unresolved::resolved($project->team) !== [])
                <div>
                    <dt>Team</dt>
                    @foreach (Unresolved::resolved($project->team) as $person)
                        <dd><a href="{{ $person->path }}">{{ $person->fullName }}</a></dd>
                    @endforeach
                </div>
            @endif
            @if (Unresolved::resolved($project->sectors) !== [])
                <div>
                    <dt>Sectors</dt>
                    @foreach (Unresolved::resolved($project->sectors) as $sector)
                        <dd><a href="{{ $sector->path }}">{{ $sector->name }}</a></dd>
                    @endforeach
                </div>
            @endif
            @if ($project->drawing !== null)
                <div><dt>Drawing</dt><dd><x-coho-asset-link :asset="$project->drawing" /></dd></div>
            @endif
        </dl>

        @if ($project->body !== null)
            <div class="prose">{{ Site::prose($project, $project->body) }}</div>
        @endif
        @include('parts.sections', ['sections' => $project->sections, 'holder' => $project])

        @if ($project->milestones !== [])
            <h2>Milestones</h2>
            <table>
                <thead><tr><th scope="col">Date</th><th scope="col">Milestone</th><th scope="col">Done</th></tr></thead>
                <tbody>
                    @foreach ($project->milestones as $milestone)
                        <tr>
                            <td>{{ $milestone->date === null ? '' : Site::date($milestone->date) }}</td>
                            <td>{{ $milestone->title }}</td>
                            <td>{{ $milestone->done ? 'Yes' : 'Not yet' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        @if ($project->phases !== [])
            <h2>How it went</h2>
            <ol class="phases">
                @foreach ($project->phases as $phase)
                    <li>
                        <strong>{{ $phase->name }}</strong>
                        <ul>
                            @foreach ($phase->tasks as $task)
                                <li>
                                    {{ $task->name }}
                                    @if ($task->deliverables !== [])
                                        <ul>
                                            @foreach ($task->deliverables as $deliverable)
                                                <li>{{ $deliverable->name }}@if ($deliverable->file !== null) (<x-coho-asset-link :asset="$deliverable->file" />)@endif</li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </li>
                @endforeach
            </ol>
        @endif

        @if ($project->photos !== [])
            <h2>Photographs</h2>
            @include('parts.gallery', ['images' => $project->photos])
        @endif
    </article>
    @include('parts.projects', ['projects' => Unresolved::resolved($project->relatedProjects), 'heading' => 'Related projects'])
@endsection
