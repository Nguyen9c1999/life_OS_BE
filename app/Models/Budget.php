<?php

namespace App\Models;

class Budget extends OwnedModel
{
    protected $table = 'budgets';

    protected $fillable = ['id', 'user_id', 'category', 'amount'];

    protected function casts(): array
    {
        return ['amount' => 'integer'];
    }
}
