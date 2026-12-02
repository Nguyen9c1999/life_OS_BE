<?php

namespace App\Services;

use App\Models\FinancialTransaction;
use App\Models\User;
use Carbon\CarbonImmutable;

class StatisticsService
{
    public function dashboard(User $u, string $date): array
    {
        $s = app(WorkspaceService::class)->snapshot($u);
        $d = CarbonImmutable::parse($date, $u->profile->timezone);
        $from = $d->startOfWeek()->toDateString();
        $to = $d->endOfWeek()->toDateString();
        $week = fn ($row) => $row['date'] >= $from && $row['date'] <= $to;
        $tasks = array_values(array_filter($s['tasks'], fn ($t) => $t['date'] === $date));
        $done = count(array_filter($tasks, fn ($t) => $t['status'] === 'done'));
        $h = collect($s['health'])->firstWhere('date', $date) ?? [];
        $meals = array_filter($s['meals'], fn ($m) => $m['date'] === $date);
        $areas = [];
        foreach (SnapshotCodec::LABELS['area'] as $code => $label) {
            $g = array_filter($s['goals'], fn ($g) => $g['area'] === $label);
            $areas[] = ['code' => $code, 'progress' => count($g) ? round(array_sum(array_column($g, 'progress')) / count($g)) : 0];
        }
        $streak = 0;
        foreach ($s['habits'] as $habit) {
            $checks = array_flip($habit['checks']);
            $cursor = isset($checks[$date]) ? $d : $d->subDay();
            $n = 0;
            while (isset($checks[$cursor->toDateString()])) {
                $n++;
                $cursor = $cursor->subDay();
            }$streak = max($streak, $n);
        }
        $weights = array_values(array_filter($s['health'], fn ($h) => $h['weight'] > 0));
        usort($weights, fn ($a, $b) => strcmp($a['date'], $b['date']));

        return ['date' => $date, 'timezone' => $u->profile->timezone, 'week' => ['from' => $from, 'to' => $to], 'tasks' => ['completed' => $done, 'total' => count($tasks), 'percent' => count($tasks) ? round($done / count($tasks) * 100) : 0], 'workouts' => ['completed' => count(array_filter($s['workouts'], $week)), 'target' => $s['settings']['workoutTarget']], 'study' => ['minutes' => array_sum(array_column(array_filter($s['studySessions'], $week), 'minutes')), 'target_minutes' => $s['settings']['studyTarget'] * 60], 'habits' => ['current_best_streak' => $streak], 'important_tasks' => array_slice(array_values(array_filter($tasks, fn ($t) => $t['important'])), 0, 3), 'areas' => $areas, 'weight' => ['latest' => count($weights) ? end($weights)['weight'] : null, 'target' => $s['settings']['weightTarget'], 'series' => array_map(fn ($h) => ['date' => $h['date'], 'value' => $h['weight']], array_slice($weights, -14))], 'nutrition' => ['calories' => ($h['calories'] ?? 0) + array_sum(array_column($meals, 'calories')), 'protein' => ($h['protein'] ?? 0) + array_sum(array_column($meals, 'protein')), 'water' => $h['water'] ?? 0, 'sleep' => $h['sleep'] ?? 0, 'steps' => $h['steps'] ?? 0]];
    }

    public function finance(User $u, string $month): array
    {
        $rows = FinancialTransaction::ownedBy($u)->where('date', 'like', $month.'%')->get();
        $income = $rows->where('type', 'income')->sum('amount');
        $expense = $rows->where('type', 'expense')->sum('amount');

        return ['month' => $month, 'income' => $income, 'expense' => $expense, 'net_cash_flow' => $income - $expense, 'retention_rate' => $income ? round(($income - $expense) / $income * 100) : 0, 'by_category' => $rows->where('type', 'expense')->groupBy('category')->map(fn ($r, $category) => ['category' => $category, 'amount' => $r->sum('amount')])->values()->all()];
    }
}
