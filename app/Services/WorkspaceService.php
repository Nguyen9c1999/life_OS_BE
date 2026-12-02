<?php

namespace App\Services;

use App\Http\Controllers\ResourceController;
use App\Models\CoachMessage;
use App\Models\GoalMilestone;
use App\Models\GoalUpdate;
use App\Models\HabitCheckin;
use App\Models\Lesson;
use App\Models\SavingsContribution;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class WorkspaceService
{
    public function __construct(private ResourceRegistry $registry, private RecordService $records, private ProfileService $profiles) {}

    public function snapshot(User $user): array
    {
        $out = ['version' => 1, 'settings' => $this->profiles->settings($user), 'workoutDraft' => $user->profile->workout_draft];
        foreach (SnapshotCodec::COLLECTIONS as $key => $resource) {
            $class = $this->registry->model($resource);
            $query = $class::ownedBy($user)->orderBy('created_at')->orderBy('id');
            $relations = match ($resource) {
                'goals' => ['milestones', 'history'],'habits' => ['checkins'],'courses' => ['lessons'],'workouts' => ['exercises'],'savings-goals' => ['contributions'],default => []
            };
            $out[$key] = $query->with($relations)->get()->map(function ($record) use ($resource) {
                $row = SnapshotCodec::encode($resource, $record);
                if ($resource === 'goals') {
                    $row['milestones'] = $record->milestones->map(fn ($m) => Arr::only($m->toArray(), ['id', 'title', 'done']))->all();
                    $row['history'] = $record->history->map(fn ($h) => ['at' => $h->at->toIso8601String(), 'text' => $h->text])->all();
                }
                if ($resource === 'habits') {
                    $row['checks'] = $record->checkins->pluck('date')->all();
                }
                if ($resource === 'courses') {
                    $row['lessons'] = $record->lessons->map(fn ($l) => Arr::only($l->toArray(), ['id', 'title', 'done']))->all();
                }
                if ($resource === 'workouts') {
                    $row['exercises'] = $record->exercises->map(fn ($e) => ['id' => $e->exercise_id ?? $e->id, ...Arr::only($e->toArray(), ['name', 'muscle', 'sets', 'reps', 'weight', 'rest'])])->all();
                }
                if ($resource === 'savings-goals') {
                    $row['contributions'] = $record->contributions->map(fn ($c) => Arr::only($c->toArray(), ['id', 'date', 'amount']))->all();
                }

                return $row;
            })->all();
        }
        $out['messages'] = CoachMessage::ownedBy($user)->orderBy('position')->get()->map(fn ($m) => Arr::only($m->toArray(), ['id', 'role', 'text']))->all();

        return $out;
    }

    private function children(string $class, User $u, string $foreign, string $parent, array $rows): void
    {
        $ids = [];
        foreach ($rows as $i => $row) {
            $record = $this->records->save($class, $u, [...$row, $foreign => $parent, 'position' => $i]);
            $ids[] = $record->id;
        }
        $class::ownedBy($u)->where($foreign, $parent)->whereNotIn('id', $ids)->delete();
    }

    public function replace(User $u, array $state): void
    {
        foreach ($state['workoutDraft']['exercises'] ?? [] as $e) {
            if ($e['completed'] > $e['sets']) {
                throw ValidationException::withMessages(['state.workoutDraft' => ['Hiệp hoàn thành vượt tổng hiệp.']]);
            }
        }
        $courseIds = array_column($state['courses'], 'id');
        foreach (SnapshotCodec::COLLECTIONS as $key => $resource) {
            $ids = [];
            $class = $this->registry->model($resource);
            foreach ($state[$key] as $index => $raw) {
                $decoded = SnapshotCodec::decode($resource, $raw);
                if ($resource === 'study-sessions' && ! in_array($decoded['course_id'], $courseIds, true)) {
                    $decoded['course_id'] = null;
                }
                $v = Validator::make($decoded, $this->registry->rules($resource, $u, false, true));
                if ($v->fails()) {
                    throw ValidationException::withMessages(['state.'.$key.'.'.$index => $v->errors()->all()]);
                }
                $data = $v->validated();
                if ($resource === 'journals') {
                    app(ResourceController::class)->validateJournal($data);
                }$record = $this->records->save($class, $u, $data);
                $ids[] = $record->id;
                if ($resource === 'goals') {
                    $this->children(GoalMilestone::class, $u, 'goal_id', $record->id, $raw['milestones']);
                    $record->history()->delete();
                    foreach ($raw['history'] as $h) {
                        $this->records->save(GoalUpdate::class, $u, ['goal_id' => $record->id, 'at' => $h['at'], 'text' => $h['text']]);
                    }
                }
                if ($resource === 'habits') {
                    $record->checkins()->delete();
                    foreach (array_unique($raw['checks']) as $date) {
                        $this->records->save(HabitCheckin::class, $u, ['habit_id' => $record->id, 'date' => $date]);
                    }
                }
                if ($resource === 'courses') {
                    $this->children(Lesson::class, $u, 'course_id', $record->id, $raw['lessons']);
                }
                if ($resource === 'workouts') {
                    $this->records->workoutExercises($record, $u, $data['exercises']);
                }
                if ($resource === 'savings-goals') {
                    $this->children(SavingsContribution::class, $u, 'savings_goal_id', $record->id, $raw['contributions']);
                }
            }
            $this->records->prune($class, $u, $ids);
        }
        $ids = [];
        foreach ($state['messages'] as $i => $m) {
            $record = $this->records->save(CoachMessage::class, $u, [...$m, 'position' => $i]);
            $ids[] = $record->id;
        }$this->records->prune(CoachMessage::class, $u, $ids);
        $settings = $state['settings'];
        $u->update(['name' => trim($settings['name'])]);
        $profile = $this->profiles->ensure($u);
        foreach (['calorie', 'protein', 'water', 'sleep', 'weight', 'workout', 'study'] as $key) {
            $profile->{$key.'_target'} = $settings[$key.'Target'];
        }
        $profile->workout_draft = $state['workoutDraft'];
        $profile->save();
        $u->unsetRelation('profile');
    }
}
