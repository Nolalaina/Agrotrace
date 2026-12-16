<?php

namespace App\Http\Controllers;

use App\Services\TokenService;
use App\Models\Lot;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TokenController extends Controller
{
    protected TokenService $tokenService;

    public function __construct(TokenService $tokenService)
    {
        $this->tokenService = $tokenService;
    }

    public function resume(): \Illuminate\Http\JsonResponse
    {
        $user = Auth::user();
        $resume = $this->tokenService->resume($user);

        return response()->json($resume);
    }

    public function earnOrganic(Lot $lot): \Illuminate\Http\JsonResponse
    {
        if ($lot->statut !== Lot::CLOTURE) {
            return response()->json(['error' => 'Le lot doit être clôturé'], 400);
        }

        $transaction = $this->tokenService->earnOrganicCertification(Auth::user(), $lot);

        return response()->json([
            'message' => 'Tokens de certification biologique gagnés',
            'transaction' => $transaction,
            'total' => $this->tokenService->resume(Auth::user())['total_minted'],
        ]);
    }

    public function earnWater(Request $request, Lot $lot): \Illuminate\Http\JsonResponse
    {
        $litersSaved = $request->input('liters_saved', 0);

        $transaction = $this->tokenService->earnWaterSavingReward(Auth::user(), (float) $litersSaved);

        return response()->json([
            'message' => 'Récompense économie d\'eau',
            'amount' => $transaction->amount,
            'description' => $transaction->description,
        ]);
    }

    public function earnLabor(Request $request, Lot $lot): \Illuminate\Http\JsonResponse
    {
        $hours = $request->input('hours', 0);

        $transaction = $this->tokenService->earnFairLaborReward(Auth::user(), (int) $hours);

        return response()->json([
            'message' => 'Récompense travail bénévole',
            'amount' => $transaction->amount,
            'description' => $transaction->description,
        ]);
    }

    public function redeem(Lot $lot): \Illuminate\Http\JsonResponse
    {
        if (! $this->tokenService->canRedeemTokens(Auth::user(), $lot->id)) {
            return response()->json(['error' => 'Impossible de redemption'], 400);
        }

        $certificate = $this->tokenService->redeemTokens(Auth::user(), $lot->id, 10);

        return response()->json([
            'message' => 'Tokens redeemés avec succès',
            'certificate' => $certificate,
        ]);
    }

    public function canRedeem(Lot $lot): \Illuminate\Http\JsonResponse
    {
        $can = $this->tokenService->canRedeemTokens(Auth::user(), $lot->id);

        return response()->json([
            'can_redeem' => $can,
            'message' => $can ? 'Vous pouvez redeem des tokens' : 'Lot non clôturé ou déjà redeemé',
        ]);
    }
}