<?php
namespace Tests\Feature;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\{User,Task,Goal,GoalMilestone};
use App\Services\ProfileService;
class LifeOsApiTest extends TestCase {
 use RefreshDatabase;
 protected function beforeRefreshingDatabase(){$name=config('database.connections.mysql.database');if(!is_string($name)||!str_ends_with($name,'_testing'))throw new \RuntimeException('Unsafe test database');}

 public function test_password_reset_changes_password_and_requires_login_again():void{
  $u=$this->account();$token=\Illuminate\Support\Facades\Password::createToken($u);
  $this->postJson('/api/v1/auth/reset-password',['email'=>$u->email,'token'=>$token,'password'=>'NewLifeos123','password_confirmation'=>'NewLifeos123'])->assertOk();
  $this->postJson('/api/v1/auth/login',['email'=>$u->email,'password'=>'NewLifeos123'])->assertOk();
  $this->postJson('/api/v1/auth/reset-password',['email'=>$u->email,'token'=>$token,'password'=>'NewLifeos456','password_confirmation'=>'NewLifeos456'])->assertUnprocessable();
 }
 public function test_empty_journals_are_rejected():void{$this->actingAs($this->account());$this->putJson('/api/v1/journals/2026-12-02',['mood'=>'neutral','wins'=>'','learned'=>'','improve'=>'','family'=>'','tomorrow'=>''])->assertUnprocessable();$this->assertDatabaseCount('journals',0);}
 public function test_stale_tabs_cannot_sync_under_a_different_account():void{$a=$this->account();$b=$this->account();$this->actingAs($b);$this->getJson('/api/v1/workspace',['X-Workspace-Owner'=>$a->id])->assertConflict();$this->putJson('/api/v1/workspace',['state'=>$this->fixture()],['If-Match'=>'1','X-Workspace-Owner'=>$a->id])->assertConflict();$this->assertDatabaseCount('tasks',0);}
 private function account():User{$u=User::factory()->create();app(ProfileService::class)->ensure($u);return $u;}
 private function fixture():array{return json_decode(file_get_contents(base_path('tests/Fixtures/workspace.json')),true,512,JSON_THROW_ON_ERROR);}
 public function test_private_api_requires_authentication():void{$this->getJson('/api/v1/workspace')->assertUnauthorized();$this->getJson('/api/v1/tasks')->assertUnauthorized();}
 public function test_registration_login_and_logout():void{
  $data=['name'=>'Minh','email'=>'minh@example.test','password'=>'LifeosTest123','password_confirmation'=>'LifeosTest123'];
  $this->postJson('/api/v1/auth/register',$data)->assertCreated()->assertJsonPath('data.user.name','Minh')->assertJsonMissingPath('data.user.password');
  $this->getJson('/api/v1/auth/me')->assertOk();
  $this->postJson('/api/v1/auth/logout')->assertNoContent();
  $this->postJson('/api/v1/auth/login',['email'=>$data['email'],'password'=>$data['password']])->assertOk();
 }
 public function test_invalid_login_and_weak_password_are_rejected():void{
  $this->postJson('/api/v1/auth/login',['email'=>'none@example.test','password'=>'wrong'])->assertUnprocessable();
  $this->postJson('/api/v1/auth/register',['name'=>'Test','email'=>'test@example.test','password'=>'short','password_confirmation'=>'short'])->assertUnprocessable();
 }
 public function test_workspace_roundtrip_preserves_all_modules():void{
  $u=$this->account();$this->actingAs($u);$fixture=$this->fixture();
  $this->putJson('/api/v1/workspace',['state'=>$fixture],['If-Match'=>'"1"'])->assertOk()->assertHeader('X-Workspace-Version','2');
  $body=$this->getJson('/api/v1/workspace')->assertOk()->assertJsonPath('meta.version',2)->json('data');
  $this->assertEquals($fixture,$body);
  $this->assertDatabaseHas('transactions',['user_id'=>$u->id,'amount'=>25000000]);
  $this->assertDatabaseHas('workout_exercises',['user_id'=>$u->id,'weight'=>100]);
 }
 public function test_workspace_requires_version_and_rejects_stale_data():void{
  $this->actingAs($this->account());$f=$this->fixture();
  $this->putJson('/api/v1/workspace',['state'=>$f])->assertStatus(428);
  $this->putJson('/api/v1/workspace',['state'=>$f],['If-Match'=>'1'])->assertOk();
  $f['tasks'][0]['title']='Stale edit';$this->putJson('/api/v1/workspace',['state'=>$f],['If-Match'=>'1'])->assertConflict();
  $this->assertDatabaseMissing('tasks',['title'=>'Stale edit']);
 }
 public function test_invalid_snapshot_rolls_back_every_table():void{
  $this->actingAs($this->account());$f=$this->fixture();$f['transactions'][0]['amount']=-100;
  $this->putJson('/api/v1/workspace',['state'=>$f],['If-Match'=>'1'])->assertUnprocessable();
  $this->assertDatabaseCount('tasks',0);$this->assertDatabaseCount('goals',0);$this->assertDatabaseCount('courses',0);
 }
 public function test_accounts_cannot_read_or_mutate_each_others_records():void{
  $owner=$this->account();$other=$this->account();$task=Task::create(['user_id'=>$owner->id,'title'=>'Private task','area'=>'career','date'=>'2026-12-02','time'=>'','status'=>'todo','important'=>false]);
  $this->actingAs($other);$this->getJson('/api/v1/tasks/'.$task->id)->assertNotFound();$this->patchJson('/api/v1/tasks/'.$task->id,['title'=>'Hacked'])->assertNotFound();$this->deleteJson('/api/v1/tasks/'.$task->id)->assertNotFound();$this->getJson('/api/v1/tasks')->assertJsonCount(0,'data');
 }
 public function test_snapshot_cannot_take_over_another_users_uuid():void{
  $owner=$this->account();$other=$this->account();$f=$this->fixture();$task=Task::create(['id'=>$f['tasks'][0]['id'],'user_id'=>$owner->id,'title'=>'Private','area'=>'career','date'=>'2026-12-02','time'=>'','status'=>'todo','important'=>false]);
  $this->actingAs($other);$this->putJson('/api/v1/workspace',['state'=>$f],['If-Match'=>'1'])->assertUnprocessable();$this->assertDatabaseHas('tasks',['id'=>$task->id,'user_id'=>$owner->id,'title'=>'Private']);$this->assertDatabaseCount('goals',0);
 }
 public function test_generic_crud_uses_validation_and_ownership():void{
  $this->actingAs($this->account());
  $id=$this->postJson('/api/v1/tasks',['title'=>'A task','area'=>'career','date'=>'2026-12-02','time'=>'09:00','status'=>'todo','important'=>true])->assertCreated()->json('data.id');
  $this->patchJson('/api/v1/tasks/'.$id,['status'=>'done'])->assertOk()->assertJsonPath('data.status','done');
  $this->postJson('/api/v1/transactions',['name'=>'Invalid','date'=>'2026-12-02','type'=>'expense','category'=>'Food','amount'=>-1])->assertUnprocessable();
  $this->deleteJson('/api/v1/tasks/'.$id)->assertNoContent();
 }
 public function test_habit_checkin_is_idempotent_and_future_is_rejected():void{
  $u=$this->account();$this->actingAs($u);$id=$this->postJson('/api/v1/habits',['title'=>'Read','color'=>'#73967b'])->assertCreated()->json('data.id');$date=now()->toDateString();
  $this->putJson('/api/v1/habits/'.$id.'/checkins/'.$date,['done'=>true])->assertOk();$this->putJson('/api/v1/habits/'.$id.'/checkins/'.$date,['done'=>true])->assertOk();$this->assertDatabaseCount('habit_checkins',1);
  $this->putJson('/api/v1/habits/'.$id.'/checkins/'.now()->addDay()->toDateString(),['done'=>true])->assertUnprocessable();
 }
 public function test_nested_resources_check_parent_ownership():void{
  $u=$this->account();$other=$this->account();$g=Goal::create(['user_id'=>$u->id,'title'=>'Goal','area'=>'health','period'=>'year','priority'=>'high','deadline'=>'2027-01-01','progress'=>0]);$m=GoalMilestone::create(['user_id'=>$u->id,'goal_id'=>$g->id,'title'=>'Milestone','done'=>false]);$this->actingAs($other);
  $this->patchJson('/api/v1/goals/'.$g->id.'/milestones/'.$m->id,['done'=>true])->assertNotFound();
 }
 public function test_dashboard_and_finance_compute_real_data():void{
  $this->actingAs($this->account());$this->putJson('/api/v1/workspace',['state'=>$this->fixture()],['If-Match'=>'1'])->assertOk();
  $this->getJson('/api/v1/dashboard?date=2026-12-02')->assertOk()->assertJsonPath('data.nutrition.calories',800)->assertJsonPath('data.nutrition.protein',40);
  $this->getJson('/api/v1/finance/summary?month=2026-12')->assertOk()->assertJsonPath('data.income',25000000)->assertJsonPath('data.expense',0);
 }
 public function test_workout_draft_is_persisted_and_restored():void{
  $this->actingAs($this->account());$f=$this->fixture();$f['workoutDraft']=['name'=>'Draft','startedAt'=>1796200000000,'exercises'=>[[...$f['exercises'][0],'completed'=>1]]];
  $this->putJson('/api/v1/workspace',['state'=>$f],['If-Match'=>'1'])->assertOk();$this->getJson('/api/v1/workspace')->assertJsonPath('data.workoutDraft.exercises.0.completed',1);
 }
}
