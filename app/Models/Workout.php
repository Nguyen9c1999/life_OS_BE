<?php

namespace App\Models;

class Workout extends OwnedModel
{
    protected $table = 'workouts';

    protected $fillable = ['id', 'user_id', 'date', 'name', 'duration', 'client_id'];

    protected function casts(): array
    {
        return ['duration' => 'integer'];
    }

    public function exercises()
    {
        return $this->hasMany(WorkoutExercise::class)->orderBy('position');
    }
}
