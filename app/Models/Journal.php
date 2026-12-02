<?php

namespace App\Models;

class Journal extends OwnedModel
{
    protected $table = 'journals';

    protected $fillable = ['id', 'user_id', 'date', 'mood', 'wins', 'learned', 'improve', 'family', 'tomorrow'];

    protected function casts(): array
    {
        return [];
    }
}
