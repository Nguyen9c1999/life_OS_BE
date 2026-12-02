<?php

namespace App\Models;

class Task extends OwnedModel
{
    protected $table = 'tasks';

    protected $fillable = ['id', 'user_id', 'title', 'area', 'date', 'time', 'status', 'important'];

    protected function casts(): array
    {
        return ['important' => 'boolean'];
    }
}
