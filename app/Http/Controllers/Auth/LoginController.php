<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function create()
    {
        return view('auth.login');
    }

    public function store(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Email atau password salah.'])->onlyInput('email');
        }

        if (! in_array(Auth::user()->role, ['mentor', 'peserta'], true)) {
            Auth::logout();

            return back()->withErrors(['email' => 'Akun belum memiliki peran yang diizinkan.']);
        }
        $request->session()->regenerate();

        return redirect()->route(
            Auth::user()->role === 'mentor' ? 'mentor.monitoring' : 'peserta.attendance'
        );
    }

    public function destroy(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
