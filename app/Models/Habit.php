<?php

namespace App\Models;

class Habit extends OwnedModel
{
    protected $table = 'habits';

    protected $fillable = ['id', 'user_id', 'title', 'color'];

    protected function casts(): array
    {
        return [];
    }

    public function checkins()
    {
        return $this->hasMany(HabitCheckin::class);
    }
}
