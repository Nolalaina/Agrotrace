<?php

namespace App\Services;

use App\Models\Campagne;
use App\Models\Exploitation;
use App\Models\Intrant;
use App\Models\Lot;
use App\Models\TransactionFinanciere;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class PredictionService
{
    const CACHE_KEY_PREFIX = 'agrotrace.prediction.';

    const CACHE_TTL = 3600; // 1 heure

    /**
     * Prédire la quantité de récolte pour un lot donné.
     */
    public function predictHarvestQuantity(int $lotId): array
    {
        $lot = Lot::where('exploitation_id', Auth::user()->exploitation_id)
            ->whereKey($lotId)
            ->firstOrFail();

        $cacheKey = self::CACHE_KEY_PREFIX.$lot->exploitation_id.'.'.$lotId;

        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($lot) {
            return $this->calculatePrediction($lot);
        });
    }

    /**
     * Prédire le revenu potentiel d'un lot vendu.
     */
    public function predictPotentialRevenue(int $lotId): array
    {
        $lot = Lot::where('exploitation_id', Auth::user()->exploitation_id)
            ->whereKey($lotId)
            ->firstOrFail();

        $cacheKey = self::CACHE_KEY_PREFIX.$lot->exploitation_id.'.revenue_'.$lotId;

        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($lot) {
            $basePricePerKg = 9000;
            $quantityPrediction = $this->calculatePrediction($lot)['predicted_quantity'];

            $seasonalFactor = $this->getSeasonalFactor($lot);
            $qualityFactor = $lot->qualite === 'premium' ? 1.3 : ($lot->qualite === 'standard' ? 1.0 : 0.8);

            $adjustedPrice = $basePricePerKg * $seasonalFactor * $qualityFactor;
            $predictedRevenue = $quantityPrediction * $adjustedPrice;

            return [
                'predicted_quantity' => $quantityPrediction,
                'base_price_per_kg' => $basePricePerKg,
                'seasonal_factor' => $seasonalFactor,
                'quality_factor' => $qualityFactor,
                'adjusted_price_per_kg' => number_format($adjustedPrice, 2, ',', ' '),
                'predicted_revenue' => number_format($predictedRevenue, 2, ',', ' '),
                'predicted_revenue_mga' => round($predictedRevenue, 2),
                'currency' => 'MGA',
            ];
        });
    }

    /**
     * Prédire si un lot risque d'être en stock insuffisant.
     */
    public function predictStockRisk(int $lotId): array
    {
        $lot = Lot::where('exploitation_id', Auth::user()->exploitation_id)
            ->whereKey($lotId)
            ->firstOrFail();

        $currentStock = $lot->poids_total_kg;
        $averageDailyOutgoings = 0;

        $daysRemaining = $averageDailyOutgoings > 0
            ? ($currentStock / $averageDailyOutgoings)
            : 999;

        $riskLevel = 'faible';
        if ($daysRemaining < 3) {
            $riskLevel = 'critique';
        } elseif ($daysRemaining < 7) {
            $riskLevel = 'élevée';
        } elseif ($daysRemaining < 15) {
            $riskLevel = 'modérée';
        }

        $recommendation = 'Stock suffisant';
        if ($riskLevel === 'critique') {
            $recommendation = 'Commander des intrants immédiatement';
        } elseif ($riskLevel === 'élevée') {
            $recommendation = 'Planifier approvisionnement dans les 3 jours';
        } elseif ($riskLevel === 'modérée') {
            $recommendation = 'Surveiller de près';
        }

        return [
            'current_stock_kg' => $currentStock,
            'avg_daily_outgoings' => round($averageDailyOutgoings, 2),
            'days_estimated' => round($daysRemaining, 1),
            'risk_level' => $riskLevel,
            'recommendation' => $recommendation,
        ];
    }

    /**
     * Prédire le meilleur moment pour vendre un lot.
     */
    public function predictOptimalSaleTime(int $lotId): array
    {
        $lot = Lot::where('exploitation_id', Auth::user()->exploitation_id)
            ->whereKey($lotId)
            ->firstOrFail();

        // Vérifier si le lot est déjà vendu
        if ($lot->vente()->exists()) {
            return [
                'status' => 'déjà_vendu',
                'message' => 'Ce lot a déjà été vendu.',
            ];
        }

        // Analyser les ventes passées de la même exploitation
        $historicalSales = TransactionFinanciere::pourExploitation($lot->exploitation_id)
            ->where('type', TransactionFinanciere::RECETTE)
            ->whereDate('date_transaction', '!=', null)
            ->get();

        $optimalPeriod = $this->analyzeSalesPattern($historicalSales);

        return [
            'lot_id' => $lotId,
            'lot_code' => $lot->code,
            'current_status' => $lot->statut,
            'harvest_date' => $lot->created_at->format('Y-m-d'),
            'predicted_optimal_window' => $optimalPeriod,
            'recommended_action' => $this->getSaleRecommendation($optimalPeriod),
        ];
    }

    /**
     * Prédire la qualité finale d'un lot en cours.
     */
    public function predictLotQuality(int $lotId): array
    {
        $lot = Lot::where('exploitation_id', Auth::user()->exploitation_id)
            ->whereKey($lotId)
            ->firstOrFail();

        // Facteurs influençant la qualité
        $qualityFactors = [];

        // 1. Type de variété
        $varietyQuality = $this->getVarietyQualityFactor($lot->recoltes->first()?->campagne?->parcelle?->variete);
        $qualityFactors['variety'] = $varietyQuality;

        // 2. Mois de récolte (saisonnalité)
        $month = $lot->created_at->month;
        $monthQuality = 'variable';
        if ($month >= 6 && $month <= 8) {
            $monthQuality = 'excellente'; // Été - bonne exposition soleil
        } elseif ($month >= 3 && $month <= 5) {
            $monthQuality = 'bonne';       // Printemps
        } elseif ($month >= 9 && $month <= 11) {
            $monthQuality = 'moyenne';     // Automne
        }

        $qualityFactors['season'] = $monthQuality;

        // 3. Stocks d'intrants disponibles
        $inputStock = Intrant::where('exploitation_id', $lot->exploitation_id)
            ->where('quantite_disponible', '>', 0)
            ->count();
        $qualityFactors['input_stock'] = $inputStock > 0 ? 'disponible' : 'juste';

        // 4. Nombre de campagnes précédentes
        $campaignCount = Campagne::where('exploitation_id', $lot->exploitation_id)->count();
        $qualityFactors['campaign_experience'] = $campaignCount > 3 ? 'experte' : ($campaignCount > 0 ? 'intermédiaire' : 'débutant');

        // Calcul de la qualité prédite
        $qualityScore = 0;
        foreach ($qualityFactors as $factor) {
            if ($factor === 'excellente') {
                $qualityScore += 25;
            } elseif ($factor === 'bonne') {
                $qualityScore += 20;
            } elseif ($factor === 'disponible') {
                $qualityScore += 15;
            } elseif ($factor === 'experte') {
                $qualityScore += 15;
            } elseif ($factor === 'intermédiaire') {
                $qualityScore += 10;
            } elseif ($factor === 'moyenne') {
                $qualityScore += 10;
            } else {
                $qualityScore += 5;
            }
        }

        $predictedQuality = 'Inconnue';
        if ($qualityScore >= 80) {
            $predictedQuality = 'Premium';
        } elseif ($qualityScore >= 60) {
            $predictedQuality = 'Standard';
        } elseif ($qualityScore >= 40) {
            $predictedQuality = 'Basse';
        }

        $recommendations = [];
        if ($predictedQuality === 'Premium') {
            $recommendations[] = 'Peut viser les marchés haut de gamme';
            $recommendations[] = 'Certification bio possible';
            $recommendations[] = 'NFT qualité premium recommandé';
        } elseif ($predictedQuality === 'Standard') {
            $recommendations[] = 'Vente classique OK';
            $recommendations[] = 'Pas de certification spéciale';
        } else {
            $recommendations[] = 'Vente sur marché local';
            $recommendations[] = 'Utilisation transformation';
            if ($qualityFactors['input_stock'] === 'juste') {
                $recommendations[] = 'Réapprovisionner intrants avant prochaine campagne';
            }
        }

        return [
            'lot_id' => $lotId,
            'lot_code' => $lot->code,
            'predicted_quality' => $predictedQuality,
            'quality_score' => $qualityScore,
            'max_possible_score' => 100,
            'factors' => $qualityFactors,
            'recommendations' => $recommendations,
        ];
    }

    /**
     * Prédiction multi-critères pour décision de gestion.
     */
    public function predictManagementDecision(int $lotId): array
    {
        $lot = Lot::where('exploitation_id', Auth::user()->exploitation_id)
            ->whereKey($lotId)
            ->firstOrFail();

        $quantityPred = $this->calculatePrediction($lot);
        $revenuePred = $this->predictPotentialRevenue($lotId);
        $stockRisk = $this->predictStockRisk($lotId);
        $qualityPred = $this->predictLotQuality($lotId);

        // Décision recommandée
        $decision = 'garder_encore_optimiser';
        $decisionDetails = 'Continuer l\'observation et l\'optimisation';

        if ($stockRisk['risk_level'] === 'critique' && $qualityPred['predicted_quality'] === 'Premium') {
            $decision = 'vendre_urgence_prémium';
            $decisionDetails = 'Vendre immédiatement - qualité premium limitée';
        } elseif ($qualityPred['predicted_quality'] === 'Premium' &&
            $revenuePred['predicted_revenue_mga'] > 4500000) {
            $decision = 'garder_puis_vendre_premium';
            $decisionDetails = 'Attendre la période optimale pour prix premium';
        } elseif ($stockRisk['risk_level'] === 'élevée') {
            $decision = 'vendre_rapidement';
            $decisionDetails = 'Réduire la perte - stock en risque';
        } elseif ($qualityPred['predicted_quality'] === 'Basse') {
            $decision = 'vendre_au_marché_local';
            $decisionDetails = 'Vente rapide réduite';
        }

        return [
            'lot_id' => $lotId,
            'lot_code' => $lot->code,
            'decision_recommandee' => $decision,
            'quantite_prevue_kg' => number_format($quantityPred['predicted_quantity'], 0),
            'revenue_prevus_mga' => $revenuePred['predicted_revenue'],
            'niveau_risque_stock' => $stockRisk['risk_level'],
            'qualite_prevue' => $qualityPred['predicted_quality'],
            'score_global' => $this->calculateScoreGlobal(
                $quantityPred, $qualityPred, $stockRisk
            ),
            'action_details' => $decisionDetails,
        ];
    }

    /**
     * Calculer la prédiction de quantité pour un lot.
     */
    private function calculatePrediction(Lot $lot): array
    {
        $baseQuantity = $lot->poids_total_kg;

        // Ajustement saisonnier
        $seasonalAdjustment = 1.0;
        $month = $lot->created_at->month;
        if ($month >= 1 && $month <= 3) {
            $seasonalAdjustment = 0.8;   // Hiver - faible
        } elseif ($month >= 4 && $month <= 5) {
            $seasonalAdjustment = 0.9;   // Printemps - modéré
        } elseif ($month >= 6 && $month <= 8) {
            $seasonalAdjustment = 1.2;   // Été - optimal
        } elseif ($month >= 9 && $month <= 11) {
            $seasonalAdjustment = 1.0;   // Automne - bon
        } elseif ($month == 12) {
            $seasonalAdjustment = 0.7;   // Début d'hiver
        }

        // Facteur variétal (par défaut 1.0, à compléter avec vraie variété)
        $varietalFactor = 1.0;

        $predictedQuantity = $baseQuantity * $seasonalAdjustment * $varietalFactor;

        return [
            'base_quantity' => $baseQuantity,
            'seasonal_adjustment' => $seasonalAdjustment,
            'predicted_quantity' => max(0, round($predictedQuantity, 2)),
            'confidence' => $this->calculateConfidence($lot),
        ];
    }

    /**
     * Calculer le niveau de confiance de la prédiction.
     *
     * @return string
     */
    private function calculateConfidence(Lot $lot): int
    {
        $confidence = 50; // De base

        // Plus il y a de données historiques, plus la confiance est élevée
        $historicalLots = Lot::where('exploitation_id', $lot->exploitation_id)
            ->where('statut', 'vendu')
            ->count();

        if ($historicalLots > 10) {
            $confidence += 20;
        }
        if ($historicalLots > 25) {
            $confidence += 15;
        }
        if ($historicalLots > 50) {
            $confidence += 10;
        }

        // Le lot est clôturé augmente la confiance
        if ($lot->statut === 'cloture') {
            $confidence += 15;
        }

        return min(100, max(0, $confidence));
    }

    /**
     * Obtenir le facteur saisonnier.
     */
    private function getSeasonalFactor(Lot $lot): float
    {
        $month = $lot->created_at->month;
        if ($month >= 6 && $month <= 8) {
            return 1.1; // Été
        } elseif ($month >= 3 && $month <= 5) {
            return 1.0; // Printemps
        } else {
            return 0.9; // Autres saisons
        }
    }

    /**
     * Obtenir le facteur de qualité variétal.
     */
    private function getVarietyQualityFactor(?string $variete): string
    {
        $varietesPremium = ['Mauritius', 'Tai So', 'Wai Chee'];
        $varietesStandard = ['Kwai Mai Pink', 'Salathiel'];

        if (in_array($variete, $varietesPremium)) {
            return 'excellente';
        }
        if (in_array($variete, $varietesStandard)) {
            return 'standard';
        }

        return 'moyenne';
    }

    /**
     * Analyser le pattern de ventes historiques.
     *
     * @param  Collection  $sales
     */
    private function analyzeSalesPattern($sales): string
    {
        if ($sales->isEmpty()) {
            return 'aucune_donnée';
        }

        $months = $sales->pluck('date_transaction')->map(function ($d) {
            return Carbon::parse($d)->month;
        });

        $mostCommonMonth = $months->first(); // Simplifié : premier mois trouvé

        $optimalPeriod = 'aucune_donnée';
        if ($mostCommonMonth) {
            $m = $mostCommonMonth;
            if ($m >= 6 && $m <= 8) {
                $optimalPeriod = 'saison_été';
            } elseif ($m >= 3 && $m <= 5) {
                $optimalPeriod = 'saison_printemps';
            } else {
                $optimalPeriod = 'saison_automne';
            }
        }

        return $optimalPeriod;
    }

    /**
     * Obtenir la recommandation de stock.
     */
    private function getStockRecommendation(string $riskLevel): string
    {
        return match ($riskLevel) {
            'critique' => 'Commander des intrants immédiatement',
            'élevée' => 'Planifier approvisionnement dans les 3 jours',
            'modérée' => 'Surveiller de près',
            'faible' => 'Stock suffisant',
        };
    }

    /**
     * Obtenir la recommandation de vente.
     */
    private function getSaleRecommendation(string $optimalPeriod): string
    {
        return match ($optimalPeriod) {
            'saison_été' => 'Vendre en juin-juillet pour prix maximum',
            'saison_printemps' => 'Vendre en mai-juin',
            'saison_automne' => 'Vendre en octobre-novembre',
            default => 'Consulter tendances historiques',
        };
    }

    /**
     * Obtenir les détails de la décision.
     */
    private function getDecisionDetails(string $decision): string
    {
        $details = match ($decision) {
            'vendre_urgence_prémium' => 'Vendre immédiatement - qualité premium limitée',
            'garder_puis_vendre_premium' => 'Attendre la période optimale pour prix premium',
            'vendre_rapidement' => 'Réduire la perte - stock en risque',
            'vendre_au_marché_local' => 'Vente rapide réduite',
            default => 'Continuer l\'observation et l\'optimisation',
        };

        return $details;
    }

    /**
     * Calculer le score global pour la décision.
     */
    private function calculateScoreGlobal(array $quantityPred, array $qualityPred, array $stockRisk): int
    {
        $qualityScore = (int) ($qualityPred['quality_score'] ?? 0);
        $confidenceScore = (int) ($quantityPred['confidence'] ?? 50);

        $stockScore = match ($stockRisk['risk_level']) {
            'faible' => 100,
            'modérée' => 70,
            'élevée' => 40,
            'critique' => 10,
            default => 50,
        };

        return (int) round(($qualityScore * 0.45) + ($confidenceScore * 0.35) + ($stockScore * 0.20));
    }
}
