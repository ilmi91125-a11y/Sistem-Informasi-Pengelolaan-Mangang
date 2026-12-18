<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/** Pengaturan akun milik sendiri (semua role). */
class AkunController extends Controller
{
    public function formPassword()
    {
        return view('akun.password');
    }

    public function ubahPassword(Request $request): RedirectResponse
    {
        $user = $request->user();

        $request->validate([
            'password_lama' => ['required'],
            'password_baru' => [
                'required', 'string', 'min:8', 'max:100', 'confirmed', 'different:password_lama',
                function (string $atribut, mixed $nilai, \Closure $gagal) {
                    if (! preg_match('/[A-Za-z]/', (string) $nilai) || ! preg_match('/\d/', (string) $nilai)) {
                        $gagal('Password baru harus mengandung huruf dan angka.');
                    }
                },
            ],
        ], [
            'password_lama.required'  => 'Password lama wajib diisi.',
            'password_baru.required'  => 'Password baru wajib diisi.',
            'password_baru.min'       => 'Password baru minimal 8 karakter.',
            'password_baru.max'       => 'Password baru maksimal 100 karakter.',
            'password_baru.confirmed' => 'Konfirmasi password baru tidak sama.',
            'password_baru.different' => 'Password baru harus berbeda dengan password lama.',
        ]);

        if (! Hash::check($request->input('password_lama'), $user->password)) {
            return back()->withErrors(['password_lama' => 'Password lama salah.']);
        }

        $user->update(['password' => $request->input('password_baru')]);   // di-hash otomatis oleh model

        // sesi baru agar sesi lama tidak dapat dipakai ulang
        $request->session()->regenerate();

        return redirect()->route('akun.password')->with('sukses', 'Password berhasil diganti.');
    }
}
