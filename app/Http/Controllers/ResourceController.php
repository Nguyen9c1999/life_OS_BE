<?php

namespace App\Http\Controllers;

use App\Http\Requests\ResourceRequest;
use App\Http\Resources\RecordResource;
use App\Services\RecordService;
use App\Services\ResourceRegistry;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ResourceController extends Controller
{
    public function __construct(private ResourceRegistry $registry, private RecordService $records) {}

    public function index(Request $r)
    {
        $class = $this->registry->model($r->route('resource'));
        $query = $class::ownedBy($r->user());
        $filters = $r->validate(['q' => 'sometimes|string|max:200', 'per_page' => 'sometimes|integer|between:1,100', 'page' => 'sometimes|integer|min:1', 'date' => 'sometimes|date_format:Y-m-d', 'from' => 'sometimes|date_format:Y-m-d', 'to' => 'sometimes|date_format:Y-m-d', 'month' => 'sometimes|date_format:Y-m', 'area' => 'sometimes|string', 'status' => 'sometimes|string', 'type' => 'sometimes|string', 'category' => 'sometimes|string']);
        $fields = array_keys(ResourceRegistry::RULES[$r->route('resource')]);
        foreach (['date', 'area', 'status', 'type', 'category'] as $f) {
            if (isset($filters[$f]) && in_array($f, $fields)) {
                $query->where($f, $filters[$f]);
            }
        }
        if (in_array('date', $fields)) {
            if (isset($filters['from'])) {
                $query->where('date', '>=', $filters['from']);
            }if (isset($filters['to'])) {
                $query->where('date', '<=', $filters['to']);
            }if (isset($filters['month'])) {
                $query->where('date', 'like', $filters['month'].'%');
            }
        }
        if (isset($filters['q'])) {
            $f = in_array('title', $fields) ? 'title' : (in_array('name', $fields) ? 'name' : null);
            if ($f) {
                $query->where($f, 'like', '%'.addcslashes($filters['q'], '%_\\').'%');
            }
        }

        return RecordResource::collection($query->latest('created_at')->paginate($filters['per_page'] ?? 20));
    }

    public function show(Request $r, string $id)
    {
        return new RecordResource($this->records->enrich($this->records->owned($this->registry->model($r->route('resource')), $r->user(), $id)));
    }

    public function store(ResourceRequest $r)
    {
        return $this->write($r, null);
    }

    public function update(ResourceRequest $r, string $id)
    {
        return $this->write($r, $id);
    }

    private function write(ResourceRequest $r, ?string $id)
    {
        $resource = $r->route('resource');
        $class = $this->registry->model($resource);
        $old = $id ? $this->records->owned($class, $r->user(), $id) : null;
        $data = $r->validated();
        if (! $old && isset($data['id']) && $class::whereKey($data['id'])->exists()) {
            abort(409, 'ID đã tồn tại.');
        }
        if ($resource === 'journals') {
            $this->validateJournal(array_merge($old?->toArray() ?? [], $data));
        }$record = $this->records->save($class, $r->user(), $data, $old);
        if ($resource === 'workouts' && isset($data['exercises'])) {
            $this->records->workoutExercises($record, $r->user(), $data['exercises']);
        }
        if ($resource === 'goals') {
            $record->history()->create(['user_id' => $r->user()->id, 'at' => now(), 'text' => $old ? 'Cập nhật mục tiêu' : 'Tạo mục tiêu']);
        }

        return (new RecordResource($this->records->enrich($record)))->response()->setStatusCode($old ? 200 : 201);
    }

    public function validateJournal(array $data): void
    {
        foreach (['wins', 'learned', 'improve', 'family', 'tomorrow'] as $key) {
            if (trim((string) ($data[$key] ?? '')) !== '') {
                return;
            }
        }throw ValidationException::withMessages(['wins' => ['Hãy viết ít nhất một câu trả lời.']]);
    }

    public function destroy(Request $r, string $id)
    {
        $this->records->owned($this->registry->model($r->route('resource')), $r->user(), $id)->delete();

        return response()->noContent();
    }
}
