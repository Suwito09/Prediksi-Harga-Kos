<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);
        if (! Auth::attempt($data, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Email atau password salah.'])->onlyInput('email');
        }
        $request->session()->regenerate();
        AuditLog::record($request->user(), 'login');
        return redirect()->intended('/');
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            // Admin tidak bisa dibuat lewat registrasi publik.
            'role' => ['required', 'in:pencari,pemilik'],
        ]);
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => $data['role'],
        ]);
        Auth::login($user);
        $user->sendEmailVerificationNotification();
        AuditLog::record($user, 'register');
        return redirect()->route('verification.notice')
            ->with('status', 'Akun dibuat. Link verifikasi email dikirim (driver log: cek storage/logs/laravel.log).');
    }

    public function logout(Request $request)
    {
        AuditLog::record($request->user(), 'logout');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/');
    }

    public function showVerifyNotice()
    {
        return view('auth.verify');
    }

    public function verify(EmailVerificationRequest $request)
    {
        $request->fulfill();
        AuditLog::record($request->user(), 'email_verified');
        return redirect('/')->with('status', 'Email berhasil diverifikasi.');
    }

    public function resendVerification(Request $request)
    {
        if ($request->user()->hasVerifiedEmail()) return redirect('/');
        $request->user()->sendEmailVerificationNotification();
        return back()->with('status', 'Link verifikasi baru dikirim (cek storage/logs/laravel.log).');
    }
}
