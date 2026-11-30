<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class PasswordResetController extends Controller
{
    /** Pesan yang sama untuk semua hasil, supaya tidak membocorkan akun mana yang terdaftar. */
    private const PESAN_TAUTAN = 'Kalau email itu terdaftar, tautan atur ulang kata sandi sudah kami kirim. Periksa inbox atau folder spam.';

    public function mintaForm()
    {
        return view('auth.lupa-password');
    }

    public function kirimTautan(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email|max:150',
        ]);

        $email = strtolower($data['email']);

        // Sama seperti pendaftaran: hanya akun Gmail yang bisa menerima email.
        // Akun demo (demo.local) tidak pernah menerima tautan, tapi jawabannya
        // tetap sama supaya tidak ketahuan email mana yang terdaftar.
        if (preg_match('/@gmail\.com$/i', $email)) {
            Password::sendResetLink(['email' => $email]);
        }

        return back()->with('sukses', self::PESAN_TAUTAN);
    }

    public function aturForm(Request $request, string $token)
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    }

    public function atur(Request $request)
    {
        $request->validate([
            'token' => 'required|string',
            'email' => 'required|email|max:150',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withErrors([
                'email' => 'Tautan atur ulang sudah tidak berlaku atau salah. Minta tautan baru.',
            ])->onlyInput('email');
        }

        Auth::login(User::where('email', strtolower($request->email))->firstOrFail());

        return redirect()->route('home')->with('sukses', 'Kata sandi berhasil diubah.');
    }
}
