<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\TaskBlock;
use Illuminate\Http\Request;
use App\Services\CoinService;

use Illuminate\Support\Facades\DB;
use App\Models\User;

class TaskBlockController extends Controller
{
    public function index()
    {
        $blocks = TaskBlock::withCount([
            'tasks',

            'tasks as completed_tasks_count' => function ($query) {
                $query->where('status', 'done');
            },

            'tasks as completed_today_count' => function ($query) {
                $query->where('status', 'done')
                    ->whereDate('completed_at', today());
            },

            'tasks as completed_week_count' => function ($query) {
                $query->where('status', 'done')
                    ->whereBetween('completed_at', [
                        now()->startOfWeek(),
                        now()->endOfWeek(),
                    ]);
            },

            'tasks as completed_month_count' => function ($query) {
                $query->where('status', 'done')
                    ->whereBetween('completed_at', [
                        now()->startOfMonth(),
                        now()->endOfMonth(),
                    ]);
            },

        ])->orderBy('title')->get();

        return view('task-blocks.index', compact('blocks'));
    }

    public function create()
    {
        return view('task-blocks.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        $block = TaskBlock::create($data);

        return redirect()
            ->route('task-blocks.show', $block)
            ->with('success', 'Блок создан!');
    }

    public function show(TaskBlock $taskBlock)
    {
        // Загружаем все задачи блока, включая завершённые
        $taskBlock->load([
            'tasks' => fn($query) => $query
                ->with(['project', 'parent'])
                ->whereNotNull('parent_id')
                ->orderByDesc('id'),
        ]);

        // Активные задачи
        $activeTasks = $taskBlock->tasks
            ->where('status', '!=', 'done');

        // Завершённые задачи
        $completedTasks = $taskBlock->tasks
            ->where('status', 'done');

        // Доступные для добавления задачи
        $availableTasks = Task::whereNotNull('parent_id')
            ->where('status', '!=', 'done')
            ->whereDoesntHave('taskBlocks', function ($query) use ($taskBlock) {
                $query->where('task_blocks.id', $taskBlock->id);
            })
            ->with(['project', 'parent'])
            ->orderByDesc('id')
            ->get();

        return view('task-blocks.show', compact(
            'taskBlock',
            'availableTasks',
            'activeTasks',
            'completedTasks',
        ));
    }

    public function update(Request $request, TaskBlock $taskBlock)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        $taskBlock->update($data);

        return back()->with('success', 'Блок обновлён!');
    }

    public function destroy(TaskBlock $taskBlock)
    {
        $taskBlock->delete();

        return redirect()
            ->route('task-blocks.index')
            ->with('success', 'Блок удалён!');
    }

    public function attachTasks(
        Request $request,
        TaskBlock $taskBlock
    ) {
        $data = $request->validate([
            'task_ids' => ['required', 'array', 'min:1'],
            'task_ids.*' => ['required', 'integer', 'distinct', 'exists:tasks,id'],
        ]);

        $taskBlock->tasks()->syncWithoutDetaching(
            $data['task_ids']
        );

        return back()->with('success', 'Задачи добавлены в блок!');
    }

    public function detachTask(
        TaskBlock $taskBlock,
        Task $task
    ) {
        $taskBlock->tasks()->detach($task->id);

        return back()->with('success', 'Задача удалена из блока!');
    }
    public function close(TaskBlock $taskBlock, CoinService $coinService)
    {
        $taskBlock->update([
            'is_closed' => true,
            'closed_at' => now(),
        ]);
        $coinService->rewardForBlock($taskBlock);
        return back()->with('success', 'Блок закрыт!');
    }

    public function reopen(TaskBlock $taskBlock)
    {
        $taskBlock->update([
            'is_closed' => false,
            'closed_at' => null,
        ]);

        return back()->with('success', 'Блок снова открыт!');
    }
    public function copy(TaskBlock $taskBlock, CoinService $coinService)
    {
        $newBlock = DB::transaction(function () use ($taskBlock, $coinService) {

            // Получаем базовое название без номера и "(копия)"
            $baseTitle = trim($taskBlock->title);

            $baseTitle = preg_replace('/\s*\(копия\)$/iu', '', $baseTitle);
            $baseTitle = preg_replace('/\s+\d+$/u', '', $baseTitle);

            // Находим все существующие версии этого блока
            $titles = TaskBlock::where('title', $baseTitle)
                ->orWhere('title', 'like', $baseTitle . ' %')
                ->lockForUpdate()
                ->pluck('title');

            // Определяем максимальный номер
            $maxNumber = 1;

            foreach ($titles as $title) {

                if ($title === $baseTitle) {
                    $maxNumber = max($maxNumber, 1);
                }

                if (preg_match('/^' . preg_quote($baseTitle, '/') . '\s+(\d+)$/u', $title, $matches)) {
                    $maxNumber = max($maxNumber, (int) $matches[1]);
                }
            }

            // Копируем блок
            $newBlock = $taskBlock->replicate();

            $newBlock->title = $baseTitle . ' #' . ($maxNumber + 1);

            if (array_key_exists('status', $newBlock->getAttributes())) {
                $newBlock->status = 'active';
            }

            $newBlock->save();

            // Копируем задачи блока
            foreach ($taskBlock->tasks as $task) {

                $newTask = $task->replicate();

                $newTask->status = 'todo';
                $newTask->completed_at = null;
                $newTask->coins_awarded = false;

                $newTask->save();

                $user = User::first();
                $cost = 5;

                $coinService->spend(
                    user: $user,
                    amount: $cost,
                    description: 'Создание задачи',
                    task: $task
                );

                $newTask->taskBlocks()->attach($newBlock->id);
            }

            return $newBlock;
        });

        return redirect()
            ->route('task-blocks.show', $newBlock)
            ->with('success', 'Блок успешно скопирован!');
    }
}
