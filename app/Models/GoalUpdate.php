<?php

namespace App\Models;

class GoalUpdate extends OwnedModel
{
    protected $table = 'goal_updates';

    protected $fillable = ['id', 'user_id', 'goal_id', 'at', 'text'];

    protected function casts(): array
    {
        return ['at' => 'datetime'];
    }
}
