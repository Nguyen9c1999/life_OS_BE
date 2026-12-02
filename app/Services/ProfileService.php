<?php

namespace App\Services;

use App\Models\Profile;
use App\Models\User;

class ProfileService
{
    public const DEFAULTS = ['timezone' => 'Asia/Ho_Chi_Minh', 'calorie_target' => 2800, 'protein_target' => 120, 'water_target' => 2.5, 'sleep_target' => 8, 'weight_target' => 70, 'workout_target' => 5, 'study_target' => 10, 'workspace_version' => 1];

    public function ensure(User $user): Profile
    {
        return Profile::firstOrCreate(['user_id' => $user->id], self::DEFAULTS);
    }

    public function settings(User $user): array
    {
        $p = $this->ensure($user);

        return ['name' => $user->name, 'calorieTarget' => $p->calorie_target, 'proteinTarget' => $p->protein_target, 'waterTarget' => $p->water_target, 'sleepTarget' => $p->sleep_target, 'weightTarget' => $p->weight_target, 'workoutTarget' => $p->workout_target, 'studyTarget' => $p->study_target];
    }
}
