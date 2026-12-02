<?php

namespace App\Models;

class Asset extends OwnedModel
{
    protected $table = 'assets';

    protected $fillable = ['id', 'user_id', 'date', 'name', 'type', 'value'];

    protected function casts(): array
    {
        return ['value' => 'integer'];
    }
}
