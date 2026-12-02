<?php

namespace App\Models;

class GoalMilestone extends OwnedModel
{
    protected $table = 'goal_milestones';

    protected $fillable = ['id', 'user_id', 'goal_id', 'title', 'done', 'position'];

    protected function casts(): array
    {
        return ['done' => 'boolean', 'position' => 'integer'];
    }
}
