<?php

namespace App\Models;

class Goal extends OwnedModel
{
    protected $table = 'goals';

    protected $fillable = ['id', 'user_id', 'title', 'area', 'period', 'deadline', 'priority', 'progress'];

    protected function casts(): array
    {
        return ['progress' => 'integer'];
    }

    public function milestones()
    {
        return $this->hasMany(GoalMilestone::class)->orderBy('position');
    }

    public function history()
    {
        return $this->hasMany(GoalUpdate::class)->orderByDesc('at');
    }
}
