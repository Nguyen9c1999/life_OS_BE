<?php

namespace App\Models;

class SavingsContribution extends OwnedModel
{
    protected $table = 'savings_contributions';

    protected $fillable = ['id', 'user_id', 'savings_goal_id', 'date', 'amount'];

    protected function casts(): array
    {
        return ['amount' => 'integer'];
    }
}
