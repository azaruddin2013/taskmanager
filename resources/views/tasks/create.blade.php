@extends('layouts.app')

@section('title', 'Create task')
@section('content')
<div class="card shadow-sm">
    <div class="card-body p-4">
        <h1 class="h4 mb-4">Create task</h1>
        <form method="POST" action="{{ route('tasks.store') }}">
            @csrf
            <div class="mb-3">
                <label for="name" class="form-label">Task name</label>
                <input id="name" name="name" value="{{ old('name') }}" class="form-control"
                       maxlength="255" required autofocus>
            </div>
            <div class="mb-3">
                <label for="project_id" class="form-label">Project</label>
                <select id="project_id" name="project_id" class="form-select">
                    <option value="">No project</option>
                    @foreach ($projects as $project)
                        <option value="{{ $project->id }}"
                            @selected((string) old('project_id', $selectedProjectId) === (string) $project->id)>
                            {{ $project->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <button class="btn btn-primary">Save task</button>
            <a href="{{ route('tasks.index') }}" class="btn btn-light">Cancel</a>
        </form>
    </div>
</div>
@endsection
