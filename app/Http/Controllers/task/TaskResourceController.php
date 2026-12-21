<?php

namespace App\Http\Controllers\task;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Models\TaskNote;
use App\Models\TaskLink;
use Illuminate\Http\Request;

class TaskResourceController extends Controller
{
    // Добавить заметку
    public function storeNote(Request $request, Task $task)
    {
        $data = $request->validate([
            'content' => 'required|string|max:10000',
        ]);

        $task->notes()->create($data);

        return back()->with('success', 'Заметка добавлена');
    }

    // Обновить заметку
    public function updateNote(
        Request $request,
        Task $task,
        TaskNote $note
    ) {
        abort_unless($note->task_id === $task->id, 404);

        $data = $request->validate([
            'content' => 'required|string|max:10000',
        ]);

        $note->update($data);

        return back()->with('success', 'Заметка обновлена');
    }

    // Удалить заметку
    public function deleteNote(Task $task, TaskNote $note)
    {
        abort_unless($note->task_id === $task->id, 404);

        $note->delete();

        return back()->with('success', 'Заметка удалена');
    }

    // Добавить ссылку
    public function storeLink(Request $request, Task $task)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'url' => 'required|url:http,https|max:2048',
        ]);

        $task->links()->create($data);

        return back()->with('success', 'Ссылка добавлена');
    }

    // Обновить ссылку
    public function updateLink(
        Request $request,
        Task $task,
        TaskLink $link
    ) {
        abort_unless($link->task_id === $task->id, 404);

        $data = $request->validate([
            'title' => 'required|string|max:255',
            'url' => 'required|url:http,https|max:2048',
        ]);

        $link->update($data);

        return back()->with('success', 'Ссылка обновлена');
    }

    // Удалить ссылку
    public function deleteLink(Task $task, TaskLink $link)
    {
        abort_unless($link->task_id === $task->id, 404);

        $link->delete();

        return back()->with('success', 'Ссылка удалена');
    }
    public function repeatNote(Task $task, TaskNote $note)
    {
        // Проверяем принадлежность заметки задаче
        abort_unless($note->task_id === $task->id, 404);

        $note->increment('repetitions');

        return back()->with('success', 'Повторение засчитано!');
    }
}
