<?php

namespace App\Http\Controllers;

use App\Services\RecordService;
use App\Services\ResourceRegistry;
use Illuminate\Http\Request;

class DayRecordController extends Controller
{
    public function handle(Request $r, ResourceRegistry $registry, RecordService $service)
    {
        $resource = $r->route('resource');
        $class = $registry->model($resource);
        $r->merge(['date' => $r->route('date')]);
        $r->validate(['date' => 'required|date_format:Y-m-d']);
        $old = $class::ownedBy($r->user())->where('date', $r->route('date'))->first();
        if ($r->isMethod('GET')) {
            return response()->json(['data' => $old ?? abort(404)]);
        }
        if ($r->isMethod('DELETE')) {
            if ($old) {
                $old->delete();
            }

return response()->noContent();
        }
        $data = $r->validate($registry->rules($resource, $r->user()));
        if ($resource === 'journals') {
            app(ResourceController::class)->validateJournal($data);
        }$record = $service->save($class, $r->user(), $data, $old);

        return response()->json(['data' => $record], $old ? 200 : 201);
    }
}
