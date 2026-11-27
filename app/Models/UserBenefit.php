<?php

namespace App\Models;

use App\Enums\BenefitStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** Beneficio otorgado a un usuario (Core). */
class UserBenefit extends Model
{
    public $timestamps = false;

    protected $fillable = ['status', 'granted_at', 'redeemed_at', 'redeem_code', 'user_id', 'benefit_id'];

    protected function casts(): array
    {
        return [
            'status' => BenefitStatus::class,
            'granted_at' => 'datetime',
            'redeemed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function benefit(): BelongsTo
    {
        return $this->belongsTo(Benefit::class);
    }

    /** DISPONIBLE → CANJEADO. */
    public function redeem(): void
    {
        if ($this->status !== BenefitStatus::DISPONIBLE) {
            throw new LogicException('Solo se pueden canjear beneficios disponibles.');
        }

        $this->forceFill(['status' => BenefitStatus::CANJEADO, 'redeemed_at' => now()])->save();
    }
}
