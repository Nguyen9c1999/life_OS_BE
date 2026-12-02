<?php

namespace App\Models;

class Meal extends OwnedModel
{
    protected $table = 'meals';

    protected $fillable = ['id', 'user_id', 'date', 'name', 'type', 'calories', 'protein'];

    protected function casts(): array
    {
        return ['calories' => 'integer', 'protein' => 'float'];
    }
}
