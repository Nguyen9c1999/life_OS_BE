<?php

namespace App\Models;

class HealthEntry extends OwnedModel
{
    protected $table = 'health_entries';

    protected $fillable = ['id', 'user_id', 'date', 'weight', 'extra_calories', 'extra_protein', 'water', 'sleep', 'steps'];

    protected function casts(): array
    {
        return ['weight' => 'float', 'extra_calories' => 'integer', 'extra_protein' => 'float', 'water' => 'float', 'sleep' => 'float', 'steps' => 'integer'];
    }
}
