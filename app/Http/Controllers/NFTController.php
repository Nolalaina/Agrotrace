<?php

namespace App\Http\Controllers;

use App\Services\NFTService;
use App\Models\NFTCertificate;
use App\Models\Lot;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NFTController extends Controller
{
    protected NFTService $nftService;

    public function __construct(NFTService $nftService)
    {
        $this->nftService = $nftService;
    }

    public function generate(Lot $lot): \Illuminate\Http\JsonResponse
    {
        $certificate = $this->nftService->generateCertificateForLot($lot);

        return response()->json([
            'message' => 'Certificat NFT généré',
            'certificate' => $certificate,
            'token_uri' => $certificate->token_uri,
        ]);
    }

    public function verify(string $tokenId): \Illuminate\Http\JsonResponse
    {
        $certificate = $this->nftService->verifyCertificate($tokenId);

        if (!$certificate) {
            return response()->json(['error' => 'Certificat non trouvé'], 404);
        }

        return response()->json([
            'certificate' => $certificate,
            'is_valid' => true,
            'is_redeemed' => $certificate->is_redeemed,
        ]);
    }

    public function stats(): \Illuminate\Http\JsonResponse
    {
        $stats = $this->nftService->getCertificateStats();

        return response()->json($stats);
    }
}