<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\PasswordResetCodeNotification;
use App\Services\Account\PasswordResetCodes;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia;
use Spatie\Permission\Models\Role;
use Symfony\Component\Mime\Email;
use Tests\Concerns\RefreshesInMemoryDatabase;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshesInMemoryDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Notification::fake();
    }

    private function visitor(): User
    {
        $user = User::factory()->create(['email' => 'visita@example.com']);
        $user->assignRole(Role::findOrCreate('visitor'));

        return $user;
    }

    /**
     * Pide un código y devuelve el que se envió por correo.
     */
    private function requestCode(User $user): string
    {
        $this->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect(route('password.reset', ['email' => $user->email]));

        $code = null;
        Notification::assertSentTo($user, PasswordResetCodeNotification::class, function ($n) use (&$code) {
            $code = $n->code;

            return true;
        });

        return (string) $code;
    }

    public function test_screens_can_be_rendered(): void
    {
        $this->get(route('password.request'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->component('auth/ForgotPassword'));

        $this->get(route('password.reset', ['email' => 'a@example.com']))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('auth/ResetPassword')
                ->where('email', 'a@example.com')
                ->where('minutes', PasswordResetCodes::MINUTES));

        $this->get(route('password.reset'))->assertRedirect(route('password.request'));
    }

    public function test_sends_a_six_digit_code_stored_hashed(): void
    {
        $user = $this->visitor();
        $code = $this->requestCode($user);

        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);

        $row = DB::table('password_reset_codes')->where('email', $user->email)->first();
        $this->assertNotNull($row);
        $this->assertNotSame($code, $row->code);
        $this->assertTrue(Hash::check($code, $row->code));
    }

    public function test_does_not_reveal_whether_an_email_exists(): void
    {
        $this->post(route('password.email'), ['email' => 'nadie@example.com'])
            ->assertRedirect(route('password.reset', ['email' => 'nadie@example.com']))
            ->assertSessionHas('status');

        Notification::assertNothingSent();

        $this->post(route('password.update'), [
            'email' => 'nadie@example.com',
            'code' => '123456',
            'password' => 'nuevaClave123',
            'password_confirmation' => 'nuevaClave123',
        ])->assertSessionHasErrors(['code' => 'El código no es válido o ya caducó. Pide uno nuevo.']);
    }

    public function test_a_second_code_within_a_minute_is_not_sent(): void
    {
        $user = $this->visitor();
        $this->requestCode($user);
        $this->post(route('password.email'), ['email' => $user->email]);

        Notification::assertSentToTimes($user, PasswordResetCodeNotification::class, 1);

        $this->travel(61)->seconds();
        $this->post(route('password.email'), ['email' => $user->email]);

        Notification::assertSentToTimes($user, PasswordResetCodeNotification::class, 2);
    }

    public function test_visitor_resets_and_is_sent_to_the_app_with_sessions_closed(): void
    {
        $user = $this->visitor();
        $user->createToken('app');
        $code = $this->requestCode($user);

        // La regla de visitante (8, letras y números) basta; la del panel no se exige.
        $this->post(route('password.update'), [
            'email' => $user->email,
            'code' => $code,
            'password' => 'nuevaClave123',
            'password_confirmation' => 'nuevaClave123',
        ])->assertRedirect(route('password.done'));

        $user->refresh();
        $this->assertTrue(Hash::check('nuevaClave123', $user->password));
        $this->assertSame(0, $user->tokens()->count());
        $this->assertSame(0, DB::table('password_reset_codes')->count());

        $this->get(route('password.done'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('auth/PasswordResetDone')
                ->where('destination', 'app')
                ->where('appUrl', 'zooapp://login?passwordReset=1'));

        // El destino solo dura una visita.
        $this->get(route('password.done'))->assertRedirect(route('login'));
    }

    public function test_staff_is_sent_to_the_panel(): void
    {
        $user = User::factory()->staff()->create();
        $code = $this->requestCode($user);

        $this->post(route('password.update'), [
            'email' => $user->email,
            'code' => $code,
            'password' => 'nuevaClave123',
            'password_confirmation' => 'nuevaClave123',
        ])->assertRedirect(route('password.done'));

        $this->get(route('password.done'))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('destination', 'panel'));
    }

    public function test_api_sends_the_code_and_returns_the_reset_page(): void
    {
        $user = $this->visitor();

        $this->postJson(route('api.password.forgot'), ['email' => ' Visita@Example.com '])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.reset_url', route('password.reset', ['email' => 'visita@example.com']))
            ->assertJsonPath('data.expires_in_minutes', PasswordResetCodes::MINUTES);

        Notification::assertSentTo($user, PasswordResetCodeNotification::class);

        // Igual para un correo sin cuenta: no revela cuáles existen.
        $this->postJson(route('api.password.forgot'), ['email' => 'nadie@example.com'])
            ->assertOk()
            ->assertJsonPath('success', true);
        Notification::assertSentTimes(PasswordResetCodeNotification::class, 1);

        $this->postJson(route('api.password.forgot'), ['email' => 'no-es-correo'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_wrong_codes_count_and_lock_the_code(): void
    {
        $user = $this->visitor();
        $code = $this->requestCode($user);
        $wrong = $code === '000000' ? '111111' : '000000';

        for ($i = 0; $i < PasswordResetCodes::MAX_ATTEMPTS; $i++) {
            $this->post(route('password.update'), [
                'email' => $user->email,
                'code' => $wrong,
                'password' => 'nuevaClave123',
                'password_confirmation' => 'nuevaClave123',
            ])->assertSessionHasErrors('code');
        }

        // Ya agotó los intentos: ni el código correcto sirve.
        $this->post(route('password.update'), [
            'email' => $user->email,
            'code' => $code,
            'password' => 'nuevaClave123',
            'password_confirmation' => 'nuevaClave123',
        ])->assertSessionHasErrors(['code' => 'Demasiados intentos con este código. Pide uno nuevo.']);

        $this->assertFalse(Hash::check('nuevaClave123', $user->fresh()->password));
    }

    public function test_expired_codes_are_rejected(): void
    {
        $user = $this->visitor();
        $code = $this->requestCode($user);

        $this->travel(PasswordResetCodes::MINUTES + 1)->minutes();

        $this->post(route('password.update'), [
            'email' => $user->email,
            'code' => $code,
            'password' => 'nuevaClave123',
            'password_confirmation' => 'nuevaClave123',
        ])->assertSessionHasErrors('code');
    }

    public function test_an_invalid_password_keeps_the_code_usable(): void
    {
        $user = $this->visitor();
        $code = $this->requestCode($user);

        $this->post(route('password.update'), [
            'email' => $user->email,
            'code' => $code,
            'password' => 'corta',
            'password_confirmation' => 'corta',
        ])->assertSessionHasErrors('password');

        $this->post(route('password.update'), [
            'email' => $user->email,
            'code' => $code,
            'password' => 'nuevaClave123',
            'password_confirmation' => 'nuevaClave123',
        ])->assertRedirect(route('password.done'));
    }

    public function test_email_uses_the_branded_template(): void
    {
        $user = $this->visitor();
        $mail = (new PasswordResetCodeNotification('012345', 15))->toMail($user);

        Mail::mailer('array')->send($mail->view, $mail->viewData, fn ($m) => $m->to($user->email));

        /** @var ArrayTransport $transport */
        $transport = Mail::mailer('array')->getSymfonyTransport();
        $sent = $transport->messages()->last()->getOriginalMessage();
        $this->assertInstanceOf(Email::class, $sent);

        $html = (string) $sent->getHtmlBody();
        $this->assertStringContainsString('012345', $html);
        $this->assertStringContainsString(e(route('password.reset', ['email' => $user->email])), $html);
        $this->assertStringContainsString('012345', (string) $sent->getTextBody());

        // Franja (recorte de login-background) y logo van incrustados, no como enlaces externos.
        $files = array_map(fn ($part) => $part->getFilename(), $sent->getAttachments());
        $this->assertEqualsCanonicalizing(['email-header.jpg', 'zooapp-logo.png'], $files);
        $this->assertSame(2, preg_match_all('/<img[^>]+src="cid:|url\(\'cid:/', $html));
    }
}
