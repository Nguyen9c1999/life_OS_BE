<?php

namespace App\Models;

class CoachMessage extends OwnedModel
{
    protected $table = 'coach_messages';

    protected $fillable = ['id', 'user_id', 'role', 'text', 'position'];

    protected function casts(): array
    {
        return ['position' => 'integer'];
    }
}
