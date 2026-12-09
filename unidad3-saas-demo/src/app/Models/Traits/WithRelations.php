<?php

namespace App\Models\Traits;

trait WithRelations
{
    public function scopeWithRelations($query)
    {
        return $query->with(['tenant']);
    }
}
