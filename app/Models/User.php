<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property Carbon|null $age_confirmed_at
 * @property Carbon|null $marketing_consent_at
 * @property Carbon|null $statistics_consent_at
 * @property string|null $privacy_version
 * @property string|null $terms_version
 * @property Carbon|null $legal_accepted_at
 */
#[Hidden([
    'password',
    'two_factor_secret',
    'two_factor_recovery_codes',
    'remember_token',
])]
class User extends Authenticatable implements PasskeyUser
{
    use HasApiTokens,
        HasFactory,
        HasRoles,
        Notifiable,
        PasskeyAuthenticatable,
        TwoFactorAuthenticatable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'level_id',
        'points',
        'qr_token',
        'age_confirmed_at',
        'marketing_consent_at',
        'statistics_consent_at',
        'privacy_version',
        'terms_version',
        'legal_accepted_at',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'points' => 'integer',
            'age_confirmed_at' => 'datetime',
            'marketing_consent_at' => 'datetime',
            'statistics_consent_at' => 'datetime',
            'legal_accepted_at' => 'datetime',
        ];
    }

    /**
     * Guarda un consentimiento opcional: la fecha en que se aceptó, o null
     * si se rechaza. Volver a aceptar uno ya aceptado conserva la fecha original.
     */
    public function setConsent(string $column, bool $accepted): void
    {
        if (! $accepted) {
            $this->{$column} = null;
        } elseif ($this->{$column} === null) {
            $this->{$column} = now();
        }
    }

    /**
     * Declaración de edad, consentimientos y versión de los textos aceptados,
     * tal como los lee la app.
     *
     * @return array<string, mixed>
     */
    public function consentsData(): array
    {
        return [
            'age_confirmed_at' => $this->age_confirmed_at?->toIso8601String(),
            'marketing_consent' => $this->marketing_consent_at !== null,
            'marketing_consent_at' => $this->marketing_consent_at?->toIso8601String(),
            'statistics_consent' => $this->statistics_consent_at !== null,
            'statistics_consent_at' => $this->statistics_consent_at?->toIso8601String(),
            'privacy_version' => $this->privacy_version,
            'terms_version' => $this->terms_version,
            'legal_accepted_at' => $this->legal_accepted_at?->toIso8601String(),
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (User $user) {
            do {
                $token = Str::random(64);
            } while (User::where('qr_token', $token)->exists());

            $user->qr_token = $token;
        });
    }

    /**
     * Usuario de la app móvil: su único rol es visitor. No entra al panel.
     */
    public function isAppOnly(): bool
    {
        $roles = $this->getRoleNames();

        return $roles->isNotEmpty()
            && $roles->every(fn (string $role) => $role === 'visitor');
    }

    /**
     * Tiene algún rol del panel (todo lo que no sea visitor). Estas cuentas no
     * se borran desde la app ni desde las solicitudes de baja.
     */
    public function hasPanelRole(): bool
    {
        return $this->getRoleNames()->contains(fn (string $role) => $role !== 'visitor');
    }

    /**
     * Solo el personal entra al panel: hace falta algún rol que no sea visitor o,
     * sin roles, algún permiso asignado directamente. Los visitantes y las cuentas
     * sin rol ni permisos usan solo la API.
     */
    public function canUsePanel(): bool
    {
        if ($this->hasPanelRole()) {
            return true;
        }

        return $this->getRoleNames()->isEmpty()
            && $this->getDirectPermissions()->isNotEmpty();
    }

    /**
     * Las cuentas creadas con Google o Apple no tienen contraseña hasta que la
     * recuperan desde "¿Olvidaste tu contraseña?".
     */
    public function hasPassword(): bool
    {
        return filled($this->password);
    }

    /**
     * @return HasMany<SocialAccount, $this>
     */
    public function socialAccounts(): HasMany
    {
        return $this->hasMany(SocialAccount::class);
    }

    /**
     * @return HasMany<DiplomaShipment, $this>
     */
    public function diplomaShipments(): HasMany
    {
        return $this->hasMany(DiplomaShipment::class);
    }

    public function level(): BelongsTo
    {
        return $this->belongsTo(Level::class);
    }

    /**
     * @return HasOne<Profile, $this>
     */
    public function profile(): HasOne
    {
        return $this->hasOne(Profile::class);
    }

    public function pointMovements(): HasMany
    {
        return $this->hasMany(PointMovement::class);
    }

    public function rewardRedemptions(): HasMany
    {
        return $this->hasMany(
            RewardRedemption::class
        );
    }

    public function cardCaptures(): HasMany
    {
        return $this->hasMany(CardCapture::class);
    }

    public function cardQuizStates(): HasMany
    {
        return $this->hasMany(CardQuizState::class);
    }

    public function quizAttempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class);
    }

    /**
     * @return HasMany<TicketOrder, $this>
     */
    public function ticketOrders(): HasMany
    {
        return $this->hasMany(TicketOrder::class);
    }

    /**
     * @return HasMany<Donation, $this>
     */
    public function donations(): HasMany
    {
        return $this->hasMany(Donation::class);
    }
}
