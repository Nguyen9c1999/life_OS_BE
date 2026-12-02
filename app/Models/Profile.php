<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Profile extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['workout_draft' => 'array', 'calorie_target' => 'integer', 'protein_target' => 'float', 'water_target' => 'float', 'sleep_target' => 'float', 'weight_target' => 'float', 'workout_target' => 'integer', 'study_target' => 'float', 'workspace_version' => 'integer'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
