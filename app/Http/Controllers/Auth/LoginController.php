<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class LoginController extends Controller
{
    /**
     * عرض شاشة الدخول.
     */
    public function showLogin(): Response|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return Inertia::render('Auth/Login', [
            'status' => session('status'),
        ]);
    }

    /**
     * معالجة طلب الدخول.
     */
    public function login(Request $request): RedirectResponse
    {
        $request->validate([
            'login_field' => ['required', 'string'],
            'password'    => ['required', 'string'],
        ], [
            'login_field.required' => 'يرجى إدخال البريد الإلكتروني أو اسم المستخدم.',
            'password.required'    => 'يرجى إدخال كلمة المرور.',
        ]);

        // Rate limiting: 5 محاولات في 60 ثانية لكل مستخدم/IP
        $rateLimitKey = sha1($request->input('login_field') . '|' . $request->ip());

        if (RateLimiter::tooManyAttempts($rateLimitKey, 5)) {
            $seconds = RateLimiter::availableIn($rateLimitKey);
            return back()->withErrors([
                'login_field' => "لقد تجاوزت عدد محاولات الدخول المسموحة، حاول بعد {$seconds} ثانية.",
            ])->withInput($request->only('login_field'));
        }

        $loginValue = trim($request->input('login_field'));

        // البحث بالبريد الإلكتروني أو اسم المستخدم
        $user = User::where('email', $loginValue)
            ->orWhere('username', $loginValue)
            ->first();

        // رسالة موحدة لا تكشف السبب
        $genericError = 'بيانات الدخول غير صحيحة.';

        if (! $user || ! Hash::check($request->input('password'), $user->password)) {
            RateLimiter::hit($rateLimitKey, 60);
            return back()->withErrors(['login_field' => $genericError])
                ->withInput($request->only('login_field'));
        }

        // التحقق من الحالة
        if (! $user->is_active || ! $user->allow_login) {
            RateLimiter::hit($rateLimitKey, 60);
            return back()->withErrors([
                'login_field' => 'حسابك معطّل، تواصل مع المدير.',
            ])->withInput($request->only('login_field'));
        }

        RateLimiter::clear($rateLimitKey);

        // تجديد معرّف الجلسة بعد الدخول
        $request->session()->regenerate();

        Auth::login($user, $request->boolean('remember'));

        // تسجيل آخر دخول
        $user->update(['last_login_at' => now()]);

        return redirect()->intended(route('dashboard'));
    }

    /**
     * تسجيل الخروج.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    /**
     * عرض شاشة تغيير كلمة المرور الإجباري.
     */
    public function showChangePassword(): Response
    {
        return Inertia::render('Auth/ChangePassword');
    }

    /**
     * معالجة تغيير كلمة المرور.
     */
    public function changePassword(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'string'],
            'password'         => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.required' => 'يرجى إدخال كلمة المرور الحالية.',
            'password.required'         => 'يرجى إدخال كلمة المرور الجديدة.',
            'password.min'              => 'كلمة المرور الجديدة يجب ألا تقل عن 8 خانات.',
            'password.confirmed'        => 'تأكيد كلمة المرور غير مطابق.',
        ]);

        $user = $request->user();

        if (! Hash::check($request->input('current_password'), $user->password)) {
            return back()->withErrors(['current_password' => 'كلمة المرور الحالية غير صحيحة.']);
        }

        $user->update([
            'password'             => Hash::make($request->input('password')),
            'must_change_password' => false,
        ]);

        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('success', 'تم تغيير كلمة المرور بنجاح.');
    }
}
