<?php

namespace App\Models;

class WorkoutSchedule extends OwnedModel
{
    protected $table = 'workout_schedules';

    protected $fillable = ['id', 'user_id', 'title', 'weekday', 'time', 'exercise_ids'];

    protected function casts(): array
    {
        return ['weekday' => 'integer', 'exercise_ids' => 'array'];
    }
}
