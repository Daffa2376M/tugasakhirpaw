<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return Auth::user()->role === 'admin'
                ? redirect()->route('admin.dashboard')
                : redirect()->route('member.dashboard');
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'id_user' => 'required|string',
            'password' => 'required|string',
        ]);

        $user = User::where('id_user', trim($credentials['id_user']))->first();

        if (!$user) {
            return back()->withInput($request->only('id_user'))
                ->with('error', 'ID User tidak ditemukan.');
        }

        $isBcrypt = str_starts_with((string) $user->password, '$2y$')
            || str_starts_with((string) $user->password, '$2a$')
            || str_starts_with((string) $user->password, '$2b$');

        $isValid = $isBcrypt
            ? Hash::check($credentials['password'], $user->password)
            : ($credentials['password'] === $user->password);

        if (!$isValid) {
            return back()->withInput($request->only('id_user'))
                ->with('error', 'Password yang Anda masukkan salah.');
        }

        Auth::login($user);
        $request->session()->regenerate();

        if ($user->role === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        return redirect()->route('member.dashboard');
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $rules = [
            'id_user' => 'required|string|max:20|alpha_dash|unique:user,id_user',
            'nama' => 'required|string|max:100',
            'password' => $request->has('password_confirmation')
                ? 'required|string|min:6|confirmed'
                : 'required|string|min:6',
        ];

        $data = $request->validate($rules);

        $user = User::create([
            'id_user' => strtoupper(trim($data['id_user'])),
            'nama' => trim($data['nama']),
            'password' => Hash::make($data['password']),
            'role' => 'member',
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('member.dashboard')
            ->with('success', 'Registrasi berhasil! Selamat datang di Internet Cafe.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('success', 'Anda telah berhasil logout.');
    }
}