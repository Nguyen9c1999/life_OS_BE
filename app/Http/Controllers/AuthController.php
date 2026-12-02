<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ProfileService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $r, ProfileService $p)
    {
        abort_unless($r->hasSession(), 419, 'Khởi tạo session và CSRF trước khi đăng ký.');
        $d = $r->validate(['name' => ['required', 'string', 'max:40'], 'email' => ['required', 'email', 'max:254', 'unique:users,email'], 'password' => ['required', 'confirmed', PasswordRule::min(8)->letters()->numbers()]]);
        $u = DB::transaction(function () use ($d, $p) {
            $u = User::create(['name' => trim($d['name']), 'email' => Str::lower($d['email']), 'password' => $d['password']]);
            $p->ensure($u);

            return $u;
        });
        Auth::guard('web')->login($u);
        $r->session()->regenerate();

        return response()->json(['data' => ['user' => $u, 'settings' => $p->settings($u)]], 201);
    }

    public function login(Request $r, ProfileService $p)
    {
        abort_unless($r->hasSession(), 419, 'Khởi tạo session và CSRF trước khi đăng nhập.');
        $d = $r->validate(['email' => ['required', 'email'], 'password' => ['required', 'string'], 'remember' => ['sometimes', 'boolean']]);
        if (! Auth::guard('web')->attempt(['email' => Str::lower($d['email']), 'password' => $d['password']], $d['remember'] ?? false)) {
            throw ValidationException::withMessages(['email' => ['Email hoặc mật khẩu không đúng.']]);
        }
        $r->session()->regenerate();
        $u = Auth::guard('web')->user();
        $p->ensure($u);

        return response()->json(['data' => ['user' => $u, 'settings' => $p->settings($u)]]);
    }

    public function me(Request $r, ProfileService $p)
    {
        return response()->json(['data' => ['user' => $r->user(), 'settings' => $p->settings($r->user())]]);
    }

    public function logout(Request $r)
    {
        Auth::guard('web')->logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return response()->noContent();
    }

    public function forgot(Request $r)
    {
        $d = $r->validate(['email' => ['required', 'email']]);
        Password::sendResetLink(['email' => Str::lower($d['email'])]);

        return response()->json(['message' => 'Nếu email đã đăng ký, hướng dẫn đặt lại mật khẩu sẽ được gửi.']);
    }

    public function reset(Request $r)
    {
        $d = $r->validate(['token' => ['required', 'string'], 'email' => ['required', 'email'], 'password' => ['required', 'confirmed', PasswordRule::min(8)->letters()->numbers()]]);
        $status = Password::reset($d, function (User $u, string $password) {
            $u->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            DB::table('sessions')->where('user_id', $u->id)->delete();
        });
        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => ['Liên kết không hợp lệ hoặc đã hết hạn.']]);
        }
        if ($r->hasSession()) {
            Auth::guard('web')->logout();
            $r->session()->invalidate();
            $r->session()->regenerateToken();
        }

return response()->json(['message' => 'Đã đổi mật khẩu. Vui lòng đăng nhập lại.']);
    }
}
