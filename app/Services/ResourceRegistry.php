<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\Budget;
use App\Models\Course;
use App\Models\Exercise;
use App\Models\FinancialTransaction;
use App\Models\Goal;
use App\Models\Habit;
use App\Models\HealthEntry;
use App\Models\Journal;
use App\Models\Meal;
use App\Models\SavingsGoal;
use App\Models\StudySession;
use App\Models\Task;
use App\Models\User;
use App\Models\Workout;
use App\Models\WorkoutSchedule;
use Illuminate\Validation\Rule;

class ResourceRegistry
{
    public const MAP = ['goals' => Goal::class, 'tasks' => Task::class, 'habits' => Habit::class, 'health-entries' => HealthEntry::class, 'meals' => Meal::class, 'exercises' => Exercise::class, 'workouts' => Workout::class, 'workout-schedules' => WorkoutSchedule::class, 'courses' => Course::class, 'study-sessions' => StudySession::class, 'transactions' => FinancialTransaction::class, 'budgets' => Budget::class, 'assets' => Asset::class, 'savings-goals' => SavingsGoal::class, 'journals' => Journal::class];

    public const RULES = ['goals' => ['title' => 'required|string|max:200', 'area' => 'required|in:health,career,family,learning,finance', 'period' => 'required|in:year,quarter,month,week,day', 'deadline' => 'required|date_format:Y-m-d', 'priority' => 'required|in:high,medium,low', 'progress' => 'required|integer|between:0,100'], 'tasks' => ['title' => 'required|string|max:200', 'area' => 'required|in:health,career,family,learning,finance', 'date' => 'required|date_format:Y-m-d', 'time' => 'nullable|date_format:H:i', 'status' => 'required|in:todo,doing,done', 'important' => 'required|boolean'], 'habits' => ['title' => 'required|string|max:200', 'color' => ['required', 'regex:/^#[a-fA-F0-9]{6}$/']], 'health-entries' => ['date' => 'required|date_format:Y-m-d', 'weight' => 'required|numeric|between:0,500', 'extra_calories' => 'required|integer|between:0,20000', 'extra_protein' => 'required|numeric|between:0,2000', 'water' => 'required|numeric|between:0,20', 'sleep' => 'required|numeric|between:0,24', 'steps' => 'required|integer|between:0,200000'], 'meals' => ['date' => 'required|date_format:Y-m-d', 'name' => 'required|string|max:200', 'type' => 'required|in:breakfast,lunch,dinner,snack', 'calories' => 'required|integer|between:0,10000', 'protein' => 'required|numeric|between:0,1000'], 'exercises' => ['name' => 'required|string|max:200', 'muscle' => 'required|string|max:100', 'sets' => 'required|integer|between:1,30', 'reps' => 'required|integer|between:1,200', 'weight' => 'required|numeric|between:0,2000', 'rest' => 'required|integer|between:0,600'], 'workouts' => ['date' => 'required|date_format:Y-m-d', 'name' => 'required|string|max:200', 'duration' => 'required|integer|between:1,10080', 'exercises' => 'required|array|min:1|max:100'], 'workout-schedules' => ['title' => 'required|string|max:200', 'weekday' => 'required|integer|between:1,7', 'time' => 'required|date_format:H:i', 'exercise_ids' => 'required|array|min:1|max:100', 'exercise_ids.*' => 'required|uuid'], 'courses' => ['title' => 'required|string|max:200', 'category' => 'required|string|max:100', 'description' => 'nullable|string|max:10000', 'notes' => 'nullable|string|max:10000', 'resource_url' => 'nullable|url:http,https|max:2000'], 'study-sessions' => ['date' => 'required|date_format:Y-m-d', 'course_id' => 'nullable|uuid', 'minutes' => 'required|integer|between:1,1440'], 'transactions' => ['date' => 'required|date_format:Y-m-d', 'name' => 'required|string|max:200', 'type' => 'required|in:income,expense', 'category' => 'required|string|max:100', 'amount' => 'required|integer|between:1,1000000000000'], 'budgets' => ['category' => 'required|string|max:100', 'amount' => 'required|integer|between:1,1000000000000'], 'assets' => ['date' => 'required|date_format:Y-m-d', 'name' => 'required|string|max:200', 'type' => 'required|string|max:100', 'value' => 'required|integer|between:0,1000000000000'], 'savings-goals' => ['title' => 'required|string|max:200', 'target_amount' => 'required|integer|between:1,1000000000000', 'deadline' => 'required|date_format:Y-m-d'], 'journals' => ['date' => 'required|date_format:Y-m-d', 'mood' => 'required|in:great,good,neutral,tired', 'wins' => 'present|nullable|string|max:10000', 'learned' => 'present|nullable|string|max:10000', 'improve' => 'present|nullable|string|max:10000', 'family' => 'present|nullable|string|max:10000', 'tomorrow' => 'present|nullable|string|max:10000']];

    public function model(string $name): string
    {
        abort_unless(isset(self::MAP[$name]), 404);

        return self::MAP[$name];
    }

    public function rules(string $name, User $user, bool $patch = false, bool $snapshot = false): array
    {
        $this->model($name);
        $rules = self::RULES[$name];
        if ($name === 'workouts') {
            $rules['exercises.*.id'] = 'sometimes|uuid';
            $rules['exercises.*.exercise_id'] = 'sometimes|nullable|uuid';
        } if ($name === 'workouts') {
            foreach (self::RULES['exercises'] as $k => $v) {
                $rules['exercises.*.'.$k] = $v;
            }
        }
        if ($name === 'study-sessions' && ! $snapshot) {
            $rules['course_id'] = ['nullable', 'uuid', Rule::exists('courses', 'id')->where('user_id', $user->id)];
        }
        if ($name === 'workout-schedules' && ! $snapshot) {
            $rules['exercise_ids.*'] = ['required', 'uuid', Rule::exists('exercises', 'id')->where('user_id', $user->id)];
        }
        if ($patch) {
            foreach ($rules as $key => &$rule) {
                if (str_contains($key, '.')) {
                    continue;
                }$parts = is_array($rule) ? $rule : explode('|', $rule);
                $rule = array_values(array_filter($parts, fn ($v) => $v !== 'required' && $v !== 'present'));
                array_unshift($rule, 'sometimes');
            }
        }unset($rule);
        $rules['id'] = ['sometimes', 'uuid'];

        return $rules;
    }
}
