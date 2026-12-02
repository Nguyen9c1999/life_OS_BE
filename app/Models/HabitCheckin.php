<?php

namespace App\Models;

class HabitCheckin extends OwnedModel
{
    protected $table = 'habit_checkins';

    protected $fillable = ['id', 'user_id', 'habit_id', 'date'];

    protected function casts(): array
    {
        return [];
    }
}
