<?php

namespace App\Http\Controllers\task;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\CoinService;

use App\Models\User;
use App\Models\Project;
use App\Models\Task;

class TaskController extends Controller
{
    public function index()
    {
        //$tasks = Task::with('project')->withCount([
        //    'subtasks',
        //    'subtasks as done_subtasks_count' => function ($q) {
        //        $q->where('status', 'done');
        //    }
        //])->where('status', '!=', 'done')
        //    ->whereNull('parent_id')
        //    ->orderBy('status')
        //    ->orderByDesc('priority')
        //    ->get();

        $tasks = Task::with('project')
            ->withCount([
                'subtasks',
                'subtasks as done_subtasks_count' => function ($q) {
                    $q->where('status', 'done');
                }
            ])
            ->where('status', '!=', 'done')
            ->whereNull('parent_id')
            ->orderBy('status')
            ->orderByDesc('done_subtasks_count')
            ->orderByDesc('priority')
            ->get()
            ->groupBy(function ($task) {
                return $task->project->title ?? 'Inbox';
            });

        $projectStats = $tasks->map(function ($projectTasks) {
            return [
                'subtasks_total' => $projectTasks->sum('subtasks_count'),
                'subtasks_done'  => $projectTasks->sum('done_subtasks_count'),
            ];
        });

        return view('task.index', compact('tasks', 'projectStats'));
    }

    public function create()
    {
        $projects = Project::orderBy('title')->get();

        return view('task.create', compact('projects'));
    }
    public function store(Request $request)
    {
        $title       = $request->input('title');
        $project_id  = $request->input('project_id');
        $status      = $request->input('status');
        $priority = (int) $request->input('priority');
        $description = $request->input('description');
        $due_date    = $request->input('due_date');

        $request->validate([
            'title' => 'required|string|max:255',
        ]);

        $task = new Task();

        $task->title       = $title;
        $task->project_id  = $project_id ?: null;
        $task->status      = $status;
        $task->priority    = $priority;
        $task->description = $description;
        $task->due_date    = $due_date;

        $task->save();

        return redirect()->route('task.main')
            ->with('success', 'Задача добавлена');
    }
    public function parentTaskStore(Request $request)
    {
        $parentTask = Task::findOrFail($request->input('parent_id'));

        $subtask = $parentTask->subtasks()->create([
            'title'    => $request->input('title'),
            'status'   => 'todo',
            'priority' => 3,
        ]);

        return back();
    }
    public function edit(Request $request, $id)
    {
        $task = Task::findOrFail($id);

        $projects = Project::orderBy('title')->get();

        return view('task.edit', [
            'task'     => $task,
            'projects' => $projects,
        ]);
    }
    public function update(Request $request, $id)
    {
        // input
        $title       = $request->input('title');
        $description = $request->input('description');
        $project_id  = $request->input('project_id');
        $status      = $request->input('status');
        $priority    = (int) $request->input('priority');
        $due_date    = $request->input('due_date');

        // validate
        $request->validate([
            'title'    => 'required|string|max:255',
            'status'   => 'required|string',
            'priority' => 'required|integer|min:1|max:3',
        ]);

        // save
        $task = Task::findOrFail($id);

        if ($request->status === 'done') {
            $task->completed_at = now();
        } else {
            $task->completed_at = null;
        }

        $task->status = $request->status;
        $task->title       = $title;
        $task->description = $description;
        $task->project_id  = $project_id ?: null;
        $task->status      = $status;
        $task->priority    = $priority;
        $task->due_date    = $due_date;

        $task->save();

        return redirect()->route('task.main')
            ->with('success', 'Задача обновлена');
    }
    public function delete($id)
    {
        Task::findOrFail($id)->delete();
        return back()->with('success', 'Удалено');
    }
    public function show(Request $request, $id)
    {
        $task = Task::with([
            'subtasks' => function ($q) {
                $q->orderBy('created_at', 'desc');
            },
            'project',
            'links' => function ($q) {
                $q->latest();
            }
        ])->findOrFail($id);

        $task->setRelation(
            'notes',
            $task->notes()
                ->orderBy('repetitions', 'asc')
                ->latest()
                ->paginate(5)
        );

        $total = $task->subtasks->count();
        $done  = $task->subtasks->where('status', 'done')->count();

        $progress = $total > 0
            ? round(($done / $total) * 100)
            : 0;

        // Активность выполнения подзадач за последний год
        $activity = Task::where('parent_id', $task->id)
            ->where('status', 'done')
            ->whereNotNull('completed_at')
            ->where('completed_at', '>=', now()->subYear()->startOfDay())
            ->selectRaw('DATE(completed_at) as date, COUNT(*) as total')
            ->groupBy('date')
            ->pluck('total', 'date');

        return view('task.show', compact(
            'task',
            'progress',
            'done',
            'total',
            'activity'
        ));
    }
    public function toggleStatus(Task $task, CoinService $coinService)
    {
        if ($task->status === 'done') {
            $task->status = 'todo';
            $task->completed_at = null;
        } else {
            $task->status = 'done';
            $task->completed_at = now();

            $task->save();

            $coinService->rewardForTask($task);

            return back();
        }

        $task->save();

        return back();
    }
    public function editSubtask(Task $task)
    {
        // Проверяем, что это подзадача
        // Не обязательно, но удобно для UI
        $isSubtask = $task->parent_id !== null;

        return view('task.subtask.edit', compact('task', 'isSubtask'));
    }
    public function updateSubtask(Request $request, Task $task)
    {
        $request->validate([
            'title' => 'required|string|max:255',
        ]);

        $task->update([
            'title' => $request->input('title'),
        ]);

        return redirect()->back()->with('success', 'Подзадача обновлена');
    }
    public function promoteToTask(Task $task)
    {
        // защита
        if ($task->parent_id === null) {
            abort(400, 'Это уже задача');
        }

        $task->update([
            'parent_id'  => null,
            'project_id' => $task->parent?->project_id,
            'status'     => 'todo',
        ]);

        return redirect()
            ->route('task.show', $task->id)
            ->with('success', 'Подзадача стала задачей проекта');
    }
    public function copySubtask(Task $task, CoinService $coinService)
    {
        // защита: копируем только подзадачи
        if ($task->parent_id === null) {
            abort(400, 'Это не подзадача');
        }

        $task = Task::create([
            'title'       => $task->title,
            'description' => $task->description,
            'parent_id'   => $task->parent_id,
            'project_id' => $task->project_id
                ?? $task->parent?->project_id,
            'status'      => 'todo',
            'priority'    => $task->priority,
            'reward_coins'    => 15,
        ]);

        $user = User::first(); // если один пользователь
        $cost = 5;

        $coinService->spend(
            user: $user,
            amount: $cost,
            description: 'Создание задачи',
            task: $task
        );

        return back()->with('success', 'Подзадача скопирована');
    }
    public function refreshTask(Task $task, CoinService $coinService)
    {
        // защита: копируем только подзадачи
        if ($task->parent_id === null) {
            abort(400, 'Это не подзадача');
        }

        $user = User::first(); // если один пользователь
        $cost = 2;

        $coinService->refreshTask($user, $task, $cost);

        return back()->with('success', 'Подзадача продлена за 2 coins');
    }

    public function stale()
    {
        $tasks = Task::whereNotNull('parent_id')
            ->where('created_at', '<', now()->subDays(7))
            ->whereIn('status', ['todo', 'in_progress'])
            ->with(['parent', 'project'])
            ->orderBy('created_at')
            ->get();
        $count = $tasks->count();

        return view('task.stale', compact('tasks', 'count'));
    }
}
