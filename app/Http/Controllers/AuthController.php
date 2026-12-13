<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Karigar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function show()
    {
        if (Auth::user()?->master_slot === 1) return redirect()->route('home');
        return view('auth.login', ['setup' => !User::where('master_slot', 1)->exists()]);
    }

    public function setup(Request $request)
    {
        abort_if(User::where('master_slot', 1)->exists(), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:10', 'max:128', 'confirmed'],
        ]);
        $user = DB::transaction(function () use ($data) {
            // The unique slot also prevents simultaneous setup requests creating two masters.
            $user = new User($data);
            $user->master_slot = 1;
            $user->save();
            Karigar::where('master_slot', 1)->update(['name' => $user->name]);
            return $user;
        });
        Auth::login($user);
        $request->session()->regenerate();
        return redirect()->route('home');
    }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        $key = 'master-login:'.hash('sha256', mb_strtolower($data['email']).'|'.$request->ip());
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => __('team.throttled')]);
        }
        if (!Auth::attempt([...$data, 'master_slot' => 1])) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['email' => __('team.invalid_login')]);
        }
        RateLimiter::clear($key);
        $request->session()->regenerate();
        return redirect()->intended(route('home'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
