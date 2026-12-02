<?php

namespace App\Http\Requests;

use App\Services\ResourceRegistry;
use App\Services\SnapshotCodec;
use Illuminate\Foundation\Http\FormRequest;

class WorkspaceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $r = ['state' => 'required|array', 'state.version' => 'required|in:1', 'state.settings' => 'required|array', 'state.settings.name' => 'required|string|max:40', 'state.settings.calorieTarget' => 'required|integer|between:1,20000', 'state.settings.proteinTarget' => 'required|numeric|between:1,2000', 'state.settings.waterTarget' => 'required|numeric|between:0.1,20', 'state.settings.sleepTarget' => 'required|numeric|between:0.5,24', 'state.settings.weightTarget' => 'required|numeric|between:1,500', 'state.settings.workoutTarget' => 'required|integer|between:1,21', 'state.settings.studyTarget' => 'required|numeric|between:0.5,168'];
        foreach (SnapshotCodec::COLLECTIONS as $key => $resource) {
            $r['state.'.$key] = 'present|array|max:10000';
            $r['state.'.$key.'.*.id'] = 'required|uuid|distinct';
        }
        foreach (['goals.*.milestones', 'goals.*.history', 'courses.*.lessons', 'habits.*.checks', 'savings.*.contributions'] as $k) {
            $r['state.'.$k] = 'present|array|max:10000';
        }
        foreach (['goals.*.milestones', 'courses.*.lessons'] as $k) {
            $r['state.'.$k.'.*.id'] = 'required|uuid|distinct';
            $r['state.'.$k.'.*.title'] = 'required|string|max:200';
            $r['state.'.$k.'.*.done'] = 'required|boolean';
        }
        $r['state.goals.*.history.*.at'] = 'required|date';
        $r['state.goals.*.history.*.text'] = 'required|string|max:10000';
        $today = now($this->user()->profile->timezone)->toDateString();
        $r['state.habits.*.checks.*'] = 'required|date_format:Y-m-d|before_or_equal:'.$today;
        $r['state.savings.*.contributions.*.id'] = 'required|uuid|distinct';
        $r['state.savings.*.contributions.*.date'] = 'required|date_format:Y-m-d';
        $r['state.savings.*.contributions.*.amount'] = 'required|integer|between:1,1000000000000';
        $r['state.messages'] = 'present|array|max:10000';
        $r['state.messages.*.id'] = 'required|uuid|distinct';
        $r['state.messages.*.role'] = 'required|in:user,assistant';
        $r['state.messages.*.text'] = 'required|string|max:20000';
        $r['state.workoutDraft'] = 'present|nullable|array';
        foreach (['name' => 'required_with:state.workoutDraft|string|max:200', 'startedAt' => 'required_with:state.workoutDraft|integer|min:0', 'exercises' => 'required_with:state.workoutDraft|array|max:100'] as $k => $rule) {
            $r['state.workoutDraft.'.$k] = $rule;
        }
        foreach (ResourceRegistry::RULES['exercises'] as $k => $rule) {
            $r['state.workoutDraft.exercises.*.'.$k] = $rule;
        }
        $r['state.workoutDraft.exercises.*.id'] = 'required|uuid';
        $r['state.workoutDraft.exercises.*.completed'] = 'required|integer|between:0,30';

        return $r;
    }
}
