<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use App\Http\Requests\WorkspaceRequest;
use App\Services\WorkspaceService;
class WorkspaceController extends Controller {
 public function show(Request $r,WorkspaceService $service){$version=$r->user()->profile->workspace_version;return response()->json(['data'=>$service->snapshot($r->user()),'meta'=>['version'=>$version,'user_id'=>$r->user()->id]])->header('ETag','"'.$version.'"');}
 public function update(WorkspaceRequest $r,WorkspaceService $service){$service->replace($r->user(),$r->input('state'));return response()->json(['message'=>'Đã lưu dữ liệu.']);}
}
