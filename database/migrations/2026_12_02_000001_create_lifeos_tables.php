<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function base(Blueprint $t): void
    {
        $t->uuid('id')->primary();
        $t->foreignUuid('user_id')->constrained()->cascadeOnDelete();
        $t->unsignedInteger('version')->default(1);
        $t->timestamps();
    }

    public function up(): void
    {
        Schema::create('profiles', function (Blueprint $t) {
            $t->id();
            $t->foreignUuid('user_id')->unique()->constrained()->cascadeOnDelete();
            $t->string('timezone')->default('Asia/Ho_Chi_Minh');
            $t->unsignedInteger('calorie_target')->default(2800);
            $t->decimal('protein_target', 7, 2)->default(120);
            $t->decimal('water_target', 5, 2)->default(2.5);
            $t->decimal('sleep_target', 5, 2)->default(8);
            $t->decimal('weight_target', 6, 2)->default(70);
            $t->unsignedTinyInteger('workout_target')->default(5);
            $t->decimal('study_target', 6, 2)->default(10);
            $t->unsignedBigInteger('workspace_version')->default(1);
            $t->json('workout_draft')->nullable();
            $t->timestamps();
        });
        Schema::create('goals', function (Blueprint $t) {
            $this->base($t);
            $t->string('title', 200);
            $t->string('area', 32);
            $t->string('period', 16);
            $t->date('deadline');
            $t->string('priority', 16);
            $t->unsignedTinyInteger('progress')->default(0);
            $t->index(['user_id', 'area']);
        });
        Schema::create('goal_milestones', function (Blueprint $t) {
            $this->base($t);
            $t->foreignUuid('goal_id')->constrained()->cascadeOnDelete();
            $t->string('title', 200);
            $t->boolean('done')->default(false);
            $t->unsignedInteger('position')->default(0);
        });
        Schema::create('goal_updates', function (Blueprint $t) {
            $this->base($t);
            $t->foreignUuid('goal_id')->constrained()->cascadeOnDelete();
            $t->timestamp('at');
            $t->text('text');
        });
        Schema::create('tasks', function (Blueprint $t) {
            $this->base($t);
            $t->string('title', 200);
            $t->string('area', 32);
            $t->date('date');
            $t->string('time', 5)->default('');
            $t->string('status', 16)->default('todo');
            $t->boolean('important')->default(false);
            $t->index(['user_id', 'date', 'status']);
        });
        Schema::create('habits', function (Blueprint $t) {
            $this->base($t);
            $t->string('title', 200);
            $t->string('color', 7)->default('#73967b');
        });
        Schema::create('habit_checkins', function (Blueprint $t) {
            $this->base($t);
            $t->foreignUuid('habit_id')->constrained()->cascadeOnDelete();
            $t->date('date');
            $t->unique(['habit_id', 'date']);
            $t->index(['user_id', 'date']);
        });
        Schema::create('health_entries', function (Blueprint $t) {
            $this->base($t);
            $t->date('date');
            $t->decimal('weight', 6, 2)->default(0);
            $t->unsignedInteger('extra_calories')->default(0);
            $t->decimal('extra_protein', 7, 2)->default(0);
            $t->decimal('water', 5, 2)->default(0);
            $t->decimal('sleep', 5, 2)->default(0);
            $t->unsignedInteger('steps')->default(0);
            $t->unique(['user_id', 'date']);
        });
        Schema::create('meals', function (Blueprint $t) {
            $this->base($t);
            $t->date('date');
            $t->string('name', 200);
            $t->string('type', 32);
            $t->unsignedInteger('calories');
            $t->decimal('protein', 7, 2);
            $t->index(['user_id', 'date']);
        });
        Schema::create('exercises', function (Blueprint $t) {
            $this->base($t);
            $t->string('name', 200);
            $t->string('muscle', 100);
            $t->unsignedTinyInteger('sets');
            $t->unsignedSmallInteger('reps');
            $t->decimal('weight', 7, 2);
            $t->unsignedSmallInteger('rest');
        });
        Schema::create('workouts', function (Blueprint $t) {
            $this->base($t);
            $t->date('date');
            $t->string('name', 200);
            $t->unsignedInteger('duration');
            $t->uuid('client_id')->nullable();
            $t->unique(['user_id', 'client_id']);
            $t->index(['user_id', 'date']);
        });
        Schema::create('workout_exercises', function (Blueprint $t) {
            $this->base($t);
            $t->foreignUuid('workout_id')->constrained()->cascadeOnDelete();
            $t->uuid('exercise_id')->nullable();
            $t->string('name', 200);
            $t->string('muscle', 100);
            $t->unsignedTinyInteger('sets');
            $t->unsignedSmallInteger('reps');
            $t->decimal('weight', 7, 2);
            $t->unsignedSmallInteger('rest');
            $t->unsignedInteger('position')->default(0);
        });
        Schema::create('workout_schedules', function (Blueprint $t) {
            $this->base($t);
            $t->string('title', 200);
            $t->unsignedTinyInteger('weekday');
            $t->string('time', 5);
            $t->json('exercise_ids');
        });
        Schema::create('courses', function (Blueprint $t) {
            $this->base($t);
            $t->string('title', 200);
            $t->string('category', 100);
            $t->text('description');
            $t->longText('notes')->nullable();
            $t->text('resource_url')->nullable();
        });
        Schema::create('lessons', function (Blueprint $t) {
            $this->base($t);
            $t->foreignUuid('course_id')->constrained()->cascadeOnDelete();
            $t->string('title', 200);
            $t->boolean('done')->default(false);
            $t->unsignedInteger('position')->default(0);
        });
        Schema::create('study_sessions', function (Blueprint $t) {
            $this->base($t);
            $t->date('date');
            $t->foreignUuid('course_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedSmallInteger('minutes');
            $t->index(['user_id', 'date']);
        });
        Schema::create('transactions', function (Blueprint $t) {
            $this->base($t);
            $t->date('date');
            $t->string('name', 200);
            $t->string('type', 16);
            $t->string('category', 100);
            $t->unsignedBigInteger('amount');
            $t->index(['user_id', 'date', 'type']);
        });
        Schema::create('budgets', function (Blueprint $t) {
            $this->base($t);
            $t->string('category', 100);
            $t->unsignedBigInteger('amount');
            $t->unique(['user_id', 'category']);
        });
        Schema::create('assets', function (Blueprint $t) {
            $this->base($t);
            $t->date('date');
            $t->string('name', 200);
            $t->string('type', 100);
            $t->unsignedBigInteger('value');
        });
        Schema::create('savings_goals', function (Blueprint $t) {
            $this->base($t);
            $t->string('title', 200);
            $t->unsignedBigInteger('target_amount');
            $t->date('deadline');
        });
        Schema::create('savings_contributions', function (Blueprint $t) {
            $this->base($t);
            $t->foreignUuid('savings_goal_id')->constrained()->cascadeOnDelete();
            $t->date('date');
            $t->unsignedBigInteger('amount');
        });
        Schema::create('journals', function (Blueprint $t) {
            $this->base($t);
            $t->date('date');
            $t->string('mood', 32);
            foreach (['wins', 'learned', 'improve', 'family', 'tomorrow'] as $field) {
                $t->longText($field);
            }$t->unique(['user_id', 'date']);
        });
        Schema::create('coach_messages', function (Blueprint $t) {
            $this->base($t);
            $t->string('role', 16);
            $t->longText('text');
            $t->unsignedInteger('position')->default(0);
        });
    }

    public function down(): void
    {
        foreach (['coach_messages', 'journals', 'savings_contributions', 'savings_goals', 'assets', 'budgets', 'transactions', 'study_sessions', 'lessons', 'courses', 'workout_schedules', 'workout_exercises', 'workouts', 'exercises', 'meals', 'health_entries', 'habit_checkins', 'habits', 'tasks', 'goal_updates', 'goal_milestones', 'goals', 'profiles'] as $name) {
            Schema::dropIfExists($name);
        }
    }
};
