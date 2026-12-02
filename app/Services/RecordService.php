<?php

namespace App\Services;

use App\Models\OwnedModel;
use App\Models\User;
use App\Models\Workout;
use App\Models\WorkoutExercise;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

class RecordService
{
    public function owned(string $class, User $user, string $id): OwnedModel
    {
        return $class::ownedBy($user)->findOrFail($id);
    }

    public function save(string $class, User $user, array $data, ?OwnedModel $record = null): OwnedModel
    {
        $id = $record?->id ?? ($data['id'] ?? null);
        if ($id && ! $record) {
            $existing = $class::find($id);
            if ($existing && $existing->user_id !== $user->id) {
                throw ValidationException::withMessages(['id' => ['ID không hợp lệ.']]);
            }$record = $existing;
        }
        $record ??= new $class;
        $fields = Arr::only($data, $record->getFillable());
        unset($fields['user_id']);
        if ($record->exists) {
            unset($fields['id']);
        }
        foreach (['time', 'description', 'notes', 'resource_url', 'wins', 'learned', 'improve', 'family', 'tomorrow'] as $key) {
            if (array_key_exists($key, $fields) && $fields[$key] === null) {
                $fields[$key] = '';
            }
        }
        $record->fill($fields);
        $record->user_id = $user->id;
        $record->save();

        return $record;
    }

    public function prune(string $class, User $user, array $ids): void
    {
        $class::ownedBy($user)->whereNotIn('id', $ids)->delete();
    }

    public function enrich(OwnedModel $record): OwnedModel
    {
        return match ($record->getTable()) {
            'goals' => $record->load('milestones', 'history'),'habits' => $record->load('checkins'),'courses' => $record->load('lessons'),'workouts' => $record->load('exercises'),'savings_goals' => $record->load('contributions'),default => $record
        };
    }

    public function workoutExercises(Workout $w, User $user, array $items): void
    {
        $w->exercises()->delete();
        foreach ($items as $i => $e) {
            $libraryId = $e['exercise_id'] ?? $e['id'] ?? null;
            unset($e['id']);
            $this->save(WorkoutExercise::class, $user, [...$e, 'workout_id' => $w->id, 'exercise_id' => $libraryId, 'position' => $i]);
        }
    }
}
