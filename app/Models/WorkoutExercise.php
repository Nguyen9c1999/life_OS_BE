<?php

namespace App\Models;

class WorkoutExercise extends OwnedModel
{
    protected $table = 'workout_exercises';

    protected $fillable = ['id', 'user_id', 'workout_id', 'exercise_id', 'name', 'muscle', 'sets', 'reps', 'weight', 'rest', 'position'];

    protected function casts(): array
    {
        return ['sets' => 'integer', 'reps' => 'integer', 'weight' => 'float', 'rest' => 'integer', 'position' => 'integer'];
    }
}
