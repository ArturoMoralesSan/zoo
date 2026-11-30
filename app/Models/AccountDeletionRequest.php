<?php

namespace App\Models;

use App\Enums\AccountDeletionRequestStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Solicitud de baja enviada desde la página pública /eliminar-cuenta.
 *
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string|null $message
 * @property AccountDeletionRequestStatus $status
 * @property int|null $handled_by
 * @property Carbon|null $handled_at
 * @property string|null $notes
 * @property bool $account_deleted
 * @property Carbon|null $created_at
 * @property-read User|null $user
 * @property-read User|null $handler
 */
class AccountDeletionRequest extends Model
{
    protected $fillable = [
        'name',
        'email',
        'message',
        'status',
        'handled_by',
        'handled_at',
        'notes',
        'account_deleted',
    ];

    protected function casts(): array
    {
        return [
            'status' => AccountDeletionRequestStatus::class,
            'handled_at' => 'datetime',
            'account_deleted' => 'boolean',
        ];
    }

    /**
     * Cuenta con el mismo correo, si existe. No hay llave: quien escribe puede
     * no tener cuenta, y la cuenta desaparece al eliminarla.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'email', 'email');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }
}
