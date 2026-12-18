<?php

namespace App\Models;

use App\Models\Concerns\BelongsToExploitation;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOne;

class NFTCertificate extends Model
{
    use BelongsToExploitation, HasFactory;

    protected $table = 'nft_certificates';

    protected $fillable = [
        'token_id',
        'token_uri',
        'metadata',
        'certification_type',
        'harvest_date',
        'exploitation_name',
        'parcelle_code',
        'total_quantity',
        'is_redeemed',
        'redeemed_at',
    ];

    protected $casts = [
        'metadata' => 'array',
        'is_redeemed' => 'boolean',
        'redeemed_at' => 'datetime',
    ];

    public function certifiable(): MorphOne
    {
        return $this->morphOne(
            NFTCertificate::class,
            'certifiable'
        );
    }

    public function isRedeemed(): bool
    {
        return $this->is_redeemed;
    }

    public function redeem(): void
    {
        $this->update([
            'is_redeemed' => true,
            'redeemed_at' => now(),
        ]);
    }
}