@extends('adminlte::page')

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/simplemde/dist/simplemde.min.css">

@section('title', 'Dashboard')

@section('content_header')

@section('content')

<div class="mb-3">
    <a href="{{ route('task.main') }}" class="btn btn-default">
        <i class="fas fa-arrow-left"></i> Вернуться к задачам
    </a>
</div>
<div class="card">
    <div class="card-header">
        <h3 class="card-title">{{ $task->title }}</h3>
        <div class="card-tools">
            <a href="{{ route('task.edit', $task->id) }}"
                class="btn btn-sm btn-warning">
                <i class="fas fa-edit"></i>
            </a>
        </div>
    </div>
    <hr>

    <div class="card-body">

        <div class="markdown-body">
            {!! \Illuminate\Support\Str::markdown($task->description ?? '') !!}
        </div>

        <hr>


        <hr>

        {{-- ЗАМЕТКИ --}}
        <div class="mb-4">
            <h5>
                <i class="fas fa-sticky-note text-warning mr-1"></i>
                Заметки
                <span class="badge badge-secondary">{{ $task->notes->count() }}</span>
            </h5>

            {{-- Добавление заметки --}}
            <form action="{{ route('task.notes.store', $task->id) }}" method="POST">
                @csrf

                <div class="form-group">
                    <textarea
                        name="content"
                        id="editor"
                        class="form-control"
                        rows="5">{{ old('content') }}</textarea>
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Добавить заметку
                </button>
            </form>

            {{-- Список заметок --}}
            @foreach($task->notes as $note)
            <div class="card card-body bg-light mt-2 mb-2">

                <div class="d-flex justify-content-between">
                    <small class="text-muted">
                        {{ $note->created_at->format('d.m.Y H:i') }}
                    </small>

                    <div>
                        <form method="POST"
                            action="{{ route('task.notes.delete', [$task->id, $note->id]) }}"
                            class="d-inline"
                            onsubmit="return confirm('Удалить заметку?')">
                            @csrf
                            @method('DELETE')

                            <button class="btn btn-xs btn-outline-danger">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </div>
                </div>

                <div class="mt-2">
                    <div class="markdown-body">
                        {!! \Illuminate\Support\Str::markdown($note->content ?? '') !!}
                    </div>
                </div>

                <details class="mt-2">
                    <summary class="text-primary" style="cursor:pointer">
                        Редактировать
                    </summary>

                    <form method="POST"
                        action="{{ route('task.notes.update', [$task->id, $note->id]) }}"
                        class="mt-2">
                        @csrf
                        @method('PUT')

                        <textarea name="content"
                            id="editor"
                            class="form-control"
                            rows="3"
                            required>{{ $note->content }}</textarea>

                        <button class="btn btn-sm btn-success mt-2">
                            Сохранить
                        </button>
                    </form>
                </details>
            </div>
            @endforeach
        </div>

        <hr>

        {{-- ССЫЛКИ --}}
        <div class="mb-4">
            <h5>
                <i class="fas fa-link text-info mr-1"></i>
                Полезные ссылки
                <span class="badge badge-secondary">{{ $task->links->count() }}</span>
            </h5>

            {{-- Добавление ссылки --}}
            <form method="POST" action="{{ route('task.links.store', $task->id) }}">
                @csrf

                <div class="form-group">
                    <input type="text"
                        name="title"
                        class="form-control mb-2"
                        placeholder="Название ссылки"
                        required>

                    <input type="url"
                        name="url"
                        class="form-control"
                        placeholder="https://example.com"
                        required>
                </div>

                <button class="btn btn-sm btn-primary">
                    <i class="fas fa-plus"></i> Добавить ссылку
                </button>
            </form>

            {{-- Список ссылок --}}
            @foreach($task->links as $link)
            <div class="d-flex align-items-center justify-content-between border-bottom py-2">

                <div class="flex-grow-1">
                    <i class="fas fa-external-link-alt text-muted mr-1"></i>

                    <a href="{{ $link->url }}"
                        target="_blank"
                        rel="noopener noreferrer">
                        {{ $link->title }}
                    </a>

                    <div class="small text-muted text-truncate">
                        {{ $link->url }}
                    </div>

                    <details class="mt-1">
                        <summary class="text-primary small" style="cursor:pointer">
                            Редактировать
                        </summary>

                        <form method="POST"
                            action="{{ route('task.links.update', [$task->id, $link->id]) }}"
                            class="mt-2">
                            @csrf
                            @method('PUT')

                            <input type="text"
                                name="title"
                                value="{{ $link->title }}"
                                class="form-control form-control-sm mb-2"
                                required>

                            <input type="url"
                                name="url"
                                value="{{ $link->url }}"
                                class="form-control form-control-sm mb-2"
                                required>

                            <button class="btn btn-sm btn-success">
                                Сохранить
                            </button>
                        </form>
                    </details>
                </div>

                <form method="POST"
                    action="{{ route('task.links.delete', [$task->id, $link->id]) }}"
                    onsubmit="return confirm('Удалить ссылку?')">
                    @csrf
                    @method('DELETE')

                    <button class="btn btn-sm btn-outline-danger ml-2">
                        <i class="fas fa-trash"></i>
                    </button>
                </form>
            </div>
            @endforeach
        </div>

        <hr>



        @if($total > 0)
        <div class="mb-3">
            <small class="text-muted">
                Выполнено {{ $done }} из {{ $total }}
            </small>

            <div class="progress">
                <div class="progress-bar
            {{ $progress == 100 ? 'bg-success' : 'bg-info' }}"
                    role="progressbar"
                    style="width: {{ $progress }}%">
                    {{ $progress }}%
                </div>
            </div>
        </div>
        @endif
        <h5>Подзадачи</h5>

        <form method="POST" action="{{ route('task.store-parent') }}">
            @csrf
            <input type="hidden" name="parent_id" value="{{ $task->id }}">
            <div class="input-group mb-3">
                <input type="text"
                    name="title"
                    class="form-control"
                    placeholder="Новая подзадача"
                    required>

                <div class="input-group-append">
                    <button class="btn btn-outline-primary">
                        <i class="fas fa-plus"></i>
                    </button>
                </div>
            </div>
        </form>
        @foreach($task->subtasks->where('status', '!=', 'done') as $subtask)
        <div class="d-flex align-items-center justify-content-between mb-2{{ $subtask->created_at->lt(now()->subDays(14)) ? 'bg-light border-left border-danger pl-2' : '' }}">

            {{-- Toggle --}}
            <form method="POST" action="{{ route('task.toggle', $subtask->id) }}">
                @csrf
                <input type="checkbox"
                    onchange="this.form.submit()"
                    {{ $subtask->status === 'done' ? 'checked' : '' }}>
            </form>

            {{-- Title + meta --}}
            <div class="flex-grow-1 ml-2">

                <div class="{{ $subtask->status === 'done' ? 'text-muted text-decoration-line-through' : '' }}">
                    {{ $subtask->title }}
                </div>

                {{-- Meta --}}
                <div class="text-muted small">
                    @php
                    $isOld = $subtask->created_at->lt(now()->subDays(3));
                    $isOpen = $subtask->status !== 'done';
                    @endphp

                    @if($isOld && $isOpen)
                    <span class="badge bg-danger ml-1">
                        {{ $subtask->created_at->diffInDays() }} дн
                    </span>
                    @endif
                    <span title="{{ $subtask->created_at }}">
                        ({{ $subtask->created_at->format('d.m.Y H:i') }})
                    </span>
                </div>
            </div>

            {{-- Actions --}}
            <div class="btn-group btn-group-sm ml-2">
                <a href="{{ route('subtask.edit', $subtask->id) }}"
                    class="btn btn-warning" title="Редактировать">
                    <i class="fas fa-edit"></i>
                </a>

                <form method="POST" action="{{ route('subtask.copy', $subtask->id) }}">
                    @csrf
                    <button class="btn btn-outline-secondary" title="Копировать">
                        <i class="fas fa-copy"></i>
                    </button>
                </form>

                <form method="POST"
                    action="{{ route('subtask.promote', $subtask->id) }}"
                    onsubmit="return confirm('Преобразовать в задачу?')">
                    @csrf
                    <button class="btn btn-outline-primary" title="Преобразовать в задачу">
                        <i class="fas fa-level-up-alt"></i>
                    </button>
                </form>

                <form method="POST"
                    action="{{ route('task.delete', $subtask->id) }}"
                    onsubmit="return confirm('Удалить подзадачу?')">
                    @csrf
                    <button class="btn btn-danger" title="Удалить">
                        <i class="fas fa-trash"></i>
                    </button>
                </form>
            </div>

        </div>
        @endforeach
        <button class="btn btn-sm btn-outline-secondary mb-2"
            onclick="document.getElementById('done-subtasks').classList.toggle('d-none')">
            Показать выполненные
        </button>
        {{-- Выполненные --}}
        <div id="done-subtasks" class="d-none mt-2">
            <hr>
            <small class="text-muted">Выполненные</small>

            @foreach($task->subtasks->where('status','done') as $subtask)
            <div class="d-flex align-items-center justify-content-between mb-2{{ $subtask->created_at->lt(now()->subDays(14)) ? 'bg-light border-left border-danger pl-2' : '' }}">

                {{-- Toggle --}}
                <form method="POST" action="{{ route('task.toggle', $subtask->id) }}">
                    @csrf
                    <input type="checkbox"
                        onchange="this.form.submit()"
                        {{ $subtask->status === 'done' ? 'checked' : '' }}>
                </form>

                {{-- Title + meta --}}
                <div class="flex-grow-1 ml-2">

                    <div class="{{ $subtask->status === 'done' ? 'text-muted text-decoration-line-through' : '' }}">
                        {{ $subtask->title }}
                    </div>

                    {{-- Meta --}}
                    <div class="text-muted small">
                        @php
                        $isOld = $subtask->created_at->lt(now()->subDays(3));
                        $isOpen = $subtask->status !== 'done';
                        @endphp

                        @if($isOld && $isOpen)
                        <span class="badge bg-danger ml-1">
                            {{ $subtask->created_at->diffInDays() }} дн
                        </span>
                        @endif
                        <span title="{{ $subtask->created_at }}">
                            Создано:{{ $subtask->created_at->format('d.m.Y H:i') }}
                        </span>
                        <span title="{{ $subtask->updated_at }}">
                            Обновлено:{{ $subtask->updated_at->format('d.m.Y H:i') }}
                        </span>
                    </div>
                </div>

                {{-- Actions --}}
                <div class="btn-group btn-group-sm ml-2">
                    <a href="{{ route('subtask.edit', $subtask->id) }}"
                        class="btn btn-warning" title="Редактировать">
                        <i class="fas fa-edit"></i>
                    </a>

                    <form method="POST" action="{{ route('subtask.copy', $subtask->id) }}">
                        @csrf
                        <button class="btn btn-outline-secondary" title="Копировать">
                            <i class="fas fa-copy"></i>
                        </button>
                    </form>

                    <form method="POST"
                        action="{{ route('subtask.promote', $subtask->id) }}"
                        onsubmit="return confirm('Преобразовать в задачу?')">
                        @csrf
                        <button class="btn btn-outline-primary" title="Преобразовать в задачу">
                            <i class="fas fa-level-up-alt"></i>
                        </button>
                    </form>

                    <form method="POST"
                        action="{{ route('task.delete', $subtask->id) }}"
                        onsubmit="return confirm('Удалить подзадачу?')">
                        @csrf
                        <button class="btn btn-danger" title="Удалить">
                            <i class="fas fa-trash"></i>
                        </button>
                    </form>
                </div>

            </div>
            @endforeach
        </div>

    </div>
</div>
@stop

@push('js')
<script src="https://cdn.jsdelivr.net/npm/simplemde/dist/simplemde.min.js"></script>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const textarea = document.getElementById('editor');

        if (!textarea) return;

        const simplemde = new SimpleMDE({
            element: textarea,
            spellChecker: false,
            toolbar: [
                "bold", "italic", "heading", "|",
                "unordered-list", "ordered-list", "|",
                "link", "code", "preview"
            ]
        });

        textarea.closest('form').addEventListener('submit', function() {
            simplemde.value();
        });
    });
</script>
@endpush