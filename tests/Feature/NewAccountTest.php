<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NewAccountTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase()
    {
        $name = config('database.connections.mysql.database');
        if (! is_string($name) || ! str_ends_with($name, '_testing')) {
            throw new \RuntimeException('Unsafe test database');
        }
    }

    public function test_registered_account_has_no_mock_records_in_any_module(): void
    {
        $this->postJson('/api/v1/auth/register', ['name' => 'Người mới', 'email' => 'new-account@example.test', 'password' => 'NewAccount123', 'password_confirmation' => 'NewAccount123'])->assertCreated();
        $response = $this->getJson('/api/v1/workspace')->assertOk();
        foreach (['goals', 'tasks', 'habits', 'health', 'meals', 'exercises', 'workouts', 'workoutSchedules', 'courses', 'studySessions', 'transactions', 'budgets', 'assets', 'savings', 'journals', 'messages'] as $key) {
            $response->assertJsonCount(0, 'data.'.$key);
        }
        $response->assertJsonPath('data.workoutDraft', null)->assertJsonPath('data.settings.name', 'Người mới');
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('profiles', 1);
    }

    public function test_database_seeder_does_not_create_a_demo_account(): void
    {
        $this->seed();
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('goals', 0);
        $this->assertDatabaseCount('tasks', 0);
    }
}
