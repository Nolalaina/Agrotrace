<?php

namespace App\Services;

use App\Models\Lot;
use App\Models\TokenTransaction;
use App\Models\NFTCertificate;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class TokenService
{
    const REWARD_ORGANIC = 'organic';
    const REWARD_WATER_SAVING = 'water_saving';
    const REWARD_FAIR_LABOR = 'fair_labor';

    public function resume(User $user): array
    {
        $base = TokenTransaction::pourExploitation($user->exploitation_id);

        $byType = $base->groupBy('type')
            ->map(fn ($transactions) => (float) $transactions->sum('amount'));

        return [
            'total_minted' => (float) $base->where('type', 'mint')->sum('amount'),
            'total_transferred' => (float) $base->where('type', 'transfer')->sum('amount'),
            'total_redeemed' => (float) $base->where('type', 'redeem')->sum('amount'),
            'by_type' => $byType->toArray(),
        ];
    }

    public function earnOrganicCertification(User $user, Lot $lot): TokenTransaction
    {
        return DB::transaction(function () use ($user, $lot) {
            $transaction = TokenTransaction::mint($user, 10, 'Certification biologique du lot '.$lot->code);

            NFTCertificate::create([
                'certifiable_type' => Lot::class,
                'certifiable_id' => $lot->id,
                'token_id' => 'AGRO-'.strtoupper(uniqid()),
                'token_uri' => 'ipfs://certificates/'.uniqid(),
                'metadata' => [],
                'certification_type' => 'biologique',
                'harvest_date' => $lot->created_at->format('Y-m-d'),
                'exploitation_name' => $lot->exploitation->nom,
                'parcelle_code' => $lot->exploitation->parcelles->first()?->code ?? '',
                'total_quantity' => $lot->poids_total_kg,
            ]);

            return $transaction;
        });
    }

    public function earnWaterSavingReward(User $user, float $litersSaved): TokenTransaction
    {
        $amount = round($litersSaved / 1000, 2);

        return DB::transaction(function () use ($user, $amount) {
            return TokenTransaction::mint($user, $amount, 'Économie d\'eau : '.$litersSaved.'L sauvegardés');
        });
    }

    public function earnFairLaborReward(User $user, int $hoursVolunteered): TokenTransaction
    {
        $amount = round($hoursVolunteered * 5, 2);

        return DB::transaction(function () use ($user, $amount) {
            return TokenTransaction::mint($user, $amount, 'Heures de travail bénévole : '.$hoursVolunteered.'h');
        });
    }

    public function redeemTokens(User $user, int $lotId, int $amount): NFTCertificate
    {
        return DB::transaction(function () use ($user, $lotId, $amount) {
            $lot = Lot::pourExploitation($user->exploitation_id)->whereKey($lotId)->lockForUpdate()->firstOrFail();

            $certificate = NFTCertificate::where('certifiable_type', Lot::class)
                ->where('certifiable_id', $lot->id)
                ->where('is_redeemed', false)
                ->firstOrFail();

            $certificate->redeem();

            TokenTransaction::redeem($user, $amount, 'Rachat de tokens contre réduction sur lot '.$lot->code);

            return $certificate;
        });
    }

    public function canRedeemTokens(User $user, int $lotId): bool
    {
        $lot = Lot::pourExploitation($user->exploitation_id)->whereKey($lotId)->first();

        if (!$lot || $lot->statut !== Lot::CLOTURE) {
            return false;
        }

        return NFTCertificate::where('certifiable_type', Lot::class)
            ->where('certifiable_id', $lot->id)
            ->where('is_redeemed', false)
            ->exists();
    }
}