<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    private const TOKEN_EXPIRE_MINUTES = 60;

    public function showForgotForm(): View
    {
        return view('auth.forgot_pass');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
        ]);

        $email = Str::lower(trim($validated['email']));
        $genericSuccess = 'Jika email terdaftar sebagai akun orang tua, link reset password telah dikirim. Silakan cek inbox atau folder spam Anda.';

        $user = User::where('email', $email)->first();

        if (! $user) {
            return redirect()
                ->route('password.request')
                ->with('status', $genericSuccess)
                ->with('reset_email', $email);
        }

        $plainToken = Str::random(64);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $email],
            [
                'token' => Hash::make($plainToken),
                'created_at' => now(),
            ]
        );

        $resetUrl = route('password.reset', [
            'token' => $plainToken,
            'email' => $email,
        ]);

        $htmlContent = view('emails.reset_password', [
            'userName' => $user->name ?: 'Orang Tua Calon Siswa',
            'resetUrl' => $resetUrl,
            'expireMinutes' => self::TOKEN_EXPIRE_MINUTES,
        ])->render();

        $brevoApiKey = trim((string) config('services.brevo.api_key', ''));

        if ($brevoApiKey !== '') {
            $senderEmail = trim((string) config('services.brevo.sender_email', ''));
            $senderName = trim((string) config('services.brevo.sender_name', 'SPMB E-Kanisius'));

            if ($senderEmail === '') {
                Log::error('Brevo password reset email aborted: BREVO_SENDER_EMAIL is empty.');

                return back()
                    ->withErrors([
                        'email' => 'Konfigurasi email pengirim belum lengkap. Silakan hubungi panitia SPMB.',
                    ])
                    ->withInput($request->only('email'));
            }

            try {
                $response = Http::timeout(15)
                    ->withHeaders([
                        'api-key' => $brevoApiKey,
                        'Accept' => 'application/json',
                        'Content-Type' => 'application/json',
                    ])
                    ->post(
                        (string) config('services.brevo.endpoint', 'https://api.brevo.com/v3/smtp/email'),
                        [
                            'sender' => [
                                'name' => $senderName !== '' ? $senderName : 'SPMB E-Kanisius',
                                'email' => $senderEmail,
                            ],
                            'to' => [
                                [
                                    'email' => $user->email,
                                    'name' => $user->name ?: 'Orang Tua Calon Siswa',
                                ],
                            ],
                            'subject' => 'Reset Password Akun SPMB E-Kanisius',
                            'htmlContent' => $htmlContent,
                        ]
                    );

                if (! $response->successful()) {
                    Log::error('Brevo password reset email failed.', [
                        'status' => $response->status(),
                        'body' => $response->body(),
                        'email' => $user->email,
                    ]);

                    return back()
                        ->withErrors([
                            'email' => 'Gagal mengirim email reset password. Silakan coba beberapa saat lagi atau hubungi panitia SPMB.',
                        ])
                        ->withInput($request->only('email'));
                }
            } catch (\Throwable $exception) {
                Log::error('Brevo password reset email exception.', [
                    'message' => $exception->getMessage(),
                    'email' => $user->email,
                ]);

                return back()
                    ->withErrors([
                        'email' => 'Layanan email sedang tidak dapat dijangkau. Silakan coba beberapa saat lagi.',
                    ])
                    ->withInput($request->only('email'));
            }
        } else {
            try {
                Mail::html($htmlContent, function ($message) use ($user) {
                    $message
                        ->to($user->email, $user->name ?: 'Orang Tua Calon Siswa')
                        ->subject('Reset Password Akun SPMB E-Kanisius');
                });
            } catch (\Throwable $exception) {
                Log::error('Fallback Laravel mailer failed for password reset.', [
                    'message' => $exception->getMessage(),
                    'email' => $user->email,
                ]);

                return back()
                    ->withErrors([
                        'email' => 'Gagal mengirim email reset password. Silakan hubungi panitia SPMB.',
                    ])
                    ->withInput($request->only('email'));
            }
        }

        return redirect()
            ->route('password.request')
            ->with('status', $genericSuccess)
            ->with('reset_email', $email);
    }

    public function showResetForm(Request $request, string $token): View
    {
        return view('auth.reset_pass', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak sesuai.',
        ]);

        $email = Str::lower(trim($validated['email']));

        $record = DB::table('password_reset_tokens')
            ->where('email', $email)
            ->first();

        if (
            ! $record
            || empty($record->created_at)
            || Carbon::parse($record->created_at)->addMinutes(self::TOKEN_EXPIRE_MINUTES)->isPast()
            || ! Hash::check($validated['token'], (string) $record->token)
        ) {
            return back()
                ->withErrors([
                    'email' => 'Link reset password tidak valid atau sudah kedaluwarsa. Silakan minta link baru.',
                ])
                ->withInput($request->only('email'));
        }

        $user = User::where('email', $email)->first();

        if (! $user) {
            return back()
                ->withErrors([
                    'email' => 'Akun dengan email tersebut tidak ditemukan.',
                ])
                ->withInput($request->only('email'));
        }

        DB::transaction(function () use ($user, $email, $validated): void {
            DB::table('users')
                ->where('id', $user->id)
                ->update([
                    'password' => Hash::make($validated['password']),
                    'remember_token' => Str::random(60),
                    'updated_at' => now(),
                ]);

            DB::table('password_reset_tokens')
                ->where('email', $email)
                ->delete();
        });

        return redirect()
            ->route('login')
            ->with('success', 'Password berhasil diperbarui! Silakan login dengan password baru Anda.');
    }
}
