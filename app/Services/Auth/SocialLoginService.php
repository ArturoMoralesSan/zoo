<?php

namespace App\Services\Auth;

use App\Exceptions\SocialAuthException;
use App\Models\Level;
use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Relaciona una identidad de Google o Apple con un usuario.
 *
 * Orden: cuenta ya vinculada (por "sub", que no cambia aunque cambie el correo)
 * y, si no hay, un usuario con el mismo correo verificado por el proveedor, al
 * que se vincula. Solo la app crea cuentas nuevas, y siempre como visitante.
 */
class SocialLoginService
{
    public function findUser(SocialIdentity $identity): ?User
    {
        return DB::transaction(function () use ($identity) {
            $account = SocialAccount::query()
                ->where('provider', $identity->provider)
                ->where('provider_user_id', $identity->id)
                ->lockForUpdate()
                ->first();

            if ($account) {
                $account->forceFill([
                    'email' => $identity->email ?? $account->email,
                    'last_used_at' => now(),
                ])->save();

                return $account->user;
            }

            $email = $identity->verifiedEmail();

            if ($email === null) {
                return null;
            }

            $user = User::query()->where('email', $email)->first();

            if (! $user) {
                return null;
            }

            if ($user->socialAccounts()->where('provider', $identity->provider)->exists()) {
                throw SocialAuthException::alreadyLinked();
            }

            $this->link($user, $identity);

            // El proveedor ya comprobó que el correo es suyo.
            if ($user->email_verified_at === null) {
                $user->forceFill(['email_verified_at' => now()])->save();
            }

            return $user;
        });
    }

    /**
     * Crea un visitante con los mismos datos legales que /api/register, sin contraseña.
     *
     * @param  array{name?: string|null, marketing_consent?: bool|null, statistics_consent?: bool|null, address?: string|null, postal_code?: string|null}  $data
     */
    public function registerVisitor(SocialIdentity $identity, array $data): User
    {
        $email = $identity->verifiedEmail() ?? throw SocialAuthException::emailRequired();

        $level = Level::query()->where('name', 'Bronce')->first()
            ?? throw new RuntimeException('El nivel Bronce no está configurado.');

        return DB::transaction(function () use ($identity, $data, $email, $level) {
            // Apple no pone el nombre en el token: la app lo manda solo la primera vez.
            $name = $identity->name
                ?: trim((string) ($data['name'] ?? ''))
                ?: Str::before($email, '@');

            $user = new User([
                'name' => Str::limit($name, 255, ''),
                'email' => $email,
                'password' => null,
                'level_id' => $level->id,
                'points' => 0,
                'age_confirmed_at' => now(),
                'privacy_version' => config('legal.privacy_version'),
                'terms_version' => config('legal.terms_version'),
                'legal_accepted_at' => now(),
            ]);
            $user->email_verified_at = now();
            $user->setConsent('marketing_consent_at', (bool) ($data['marketing_consent'] ?? false));
            $user->setConsent('statistics_consent_at', (bool) ($data['statistics_consent'] ?? false));
            $user->save();

            if (filled($data['address'] ?? null) || filled($data['postal_code'] ?? null)) {
                $user->profile()->create([
                    'address' => $data['address'] ?? null,
                    'postal_code' => $data['postal_code'] ?? null,
                ]);
            }

            $user->assignRole('visitor');

            $this->link($user, $identity);

            return $user;
        });
    }

    private function link(User $user, SocialIdentity $identity): void
    {
        $user->socialAccounts()->create([
            'provider' => $identity->provider,
            'provider_user_id' => $identity->id,
            'email' => $identity->email,
            'last_used_at' => now(),
        ]);
    }
}
