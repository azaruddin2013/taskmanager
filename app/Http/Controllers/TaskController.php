<?php
namespace App\Http\Controllers;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
/*Task Controller*/
class TaskController extends Controller
{
    /*index*/
    public function index(Request $request): View
    {
        $projects = Project::query()->orderBy('name')->get();
        $selectedProjectId = $request->query('project_id');

        $tasks = Task::query()
            ->with('project')
            ->when($selectedProjectId === 'none', fn ($query) => $query->whereNull('project_id'))
            ->when(
                is_numeric($selectedProjectId),
                fn ($query) => $query->where('project_id', (int) $selectedProjectId)
            )
            ->orderBy('priority')
            ->orderBy('id')
            ->get();

        return view('tasks.index', compact('projects', 'tasks', 'selectedProjectId'));
    }
    /*create*/
    public function create(Request $request): View
    {
        $projects = Project::query()->orderBy('name')->get();

        return view('tasks.create', [
            'projects' => $projects,
            'selectedProjectId' => $request->query('project_id'),
        ]);
    }
    /*store*/
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
        ]);

        DB::transaction(function () use ($validated): void {
            $projectId = $validated['project_id'] ?? null;

            $nextPriority = ((int) Task::query()
                ->where('project_id', $projectId)
                ->max('priority')) + 1;

            Task::create([
                'name' => $validated['name'],
                'project_id' => $projectId,
                'priority' => $nextPriority,
            ]);
        });

        return redirect()
            ->route('tasks.index', $this->filterParameters($validated['project_id'] ?? null))
            ->with('success', 'Task created successfully.');
    }
    /*edit*/
    public function edit(Task $task): View
    {
        return view('tasks.edit', [
            'task' => $task,
            'projects' => Project::query()->orderBy('name')->get(),
        ]);
    }
   /*update*/
    public function update(Request $request, Task $task): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
        ]);

        DB::transaction(function () use ($task, $validated): void {
            $oldProjectId = $task->project_id;
            $newProjectId = $validated['project_id'] ?? null;

            if ($oldProjectId !== $newProjectId) {
                $task->project_id = $newProjectId;
                $task->priority = ((int) Task::query()
                    ->where('project_id', $newProjectId)
                    ->where('id', '!=', $task->id)
                    ->max('priority')) + 1;
            }

            $task->name = $validated['name'];
            $task->save();

            $this->normalizePriorities($oldProjectId);
            if ($oldProjectId !== $newProjectId) {
                $this->normalizePriorities($newProjectId);
            }
        });

        return redirect()
            ->route('tasks.index', $this->filterParameters($task->project_id))
            ->with('success', 'Task updated successfully.');
    }
    /*destroy*/
    public function destroy(Task $task): RedirectResponse
    {
        $projectId = $task->project_id;

        DB::transaction(function () use ($task, $projectId): void {
            $task->delete();
            $this->normalizePriorities($projectId);
        });

        return redirect()
            ->route('tasks.index', $this->filterParameters($projectId))
            ->with('success', 'Task deleted successfully.');
    }
    /*reorder*/
    public function reorder(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'project_id' => ['present', 'nullable', 'integer', 'exists:projects,id'],
            'task_ids' => ['required', 'array', 'min:1'],
            'task_ids.*' => ['required', 'integer', 'distinct', 'exists:tasks,id'],
        ]);

        $projectId = $validated['project_id'];
        $taskIds = $validated['task_ids'];

        DB::transaction(function () use ($projectId, $taskIds): void {
            $actualIds = Task::query()
                ->where('project_id', $projectId)
                ->orderBy('priority')
                ->orderBy('id')
                ->lockForUpdate()
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $submittedIds = array_map('intval', $taskIds);
            sort($actualIds);
            $comparisonIds = $submittedIds;
            sort($comparisonIds);

            if ($actualIds !== $comparisonIds) {
                throw ValidationException::withMessages([
                    'task_ids' => 'The task list has changed. Refresh the page and try again.',
                ]);
            }

            foreach ($submittedIds as $index => $taskId) {
                Task::query()
                    ->whereKey($taskId)
                    ->where('project_id', $projectId)
                    ->update(['priority' => $index + 1]);
            }
        });

        return response()->json(['message' => 'Task order saved.']);
    }
     /*normalizePriorities*/
    private function normalizePriorities(?int $projectId): void
    {
        $tasks = Task::query()
            ->where('project_id', $projectId)
            ->orderBy('priority')
            ->orderBy('id')
            ->get();

        foreach ($tasks as $index => $task) {
            $task->updateQuietly(['priority' => $index + 1]);
        }
    }
    /*filterParameters*/
    private function filterParameters(?int $projectId): array
    {
        return $projectId === null ? [] : ['project_id' => $projectId];
    }
}
