<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['name', 'description', 'tenant_id'])]
class Project extends Model
{
    use BelongsToTenant;
    use SoftDeletes;

    protected static function booted(): void
    {
        static::deleting(function (Project $project): void {
            // The FK cascade only fires on hard deletes; mirror it for soft deletes.
            $project->tasks()->update(['deleted_at' => now()]);
        });
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }
}
