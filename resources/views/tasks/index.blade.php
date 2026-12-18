@extends('layouts.app')

@section('title', 'Tasks')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h2 mb-1">Tasks</h1>
       
    </div>
    <a href="{{ route('tasks.create', request()->only('project_id')) }}" class="btn btn-primary">+ Add task</a>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('tasks.index') }}" class="row g-3 align-items-end">
            <div class="col-md-6">
                <label for="project_id" class="form-label">Filter by project</label>
                <select name="project_id" id="project_id" class="form-select" onchange="this.form.submit()">
                    <option value="">All projects</option>
                    <option value="none" @selected($selectedProjectId === 'none')>No project</option>
                    @foreach ($projects as $project)
                        <option value="{{ $project->id }}" @selected((string) $selectedProjectId === (string) $project->id)>
                            {{ $project->name }}
                        </option>
                    @endforeach
                </select>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-header bg-white d-flex justify-content-between">
        <strong>Task list</strong>
        <span class="text-secondary small">Priority 1 is highest</span>
    </div>
    <div class="list-group list-group-flush" id="task-list"
         data-project-id="{{ $selectedProjectId === 'none' ? '' : $selectedProjectId }}"
         data-can-reorder="{{ $selectedProjectId !== null && $selectedProjectId !== '' ? '1' : '0' }}">
        @forelse ($tasks as $task)
            <div class="list-group-item task-row d-flex align-items-center gap-3" data-id="{{ $task->id }}">
                @if ($selectedProjectId !== null && $selectedProjectId !== '')
                    <span class="drag-handle" title="Drag to reorder">⠿</span>
                @endif
                <span class="badge text-bg-primary priority-number">{{ $task->priority }}</span>
                <div class="flex-grow-1">
                    <div class="fw-semibold">{{ $task->name }}</div>
                    <div class="small text-secondary">
                        {{ $task->project?->name ?? 'No project' }}
                        · Created {{ $task->created_at->format('d M Y, h:i A') }}
                    </div>
                </div>
                <a href="{{ route('tasks.edit', $task) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                <form method="POST" action="{{ route('tasks.destroy', $task) }}"
                      onsubmit="return confirm('Delete this task?')">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-sm btn-outline-danger">Delete</button>
                </form>
            </div>
        @empty
            <div class="list-group-item text-secondary py-4 text-center">No tasks found. Add your first task.</div>
        @endforelse
    </div>
    <div class="card-footer bg-white small text-secondary">
        @if ($selectedProjectId !== null && $selectedProjectId !== '')
            Drag tasks to change their priority. Priorities are saved within this project.
        @else
            Select a specific project (or No project) to reorder its tasks. Priorities are maintained separately for each project.
        @endif
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white"><strong>Create a project</strong></div>
    <div class="card-body">
        <form method="POST" action="{{ route('projects.store') }}" class="row g-2">
            @csrf
            <div class="col-md-8">
                <input name="name" class="form-control" placeholder="Project name" maxlength="120" required>
            </div>
            <div class="col-md-4">
                <button class="btn btn btn-primary">Add project</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>
<script>
    const taskList = document.getElementById('task-list');

    if (taskList && taskList.dataset.canReorder === '1' && taskList.querySelector('[data-id]')) {
        new Sortable(taskList, {
            animation: 150,
            handle: '.drag-handle',
            ghostClass: 'bg-light',
            onEnd: async function () {
                const taskIds = Array.from(taskList.querySelectorAll('[data-id]'))
                    .map((item) => Number(item.dataset.id));

                const response = await fetch(@json(route('tasks.reorder')), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': @json(csrf_token())
                    },
                    body: JSON.stringify({
                        project_id: taskList.dataset.projectId || null,
                        task_ids: taskIds
                    })
                });

                if (!response.ok) {
                    alert('Could not save the new order. The page will reload.');
                    window.location.reload();
                    return;
                }

                taskList.querySelectorAll('[data-id]').forEach((item, index) => {
                    item.querySelector('.priority-number').textContent = index + 1;
                });
            }
        });
    }
</script>
@endpush
