<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Goal;
use App\Models\GoalMilestone;
use App\Models\GoalUpdate;
use App\Models\Lesson;
use App\Models\SavingsContribution;
use App\Models\SavingsGoal;
use App\Services\RecordService;
use Illuminate\Http\Request;

class ChildController extends Controller
{
    private function context(Request $r): array
    {
        [$parent,$child,$foreign,$relation] = match ($r->route('child')) {
            'milestones' => [Goal::class, GoalMilestone::class, 'goal_id', 'milestones'],'lessons' => [Course::class, Lesson::class, 'course_id', 'lessons'],'contributions' => [SavingsGoal::class, SavingsContribution::class, 'savings_goal_id', 'contributions'],'history' => [Goal::class, GoalUpdate::class, 'goal_id', 'history']
        };

        return [$parent::ownedBy($r->user())->findOrFail($r->route('parent')), $child, $foreign, $relation];
    }

    public function index(Request $r)
    {
        [$p,$c,$f,$relation] = $this->context($r);

        return response()->json(['data' => $p->{$relation}]);
    }

    public function store(Request $r, RecordService $s)
    {
        return $this->write($r, $s, false);
    }

    public function update(Request $r, RecordService $s)
    {
        return $this->write($r, $s, true);
    }

    private function write(Request $r, RecordService $s, bool $update)
    {
        [$p,$c,$f] = $this->context($r);
        $record = $update ? $c::ownedBy($r->user())->where($f, $p->id)->findOrFail($r->route('id')) : null;
        $rules = $r->route('child') === 'contributions' ? ['date' => 'required|date_format:Y-m-d', 'amount' => 'required|integer|between:1,1000000000000'] : ['title' => 'required|string|max:200', 'done' => 'sometimes|boolean', 'position' => 'sometimes|integer|min:0'];
        if ($update) {
            foreach ($rules as &$rule) {
                $rule = str_replace('required', 'sometimes', $rule);
            }
        }unset($rule);
        $data = $r->validate($rules);
        $saved = $s->save($c, $r->user(), [...$data, $f => $p->id], $record);
        if ($r->route('child') === 'milestones') {
            $this->progress($p, $r->user()->id, $update);
        }

        return response()->json(['data' => $saved], $update ? 200 : 201);
    }

    public function destroy(Request $r)
    {
        [$p,$c,$f] = $this->context($r);
        $c::ownedBy($r->user())->where($f, $p->id)->findOrFail($r->route('id'))->delete();
        if ($r->route('child') === 'milestones') {
            $this->progress($p, $r->user()->id, true);
        }

return response()->noContent();
    }

    private function progress(Goal $p, string $user, bool $recalculate): void
    {
        if ($recalculate) {
            $total = $p->milestones()->count();
            $p->progress = $total ? round($p->milestones()->where('done', true)->count() / $total * 100) : 0;
            $p->save();
        }$p->history()->create(['user_id' => $user, 'at' => now(), 'text' => 'Cập nhật cột mốc · '.$p->progress.'%']);
    }
}
