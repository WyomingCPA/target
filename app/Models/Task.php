<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;


class Task extends Model
{
    protected $fillable = [
        'project_id',
        'parent_id',
        'title',
        'description',
        'type',
        'status',
        'priority',
        'due_date',
        'completed_at',
        'reward_coins',
        'created_at'
    ];

    protected $casts = [
        'due_date' => 'date',
        'completed_at' => 'datetime',
    ];
    protected $attributes = [
        'reward_coins' => 10,
    ];

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    // Подзадачи
    public function subtasks()
    {
        return $this->hasMany(Task::class, 'parent_id');
    }

    // Родительская задача
    public function parent()
    {
        return $this->belongsTo(Task::class, 'parent_id');
    }
    public function scopeCompleted($query)
    {
        return $query
            ->where('status', 'done')
            ->whereNull('parent_id'); // ⛔ не подзадачи
    }
    public function taskBlocks(): BelongsToMany
    {
        return $this->belongsToMany(
            TaskBlock::class,
            'task_block',
            'task_id',
            'task_block_id'
        )->withTimestamps();
    }
    public function notes()
    {
        return $this->hasMany(TaskNote::class);
    }

    public function links()
    {
        return $this->hasMany(TaskLink::class);
    }
}
