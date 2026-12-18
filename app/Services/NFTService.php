<?php

namespace App\Services;

use App\Models\Lot;
use App\Models\NFTCertificate;
use App\Models\TokenTransaction;
use App\Models\Exploitation;
use App\Models\Recolte;
use App\Models\Intrant;
use App\Models\MouvementStock;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class NFTService
{
    public function generateCertificateForLot(Lot $lot): NFTCertificate
    {
        return DB::transaction(function () use ($lot) {
            $certificate = NFTCertificate::create([
                'certifiable_type' => Lot::class,
                'certifiable_id' => $lot->id,
                'token_id' => 'AGRO-'.strtoupper(uniqid()),
                'token_uri' => 'ipfs://certificates/'.uniqid().'/metadata.json',
                'metadata' => [],
                'certification_type' => $this->determineCertification($lot),
                'harvest_date' => $lot->created_at->format('Y-m-d'),
                'exploitation_name' => $lot->exploitation->nom,
                'parcelle_code' => $lot->exploitation->parcelles->first()?->code ?? '',
                'total_quantity' => $lot->poids_total_kg,
            ]);

            $earner = $lot->user ?? $lot->exploitation->users()->first();

            if ($earner) {
                TokenTransaction::mint(
                    $earner,
                    10,
                    'Certificat NFT généré pour le lot '.$lot->code
                );
            }

            return $certificate;
        });
    }

    public function verifyCertificate(string $tokenId): ?NFTCertificate
    {
        return NFTCertificate::where('token_id', $tokenId)->first();
    }

    public function getCertificateStats(): array
    {
        $total = NFTCertificate::count();
        $redeemed = NFTCertificate::where('is_redeemed', true)->count();
        $pending = NFTCertificate::where('is_redeemed', false)->count();

        return [
            'total_certificates' => $total,
            'redeemed' => $redeemed,
            'pending_redeem' => $pending,
        ];
    }

    private function determineCertification(Lot $lot): string
    {
        if ($lot->qualite === 'premium' || $lot->qualite === 'bio') {
            return 'biologique';
        }

        if (MouvementStock::where('exploitation_id', $lot->exploitation_id)
            ->whereHas('intrant', fn ($q) => $q->where('categorie', 'engrais'))
            ->exists()) {
            return 'conventionnel';
        }

        return 'standard';
    }

    public function exportCertificateForBlockchain(NFTCertificate $certificate): array
    {
        return [
            'tokenId' => $certificate->token_id,
            'tokenUri' => $certificate->token_uri,
            'metadata' => $certificate->metadata,
            'certificationType' => $certificate->certification_type,
            'harvestDate' => $certificate->harvest_date,
            'exploitationName' => $certificate->exploitation_name,
            'parcelleCode' => $certificate->parcelle_code,
            'totalQuantity' => $certificate->total_quantity,
            'isRedeemed' => $certificate->is_redeemed,
            'redeemedAt' => $certificate->redeemed_at,
            'createdAt' => $certificate->created_at,
        ];
    }
}