<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class WorkspaceVersion {
 public function handle(Request $request,Closure $next){
  $owner=$request->header('X-Workspace-Owner');if($owner!==null&&$owner!==$request->user()->id)return response()->json(['message'=>'Tài khoản trong trình duyệt đã thay đổi. Vui lòng đăng nhập lại.','code'=>'ACCOUNT_CHANGED'],409);
  if($request->isMethodSafe())return $next($request);
  $level=DB::transactionLevel();DB::beginTransaction();
  try {
   $profile=\App\Models\Profile::where('user_id',$request->user()->id)->lockForUpdate()->firstOrFail();
   $expected=$request->header('If-Match');
   if($expected!==null && trim($expected,'"')!==(string)$profile->workspace_version){DB::rollBack();return response()->json(['message'=>'Dữ liệu đã thay đổi ở một phiên khác. Tải lại trước khi lưu.','code'=>'VERSION_CONFLICT','current_version'=>$profile->workspace_version],409);}
   if($request->is('api/v1/workspace')&&$expected===null){DB::rollBack();return response()->json(['message'=>'Thiếu If-Match. Tải workspace trước khi ghi.','code'=>'VERSION_REQUIRED'],428);}
   $response=$next($request);
   if($response->getStatusCode()>=400){DB::rollBack();return $response;}
   $profile->increment('workspace_version');$response->headers->set('X-Workspace-Version',(string)$profile->fresh()->workspace_version);DB::commit();return $response;
  }catch(\Throwable $e){if(DB::transactionLevel()>$level)DB::rollBack();throw $e;}
 }
}
