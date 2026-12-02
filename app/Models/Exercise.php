<?php

namespace App\Models;

class Exercise extends OwnedModel
{
    protected $table = 'exercises';

    protected $fillable = ['id', 'user_id', 'name', 'muscle', 'sets', 'reps', 'weight', 'rest'];

    protected function casts(): array
    {
        return ['sets' => 'integer', 'reps' => 'integer', 'weight' => 'float', 'rest' => 'integer'];
    }
}
