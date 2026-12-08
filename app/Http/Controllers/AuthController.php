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
            'id_user' => 'required|string|max:20',
            'password' => 'required|string',
        ], [
            'id_user.required' => 'ID User wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $idUser = strtoupper(trim($credentials['id_user']));
        $user = User::where('id_user', $idUser)->first();

        if (!$user) {
            return back()->withInput()->with('error', 'ID User tidak ditemukan.');
        }

        if (!Hash::check($credentials['password'], $user->password)) {
            return back()->withInput()->with('error', 'Password yang Anda masukkan salah.');
        }

        Auth::login($user);
        $request->session()->regenerate();

        if ($user->role === 'admin') {
            return redirect()->route('admin.dashboard')
                ->with('success', "Selamat datang kembali, {$user->nama}!");
        }

        return redirect()->route('member.dashboard')
            ->with('success', "Login berhasil! Halo, {$user->nama} (Diskon Member 10% aktif).");
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah berhasil logout.');
    }
}
