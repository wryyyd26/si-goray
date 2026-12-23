<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GateIdentityVerification extends Model
{
    use HasUuids;

    public const PENDING = 'PENDING';
    public const VERIFIED = 'VERIFIED';
    public const REJECTED = 'REJECTED';
    public const DEFERRED = 'DEFERRED';
    public const EXPIRED = 'EXPIRED';

    protected $table = 'gate_identity_verifications';

    protected $keyType = 'string';

    public $incrementing = false;

    // Atribut sesi hanya boleh ditetapkan oleh service backend.
    protected $guarded = ['*'];

    protected $hidden = ['auth_token_id'];

    protected function casts(): array
    {
        return [
            'attempt_count' => 'integer',
            'expires_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    public function qrTicket(): BelongsTo
    {
        return $this->belongsTo(QrTicket::class, 'qr_ticket_id');
    }

    public function identity(): BelongsTo
    {
        return $this->belongsTo(Identity::class, 'identity_id');
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(PetugasGerbang::class, 'petugas_id');
    }

    public function accessLog(): BelongsTo
    {
        return $this->belongsTo(AccessLog::class, 'access_log_id');
    }
}
