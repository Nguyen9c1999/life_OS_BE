<?php

namespace App\Models;

class SavingsGoal extends OwnedModel
{
    protected $table = 'savings_goals';

    protected $fillable = ['id', 'user_id', 'title', 'target_amount', 'deadline'];

    protected function casts(): array
    {
        return ['target_amount' => 'integer'];
    }

    public function contributions()
    {
        return $this->hasMany(SavingsContribution::class);
    }
}
