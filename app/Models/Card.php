<?php

namespace App\Models;

use App\Contracts\Creditable;
use App\Enums\CreditAsset;
use App\Models\Concerns\HasCredits;
use App\Observers\CardPackObserver;
use App\Observers\CreditsCacheObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[ObservedBy([CreditsCacheObserver::class, CardPackObserver::class])]
class Card extends Model implements Creditable
{
    use HasCredits;
    use HasFactory;

    protected $fillable = [
        'uuid',
        'species_id',
        'name',
        'rarity',
        'thumbnail_image',
        'thumbnail_focal_x',
        'thumbnail_focal_y',
        'artwork_image',
        'generated_image',
        'fade_color',
        'accent_color',
        'title_font_family',
        'title_font_weight',
        'title_font_size',
        'model_file',
        'model_original_file',
        'model_target_height',
        'model_original_height',
        'model_final_height',
        'model_final_width',
        'model_final_depth',
        'model_altitude',
        'is_active',
        'sort_order',
        'astucia',
        'rapidez',
        'fuerza',
        'duel_settings_source',
        'questions_per_duel',
        'retries',
        'cooldown_minutes',
        'messages_source',
        'win_message',
        'retry_message',
        'locked_message',
        'image_original_bytes',
        'artwork_source',
        'artwork_crop',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
        'astucia' => 'integer',
        'rapidez' => 'integer',
        'fuerza' => 'integer',
        'title_font_weight' => 'integer',
        'questions_per_duel' => 'integer',
        'retries' => 'integer',
        'cooldown_minutes' => 'integer',

        // Medidas del modelo 3D, en metros.
        'model_target_height' => 'float',
        'model_original_height' => 'float',
        'model_final_height' => 'float',
        'model_final_width' => 'float',
        'model_final_depth' => 'float',
        // Metros entre el suelo y la base del modelo; 0 = apoyado.
        'model_altitude' => 'float',

        // Peso de cada imagen antes de comprimirla: { generated, thumbnail, artwork }.
        'image_original_bytes' => 'array',
        'artwork_crop' => 'array',

        // Punto focal de la miniatura (0 a 1); null = centro.
        'thumbnail_focal_x' => 'float',
        'thumbnail_focal_y' => 'float',
    ];

    /**
     * Punto focal de la miniatura: la app la recorta con cover en marcos de
     * 0.7:1 a 2:1 y mantiene este punto a la vista. null = centro.
     *
     * @return array{x: float, y: float}|null
     */
    public function thumbnailFocal(): ?array
    {
        if ($this->thumbnail_focal_x === null || $this->thumbnail_focal_y === null) {
            return null;
        }

        return ['x' => $this->thumbnail_focal_x, 'y' => $this->thumbnail_focal_y];
    }

    /**
     * Identificador estable entre servidores (exportar/importar paquetes).
     */
    protected static function booted(): void
    {
        static::creating(function (Card $card) {
            $card->uuid ??= (string) Str::uuid();
        });
    }

    /**
     * Orígenes posibles de la configuración de duelos.
     */
    public const DUEL_SETTINGS_RARITY = 'rarity';

    public const DUEL_SETTINGS_CARD = 'card';

    /**
     * Indica si la tarjeta usa la configuración de su rareza.
     */
    public function usesRarityDuelSettings(): bool
    {
        return $this->duel_settings_source !== self::DUEL_SETTINGS_CARD;
    }

    /**
     * Origen de los mensajes del resultado del duelo:
     * los predeterminados del panel o los propios de la tarjeta.
     */
    public const MESSAGES_DEFAULT = 'default';

    public const MESSAGES_CARD = 'card';

    /**
     * Indica si la tarjeta usa los mensajes predeterminados.
     */
    public function usesDefaultMessages(): bool
    {
        return $this->messages_source !== self::MESSAGES_CARD;
    }

    /**
     * Preguntas por duelo según la tarjeta o su rareza.
     */
    protected function effectiveQuestionsPerDuel(): Attribute
    {
        return Attribute::get(fn (): int => (int) (
            $this->usesRarityDuelSettings()
                ? $this->raritySetting?->questions_per_duel
                : $this->questions_per_duel
        ) ?: CardRaritySetting::DEFAULT_QUESTIONS_PER_DUEL);
    }

    /**
     * Reintentos según la tarjeta o su rareza.
     */
    protected function effectiveRetries(): Attribute
    {
        return Attribute::get(fn (): int => (int) (
            $this->usesRarityDuelSettings()
                ? $this->raritySetting?->retries
                : $this->retries
        ) ?: CardRaritySetting::DEFAULT_RETRIES);
    }

    /**
     * Minutos de espera tras agotar los reintentos, según la tarjeta o su rareza.
     */
    protected function effectiveCooldownMinutes(): Attribute
    {
        return Attribute::get(fn (): int => (int) (
            $this->usesRarityDuelSettings()
                ? $this->raritySetting?->cooldown_minutes
                : $this->cooldown_minutes
        ) ?: CardRaritySetting::DEFAULT_COOLDOWN_MINUTES);
    }

    public function species(): BelongsTo
    {
        return $this->belongsTo(
            Species::class
        );
    }

    public function raritySetting(): BelongsTo
    {
        return $this->belongsTo(
            CardRaritySetting::class,
            'rarity',
            'rarity'
        );
    }

    public function captures(): HasMany
    {
        return $this->hasMany(
            CardCapture::class
        );
    }

    public function qrCodes(): HasMany
    {
        return $this->hasMany(CardQrCode::class);
    }

    public function quizAttempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class);
    }

    public function quizQuestions(): HasMany
    {
        return $this->hasMany(QuizQuestion::class)->orderBy('id');
    }

    public function hasAsset(CreditAsset $asset): bool
    {
        return $asset->isCardAsset() && filled($this->{$asset->column()});
    }

    /**
     * Recursos subidos sin licencia completa.
     *
     * @return array<int, CreditAsset>
     */
    public function missingCredits(): array
    {
        return array_values(array_filter(
            CreditAsset::forCards(),
            fn (CreditAsset $asset) => $this->hasAsset($asset) && ! $this->hasCompleteCredits($asset)
        ));
    }

    /**
     * "la ilustración", "la miniatura y el modelo 3D"… o null si no falta nada.
     * Para los avisos del panel: una tarjeta activa sin licencia se muestra en
     * la app sin esos créditos.
     */
    public function missingCreditsText(): ?string
    {
        $names = array_map(fn (CreditAsset $asset) => $asset->withArticle(), $this->missingCredits());

        if (! $names) {
            return null;
        }

        $last = array_pop($names);

        return $names ? implode(', ', $names).' y '.$last : $last;
    }
}
