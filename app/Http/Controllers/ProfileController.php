<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function update(ProfileRequest $request)
    {
        $request->user()->update($request->safe()->except('current_password'));

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    public function password(Request $request)
    {
        $data = $request->validate(['current_password' => ['required', 'current_password'], 'password' => ['required', 'string', 'min:12', 'max:128', 'confirmed', 'different:current_password']]);
        $request->user()->forceFill(['password' => $data['password'], 'remember_token' => null, 'must_change_password' => false])->save();
        if (config('session.driver') === 'database') {
            DB::table('sessions')->where('user_id', $request->user()->id)->where('id', '!=', $request->session()->getId())->delete();
        }
        $request->session()->regenerate();

        return back()->with('success', 'Kata sandi diperbarui. Sesi perangkat lain telah dikeluarkan.');
    }
}
