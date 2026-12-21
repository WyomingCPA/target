<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Laravel\Fortify\Features;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\dashboard\DashboardController;
use App\Http\Controllers\ai\AiController;
use App\Http\Controllers\goal\GoalController;
use App\Http\Controllers\project\ProjectController;
use App\Http\Controllers\task\TaskController;
use App\Http\Controllers\task\CompletedTaskController;
use App\Http\Controllers\task\TaskGeneratorController;
use App\Http\Controllers\task\TaskDecompositionController;
use App\Http\Controllers\idea\IdeaController;
use App\Http\Controllers\prompt\PromptController;
use App\Http\Controllers\smoke\SmokeController;
use App\Http\Controllers\coins\CoinController;
use App\Http\Controllers\ShopItemController;
use App\Http\Controllers\TaskBlockController;
use App\Http\Controllers\task\TaskResourceController;

Route::get('/', function () {
    return view('welcome');
});

Auth::routes();

Route::group(['prefix' => 'dashboard', 'middleware' => 'auth',], function () {
    Route::get('', [DashboardController::class, 'index'])->name('main');
    Route::get('/metric', [DashboardController::class, 'metric'])->name('metric');
    Route::get('/transactions', [DashboardController::class, 'transactions'])->name('transactions');
});

Route::group(['prefix' => 'ai', 'middleware' => 'auth',], function () {
    Route::get('', [AiController::class, 'index'])->name('main');
    Route::get('idea', [AiController::class, 'idea'])->name('idea');
    Route::get('decomposition-task', [AiController::class, 'decompositionTask'])->name('decomposition-task');
    Route::get('plan', [AiController::class, 'plan'])->name('plan');
});


Route::group(['prefix' => 'shop', 'middleware' => 'auth',], function () {
    Route::get('', [ShopItemController::class, 'index'])->name('shop.main');
    Route::get('create', [ShopItemController::class, 'create'])->name('shop.create');
    Route::post('store', [ShopItemController::class, 'store'])->name('shop.store');
    Route::post('delete/{id}', [ShopItemController::class, 'delete'])->name('shop.delete');
    Route::post('buy/{item}', [ShopItemController::class, 'buy'])->name('shop.buy');
    Route::get('/my-purchases', [ShopItemController::class, 'myPurchases'])
        ->name('shop.purchases');
    Route::post('/shop-purchases/{purchase}/use', [ShopItemController::class, 'usePurchase'])->name('shop.use');
    Route::get('edit/{item}', [ShopItemController::class, 'edit'])->name('shop.edit');
    Route::post('/update/{item}', [ShopItemController::class, 'update'])->name('shop.update');
    Route::patch('/shop/purchases/{purchase}/notes', [ShopItemController::class, 'updateNotes'])->name('shop.purchase.notes.update');
});

Route::group(['prefix' => 'goal', 'middleware' => 'auth',], function () {
    Route::get('', [GoalController::class, 'index'])->name('goal.main');
    Route::get('create', [GoalController::class, 'create'])->name('goal.create');
    Route::post('store', [GoalController::class, 'store'])->name('goal.store');
    Route::get('/edit/{id}', [GoalController::class, 'edit'])->name('goal.edit');
    Route::post('delete/{id}', [GoalController::class, 'delete'])->name('goal.delete');
    Route::post('/update/{id}', [GoalController::class, 'update'])->name('goal.update');
});

Route::group(['prefix' => 'project', 'middleware' => 'auth',], function () {
    Route::get('', [ProjectController::class, 'index'])->name('project.main');
    Route::get('create', [ProjectController::class, 'create'])->name('project.create');
    Route::get('show', [ProjectController::class, 'show'])->name('project.show');
    Route::post('store', [ProjectController::class, 'store'])->name('project.store');
    Route::get('/edit/{id}', [ProjectController::class, 'edit'])->name('project.edit');
    Route::post('delete/{id}', [ProjectController::class, 'delete'])->name('project.delete');
    Route::post('/update/{id}', [ProjectController::class, 'update'])->name('project.update');
});
Route::group(['prefix' => 'task-blocks', 'middleware' => 'auth',], function () {
    Route::get('/', [TaskBlockController::class, 'index'])
        ->name('task-blocks.index');

    Route::get('/task-blocks/create', [TaskBlockController::class, 'create'])
        ->name('task-blocks.create');

    Route::post('/task-blocks', [TaskBlockController::class, 'store'])
        ->name('task-blocks.store');

    Route::get('/task-blocks/{taskBlock}', [TaskBlockController::class, 'show'])
        ->name('task-blocks.show');

    Route::put('/task-blocks/{taskBlock}', [TaskBlockController::class, 'update'])
        ->name('task-blocks.update');

    Route::delete('/task-blocks/{taskBlock}', [TaskBlockController::class, 'destroy'])
        ->name('task-blocks.destroy');

    Route::post('/task-blocks/{taskBlock}/tasks', [TaskBlockController::class, 'attachTasks'])->name('task-blocks.tasks.attach');
    Route::delete('/task-blocks/{taskBlock}/tasks/{task}', [TaskBlockController::class, 'detachTask'])->name('task-blocks.tasks.detach');
    Route::post('/task-blocks/{taskBlock}/close', [TaskBlockController::class, 'close'])->name('task-blocks.close');
    Route::post('/task-blocks/{taskBlock}/reopen', [ TaskBlockController::class, 'reopen'])->name('task-blocks.reopen');
    Route::post('/task-blocks/{taskBlock}/copy', [TaskBlockController::class, 'copy'])->name('task-blocks.copy');
});


Route::group(['prefix' => 'task', 'middleware' => 'auth',], function () {
    Route::get('', [TaskController::class, 'index'])->name('task.main');
    Route::get('create', [TaskController::class, 'create'])->name('task.create');
    Route::get('show/{id}', [TaskController::class, 'show'])->name('task.show');
    Route::post('store', [TaskController::class, 'store'])->name('task.store');
    Route::post('store-parent', [TaskController::class, 'parentTaskStore'])->name('task.store-parent');
    Route::get('/edit/{id}', [TaskController::class, 'edit'])->name('task.edit');
    Route::post('delete/{id}', [TaskController::class, 'delete'])->name('task.delete');
    Route::post('/update/{id}', [TaskController::class, 'update'])->name('task.update');
    Route::post('/tasks/{task}/toggle', [TaskController::class, 'toggleStatus'])->name('task.toggle');
    Route::get('completed', [CompletedTaskController::class, 'index'])->name('task.completed');
    Route::post('generate', [TaskGeneratorController::class, 'store'])->name('task.generate');
    Route::get('templates', [TaskGeneratorController::class, 'index'])->name('tasks.templates.index');
    Route::post('decompose', [TaskDecompositionController::class, 'store'])->name('task.decompose');
    Route::get('decompose/create', [TaskDecompositionController::class, 'create'])->name('task.decompose.create');
    Route::get('stale', [TaskController::class, 'stale'])->name('task.stale');

    Route::post('/task/{task}/notes/{note}/repeat', [TaskResourceController::class, 'repeatNote'])->name('task.notes.repeat');

    Route::get('/subtask/{task}/edit', [TaskController::class, 'editSubtask'])->name('subtask.edit');
    Route::post('/subtask/{task}', [TaskController::class, 'updateSubtask'])->name('subtask.update');
    Route::post('/subtask/{task}/promote', [TaskController::class, 'promoteToTask'])->name('subtask.promote');
    Route::post('/subtasks/{task}/copy', [TaskController::class, 'copySubtask'])->name('subtask.copy');
    Route::post('/subtasks/{task}/refresh', [TaskController::class, 'refreshTask'])->name('subtask.refreshTask');
});

Route::group(['prefix' => 'coins', 'middleware' => 'auth',], function () {
    Route::post('/coins/add', [CoinController::class, 'addCoins'])->name('coins.add');
});
Route::group(['prefix' => 'smoke', 'middleware' => 'auth',], function () {
    Route::get('', [SmokeController::class, 'index'])->name('smokes.main');
    Route::post('/smokes', [SmokeController::class, 'store'])->name('smokes.store');
});


Route::group(['prefix' => 'idea', 'middleware' => 'auth',], function () {
    Route::get('', [IdeaController::class, 'index'])->name('idea.main');
    Route::get('create', [IdeaController::class, 'create'])->name('idea.create');
    Route::get('show', [IdeaController::class, 'show'])->name('idea.show');
    Route::post('store', [IdeaController::class, 'store'])->name('idea.store');
    Route::get('/edit/{id}', [IdeaController::class, 'edit'])->name('idea.edit');
    Route::post('delete/{id}', [IdeaController::class, 'delete'])->name('idea.delete');
    Route::post('/update/{id}', [IdeaController::class, 'update'])->name('idea.update');
});

Route::group(['prefix' => 'prompt', 'middleware' => 'auth',], function () {
    Route::get('', [PromptController::class, 'index'])->name('prompt.main');
    Route::get('create', [PromptController::class, 'create'])->name('prompt.create');
    Route::get('show', [PromptController::class, 'show'])->name('prompt.show');
    Route::post('store', [PromptController::class, 'store'])->name('prompt.store');
    Route::get('/edit/{id}', [PromptController::class, 'edit'])->name('prompt.edit');
    Route::post('delete/{id}', [PromptController::class, 'delete'])->name('prompt.delete');
    Route::post('/update/{id}', [PromptController::class, 'update'])->name('prompt.update');
});

Route::prefix('task/{task}')->name('task.')->group(function () {

    // Заметки
    Route::post('/notes', [TaskResourceController::class, 'storeNote'])
        ->name('notes.store');

    Route::put('/notes/{note}', [TaskResourceController::class, 'updateNote'])
        ->name('notes.update');

    Route::delete('/notes/{note}', [TaskResourceController::class, 'deleteNote'])
        ->name('notes.delete');

    // Ссылки
    Route::post('/links', [TaskResourceController::class, 'storeLink'])
        ->name('links.store');

    Route::put('/links/{link}', [TaskResourceController::class, 'updateLink'])
        ->name('links.update');

    Route::delete('/links/{link}', [TaskResourceController::class, 'deleteLink'])
        ->name('links.delete');
});
