<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\User\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class LupaPasswordController extends Controller
{
    /** Halaman: masukkan email. */
    public function form(): View
    {
        return view('lupa_password_view');
    }

    /** Mengirim tautan reset (atau menampilkan tautannya langsung saat mode demo). */
    public function kirim(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
        ]);

        $email = $request->input('email');

        // Mode demo: server lokal + mailer "log" (email tidak benar-benar terkirim).
        // Tautan reset langsung ditampilkan di halaman supaya bisa dicoba tanpa SMTP.
        if ($this->modeDemo()) {
            $user = Password::broker()->getUser(['email' => $email]);

            if (! $user) {
                return back()->withInput()->withErrors(['email' => 'Email tidak terdaftar.']);
            }

            $token = Password::broker()->createToken($user);

            return back()
                ->with('status', 'Mode demo: email tidak dikirim. Gunakan tautan di bawah untuk membuat kata sandi baru.')
                ->with('demo_link', route('password.reset', ['token' => $token, 'email' => $user->email]));
        }

        // Mode normal: kirim email. Hasilnya sengaja tidak dibedakan agar
        // orang lain tidak bisa menebak email mana yang terdaftar.
        Password::sendResetLink(['email' => $email]);

        return back()->with(
            'status',
            'Jika email tersebut terdaftar, tautan untuk membuat kata sandi baru sudah dikirim. Periksa kotak masuk dan folder spam.'
        );
    }

    /** Halaman: buat kata sandi baru (dibuka dari tautan). */
    public function resetForm(Request $request, string $token): View
    {
        return view('reset_password_view', [
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    /** Menyimpan kata sandi baru. */
    public function reset(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'min:8', 'confirmed'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill(['password' => $password])->save(); // di-hash otomatis oleh cast model
                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')->with('success', 'Kata sandi berhasil diubah. Silakan login.');
        }

        return back()
            ->withInput($request->only('email'))
            ->withErrors(['email' => match ($status) {
                Password::INVALID_TOKEN => 'Tautan reset tidak valid atau sudah kedaluwarsa. Silakan minta tautan baru.',
                Password::INVALID_USER => 'Email tidak terdaftar.',
                Password::RESET_THROTTLED => 'Terlalu sering mencoba. Tunggu sebentar lalu coba lagi.',
                default => 'Kata sandi gagal diubah. Silakan coba lagi.',
            }]);
    }

    private function modeDemo(): bool
    {
        return app()->environment('local') && config('mail.default') === 'log';
    }
}