<?php

namespace App\Http\Controllers;

use App\Services\ProfileService;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function show(Request $r, ProfileService $p)
    {
        return response()->json(['data' => ['name' => $r->user()->name, ...$p->ensure($r->user())->makeHidden(['id', 'user_id', 'workout_draft'])->toArray()]]);
    }

    public function update(Request $r, ProfileService $p)
    {
        $d = $r->validate(['name' => 'sometimes|required|string|max:40', 'timezone' => 'sometimes|timezone', 'calorie_target' => 'sometimes|integer|between:1,20000', 'protein_target' => 'sometimes|numeric|between:1,2000', 'water_target' => 'sometimes|numeric|between:0.1,20', 'sleep_target' => 'sometimes|numeric|between:0.5,24', 'weight_target' => 'sometimes|numeric|between:1,500', 'workout_target' => 'sometimes|integer|between:1,21', 'study_target' => 'sometimes|numeric|between:0.5,168']);
        if (isset($d['name'])) {
            $r->user()->update(['name' => trim($d['name'])]);
            unset($d['name']);
        }$p->ensure($r->user())->update($d);

        return $this->show($r, $p);
    }
}
