<?php

namespace App\Models;

use App\Models\Concerns\BelongsToExploitation;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class TokenTransaction extends Model
{
    use BelongsToExploitation, HasFactory;

    protected $fillable = [
        'type',
        'amount',
        'description',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
    ];

    public function earner(): MorphTo
    {
        return $this->morphTo();
    }

    public static function mint($earner, $amount, $description = ''): TokenTransaction
    {
        return self::create([
            'earner_type' => $earner::class,
            'earner_id' => $earner->id,
            'type' => 'mint',
            'amount' => $amount,
            'description' => $description,
        ]);
    }

    public static function transfer($from, $to, $amount, $description = ''): TokenTransaction
    {
        $fromClass = $from?->class ?? null;
        $fromId = $from?->id ?? null;

        $toClass = $to?->class ?? null;
        $toId = $to?->id ?? null;

        $transaction = self::create([
            'earner_type' => $fromClass,
            'earner_id' => $fromId,
            'type' => 'transfer',
            'amount' => $amount,
            'description' => $description,
        ]);

        // Create reverse transaction for the receiver
        self::create([
            'earner_type' => $toClass,
            'earner_id' => $toId,
            'type' => 'transfer',
            'amount' => $amount,
            'description' => $description . ' (received)',
        ]);

        return $transaction;
    }

    public static function redeem($earner, $amount, $description = ''): TokenTransaction
    {
        $earnerClass = $earner::class;

        return self::create([
            'earner_type' => $earnerClass,
            'earner_id' => $earner->id,
            'type' => 'redeem',
            'amount' => $amount,
            'description' => $description,
        ]);
    }
}