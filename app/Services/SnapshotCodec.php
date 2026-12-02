<?php

namespace App\Services;

use Illuminate\Support\Arr;

class SnapshotCodec
{
    public const COLLECTIONS = ['goals' => 'goals', 'tasks' => 'tasks', 'habits' => 'habits', 'health' => 'health-entries', 'meals' => 'meals', 'exercises' => 'exercises', 'courses' => 'courses', 'workouts' => 'workouts', 'workoutSchedules' => 'workout-schedules', 'studySessions' => 'study-sessions', 'transactions' => 'transactions', 'budgets' => 'budgets', 'assets' => 'assets', 'savings' => 'savings-goals', 'journals' => 'journals'];

    public const LABELS = ['area' => ['health' => 'Sức khỏe', 'career' => 'Sự nghiệp', 'family' => 'Gia đình', 'learning' => 'Học tập', 'finance' => 'Tài chính'], 'period' => ['year' => 'Năm', 'quarter' => 'Quý', 'month' => 'Tháng', 'week' => 'Tuần', 'day' => 'Ngày'], 'priority' => ['high' => 'Cao', 'medium' => 'Trung bình', 'low' => 'Thấp'], 'meal_type' => ['breakfast' => 'Bữa sáng', 'lunch' => 'Bữa trưa', 'dinner' => 'Bữa tối', 'snack' => 'Bữa phụ'], 'mood' => ['great' => 'Tuyệt vời', 'good' => 'Vui vẻ', 'neutral' => 'Bình thường', 'tired' => 'Mệt mỏi']];

    public const FIELDS = ['health-entries' => ['calories' => 'extra_calories', 'protein' => 'extra_protein'], 'courses' => ['resource' => 'resource_url'], 'study-sessions' => ['courseId' => 'course_id'], 'workout-schedules' => ['exerciseIds' => 'exercise_ids'], 'savings-goals' => ['target' => 'target_amount']];

    public static function decode(string $resource, array $row): array
    {
        foreach (self::FIELDS[$resource] ?? [] as $from => $to) {
            $row[$to] = $row[$from] ?? null;
            unset($row[$from]);
        }
        foreach (['area', 'period', 'priority', 'mood'] as $f) {
            if (isset($row[$f])) {
                $row[$f] = array_search($row[$f], self::LABELS[$f], true) ?: $row[$f];
            }
        }
        if ($resource === 'meals') {
            $row['type'] = array_search($row['type'] ?? '', self::LABELS['meal_type'], true) ?: ($row['type'] ?? '');
        }

        return $row;
    }

    public static function encode(string $resource, $record): array
    {
        $keys = array_filter(array_keys(ResourceRegistry::RULES[$resource]), fn ($k) => ! str_contains($k, '.'));
        $row = Arr::only($record->toArray(), ['id', ...$keys]);
        foreach (self::FIELDS[$resource] ?? [] as $to => $from) {
            $row[$to] = $row[$from] ?? '';
            unset($row[$from]);
        }
        foreach (['area', 'period', 'priority', 'mood'] as $f) {
            if (isset($row[$f])) {
                $row[$f] = self::LABELS[$f][$row[$f]] ?? $row[$f];
            }
        }
        if ($resource === 'meals') {
            $row['type'] = self::LABELS['meal_type'][$row['type']] ?? $row['type'];
        }
        foreach (['time', 'description', 'notes', 'resource', 'courseId', 'wins', 'learned', 'improve', 'family', 'tomorrow'] as $f) {
            if (array_key_exists($f, $row) && $row[$f] === null) {
                $row[$f] = '';
            }
        }

        return $row;
    }
}
