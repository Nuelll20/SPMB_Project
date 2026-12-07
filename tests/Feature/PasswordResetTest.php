<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame(
            'db_spmb_testing',
            DB::connection()->getDatabaseName(),
            'Test harus dijalankan menggunakan db_spmb_testing.'
        );
    }

    public function test_guest_can_view_forgot_password_page(): void
    {
        $response = $this->get(route('password.request'));

        $response->assertOk();
    }

    public function test_registered_parent_receives_reset_email_via_brevo_and_can_reset_password(): void
    {
        config([
            'services.brevo.api_key' => 'xkeysib-test-key',
            'services.brevo.sender_email' => 'noreply@ekanisius.sch.id',
            'services.brevo.sender_name' => 'SPMB E-Kanisius',
            'services.brevo.endpoint' => 'https://api.brevo.com/v3/smtp/email',
        ]);

        $capturedResetUrl = null;

        Http::fake([
            'https://api.brevo.com/v3/smtp/email' => function (HttpClientRequest $request) use (&$capturedResetUrl) {
                $html = (string) ($request['htmlContent'] ?? '');
                if (preg_match('/\/reset-password\/([A-Za-z0-9]+)/', $html, $matches)) {
                    $capturedResetUrl = $matches[1];
                }

                return Http::response(['messageId' => '<test@brevo>'], 201);
            },
        ]);

        $user = User::factory()->create([
            'name' => 'Orang Tua Reset',
            'email' => 'ortu.reset@example.com',
            'password' => Hash::make('LamaRahasia123!'),
        ]);

        $requestResponse = $this->post(route('password.email'), [
            'email' => 'ORTU.RESET@EXAMPLE.COM',
        ]);

        $requestResponse
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status');

        Http::assertSent(function (HttpClientRequest $request) {
            return $request->url() === 'https://api.brevo.com/v3/smtp/email'
                && $request->hasHeader('api-key', 'xkeysib-test-key')
                && ($request['to'][0]['email'] ?? null) === 'ortu.reset@example.com';
        });

        $this->assertNotNull($capturedResetUrl, 'Token reset harus tercantum pada email Brevo.');

        $tokenRow = DB::table('password_reset_tokens')
            ->where('email', 'ortu.reset@example.com')
            ->first();

        $this->assertNotNull($tokenRow);
        $this->assertTrue(Hash::check($capturedResetUrl, $tokenRow->token));

        $formResponse = $this->get(route('password.reset', [
            'token' => $capturedResetUrl,
            'email' => 'ortu.reset@example.com',
        ]));
        $formResponse->assertOk();

        $resetResponse = $this->post(route('password.update'), [
            'token' => $capturedResetUrl,
            'email' => 'ortu.reset@example.com',
            'password' => 'BaruRahasia123!',
            'password_confirmation' => 'BaruRahasia123!',
        ]);

        $resetResponse
            ->assertRedirect(route('login'))
            ->assertSessionHas('success');

        $user->refresh();
        $this->assertTrue(Hash::check('BaruRahasia123!', $user->password));

        $this->assertDatabaseMissing('password_reset_tokens', [
            'email' => 'ortu.reset@example.com',
        ]);

        // Token tidak bisa dipakai ulang
        $reuseResponse = $this->post(route('password.update'), [
            'token' => $capturedResetUrl,
            'email' => 'ortu.reset@example.com',
            'password' => 'LainRahasia123!',
            'password_confirmation' => 'LainRahasia123!',
        ]);
        $reuseResponse->assertSessionHasErrors('email');

        // Password baru bisa dipakai login
        $loginResponse = $this->post(route('login'), [
            'email' => 'ortu.reset@example.com',
            'password' => 'BaruRahasia123!',
        ]);
        $loginResponse->assertRedirect(route('dashboard'));
    }

    public function test_unregistered_email_returns_generic_status_without_sending_brevo_request(): void
    {
        config([
            'services.brevo.api_key' => 'xkeysib-test-key',
            'services.brevo.sender_email' => 'noreply@ekanisius.sch.id',
        ]);

        Http::fake();

        $response = $this->post(route('password.email'), [
            'email' => 'tidak.ada@example.com',
        ]);

        $response
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status');

        Http::assertNothingSent();

        $this->assertDatabaseMissing('password_reset_tokens', [
            'email' => 'tidak.ada@example.com',
        ]);
    }

    public function test_expired_reset_token_is_rejected(): void
    {
        User::factory()->create([
            'email' => 'ortu.expired@example.com',
            'password' => Hash::make('LamaRahasia123!'),
        ]);

        DB::table('password_reset_tokens')->insert([
            'email' => 'ortu.expired@example.com',
            'token' => Hash::make('expired-token-123'),
            'created_at' => now()->subMinutes(65),
        ]);

        $response = $this->post(route('password.update'), [
            'token' => 'expired-token-123',
            'email' => 'ortu.expired@example.com',
            'password' => 'BaruRahasia123!',
            'password_confirmation' => 'BaruRahasia123!',
        ]);

        $response->assertSessionHasErrors('email');
    }
}
