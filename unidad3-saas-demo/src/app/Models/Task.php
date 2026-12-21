<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['title', 'is_done', 'project_id', 'user_id', 'tenant_id', 'assigned_to', 'due_date', 'priority'])]
class Task extends Model
{
    use BelongsToTenant;
    use SoftDeletes;

    /**
     * Sin contexto de tenant (seeders, consola), la tarea hereda
     * el tenant de su proyecto.
     */
    protected static function booted(): void
    {
        static::creating(function (Task $task): void {
            $task->tenant_id ??= $task->project?->tenant_id;
        });
    }

    protected function casts(): array
    {
        return [
            'is_done' => 'boolean',
            'due_date' => 'date',
            'priority' => 'string',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function scopeOverdue($query)
    {
        return $query->whereNotNull('due_date')
            ->whereDate('due_date', '<', today())
            ->where('is_done', false);
    }

    public function scopeAssignedTo($query, int $userId)
    {
        return $query->where('assigned_to', $userId);
    }
}
