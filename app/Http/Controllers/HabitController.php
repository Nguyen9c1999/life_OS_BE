<?php

namespace App\Http\Controllers;

use App\Models\Habit;
use App\Services\RecordService;
use Illuminate\Http\Request;

class HabitController extends Controller
{
    public function checkin(Request $r, RecordService $s)
    {
        $habit = Habit::ownedBy($r->user())->findOrFail($r->route('id'));
        $date = $r->route('date');
        $r->merge(['date' => $date]);
        $d = $r->validate(['date' => 'required|date_format:Y-m-d|before_or_equal:'.now($r->user()->profile->timezone)->toDateString(), 'done' => 'required|boolean']);
        if ($d['done']) {
            $habit->checkins()->firstOrCreate(['date' => $date], ['user_id' => $r->user()->id]);
        } else {
            $habit->checkins()->where('date', $date)->delete();
        }

        return response()->json(['data' => ['habit_id' => $habit->id, 'date' => $date, 'done' => $d['done']]]);
    }
}
