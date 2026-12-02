<?php

namespace App\Models;

class FinancialTransaction extends OwnedModel
{
    protected $table = 'transactions';

    protected $fillable = ['id', 'user_id', 'date', 'name', 'type', 'category', 'amount'];

    protected function casts(): array
    {
        return ['amount' => 'integer'];
    }
}
