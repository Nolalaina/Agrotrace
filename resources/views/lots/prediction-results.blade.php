@extends('layouts.app')
@section('titre', 'Prédictions IA - Lot {{ $lot->code }}')
@section('contenu')

<div class="page-head">
    <div>
        <h1 class="display-5"><x-icon name="trending-up" class="display-6" /> Prédictions Machine Learning</h1>
        <p class="lead text-muted">Analyse IA de votre lot pour une meilleure prise de décision</p>
    </div>
    <div class="actions">
        <a href="{{ route('lots.show', $lot) }}" class="btn btn-secondary"><x-icon name="chevron-left" /> Retour au lot</a>
    </div>
</div>

@if (session('prediction_error'))
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <x-icon name="alert" /> {{ session('prediction_error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if (Auth::check())
    @php
        $predService = new App\Services\PredictionService();
    @endphp

    @php
        $quantityPred = $predService->predictHarvestQuantity($lot->id);
        $revenuePred = $predService->predictPotentialRevenue($lot->id);
        $stockRisk = $predService->predictStockRisk($lot->id);
        $qualityPred = $predService->predictLotQuality($lot->id);
        $decisionPred = $predService->predictManagementDecision($lot->id);
    @endphp

    <!-- Cartes de prédiction en grille -->
    <div class="grid desktop:grid-5 tablet:grid-3 gap-4 mb-6">
        
        <!-- Quantité -->
        <div class="card panel-rounded p-4 h-100" style="background: #1e293b; border: 1px solid #334155;">
            <div class="panel-head" style="background: #0f172a; color: #f1f5f9; padding: 12px 16px; border-bottom: 1px solid #334155;">
                <h3 class="mb-0"><x-icon name="basket" class="me-2" /> Quantité de récolte</h3>
            </div>
            <div class="panel-body">
                <p class="text-muted small">Basé sur caractéristiques du lot</p>
                <h3 class="display-5 mt-3 text-primary fw-bold">{{ number_format($quantityPred['predicted_quantity'], 0) }} kg</h3>
                <p class="text-muted small">Base : {{ number_format($quantityPred['base_quantity'], 0) }} kg</p>
                <div class="progress progress-sm mt-3" style="height: 8px;">
                    <div class="progress-bar bg-primary" role="progressbar" style="width: {{ $quantityPred['confidence'] }}%"></div>
                </div>
                <small class="text-muted">Confiance : {{ $quantityPred['confidence'] }}%</small>
            </div>
        </div>

        <!-- Revenus -->
        <div class="card panel-rounded p-4 h-100" style="background: #1e293b; border: 1px solid #334155;">
            <div class="panel-head" style="background: #0f172a; color: #f1f5f9; padding: 12px 16px; border-bottom: 1px solid #334155;">
                <h3 class="mb-0"><x-icon name="dollar-sign" class="me-2" /> Revenus potentiels</h3>
            </div>
            <div class="panel-body">
                <p class="text-muted small">Prix marché : 2,50 €/kg avec ajustements</p>
                <h3 class="display-5 mt-3 text-success fw-bold">{{ number_format($revenuePred['predicted_revenue'], 2) }} €</h3>
                <p class="text-muted small">Prix/kg : {{ number_format($revenuePred['adjusted_price_per_kg'], 2) }} €</p>
            </div>
        </div>

        <!-- Risque stock -->
        <div class="card panel-rounded p-4 h-100" style="background: #1e293b; border: 1px solid #334155;">
            <div class="panel-head" style="background: #0f172a; color: #f1f5f9; padding: 12px 16px; border-bottom: 1px solid #334155;">
                <h3 class="mb-0"><x-icon name="alert-octagon" class="me-2" /> Risque stock</h3>
            </div>
            <div class="panel-body">
                <div class="alert alert-{{ $stockRisk['risk_level'] === 'critique' ? 'danger' : ($stockRisk['risk_level'] === 'élevée' ? 'warning' : 'info') }} alert-dismissible">
                    <strong>Niveau :</strong> {{ ucfirst($stockRisk['risk_level']) }}<br>
                    <strong>Jours restants :</strong> {{ $stockRisk['days_estimated'] }} jour(s)<br>
                    <strong>Recommandation :</strong> {{ $stockRisk['recommendation'] }}
                </div>
            </div>
        </div>

        <!-- Qualité -->
        <div class="card panel-rounded p-4 h-100" style="background: #1e293b; border: 1px solid #334155;">
            <div class="panel-head" style="background: #0f172a; color: #f1f5f9; padding: 12px 16px; border-bottom: 1px solid #334155;">
                <h3 class="mb-0"><x-icon name="trophy" class="me-2" /> Qualité du lot</h3>
            </div>
            <div class="panel-body">
                <div class="alert alert-{{ $qualityPred['predicted_quality'] === 'Premium' ? 'success' : ($qualityPred['predicted_quality'] === 'Standard' ? 'info' : 'danger') }} mb-3">
                    <h6 class="alert-heading">Qualité : {{ $qualityPred['predicted_quality'] }} <small>({{ $qualityPred['quality_score'] }}/100)</small></h6>
                    <p class="text-muted small mb-0">Facteurs : {{ implode(', ', $qualityPred['factors']) }}</p>
                </div>
            </div>
        </div>

        <!-- Décision -->
        <div class="card panel-rounded p-4 h-100" style="background: #1e293b; border: 1px solid #334155;">
            <div class="panel-head" style="background: #0f172a; color: #f1f5f9; padding: 12px 16px; border-bottom: 1px solid #334155;">
                <h3 class="mb-0"><x-icon name="clipboard-check" class="me-2" /> Recommandation</h3>
            </div>
            <div class="panel-body">
                <div class="alert alert-{{ $decisionPred['decision_recommandee'] === 'vendre_urgence_prémium' ? 'danger' : ($decisionPred['decision_recommandee'] === 'garder_puis_vendre_premium' ? 'success' : 'warning') }}">
                    <h6 class="alert-heading">{{ ucfirst(str_replace('_', ' ', $decisionPred['decision_recommandee'])) }}</h6>
                    <p class="alert-text">{{ $decisionPred['action_details'] }}</p>
                </div>
                <div class="mt-3">
                    <small class="text-muted">
                        <strong>Score global :</strong> {{ $decisionPred['score_global'] }}<br>
                        <strong>Revenus :</strong> {{ number_format($decisionPred['revenue_prevus_eur'], 2) }} €<br>
                        <strong>Quantité :</strong> {{ number_format($decisionPred['quantite_prevue_kg'], 0) }} kg
                    </small>
                </div>
            </div>
        </div>

    </div>

    <!-- Section détails -->
    <section class="py-4" style="background: #0f172a; border-top: 1px solid #334155;">
        <div class="container-fluid">
            <div class="row">
                <div class="col-md-6">
                    <h5 class="mb-3">Informations du lot</h5>
                    <p class="text-muted"><strong>Code :</strong> {{ $lot->code }}</p>
                    <p class="text-muted"><strong>Superficie :</strong> {{ optional($lot->exploitation->parcelles->first())->superficie_ha ?? 'N/A' }} ha</p>
                    <p class="text-muted"><strong>Statut :</strong> {{ ucfirst($lot->statut) }}</p>
                    <p class="text-muted"><strong>Qualité :</strong> {{ $lot->qualite ?? 'Non définie' }}</p>
                </div>
                <div class="col-md-6">
                    <h5 class="mb-3">Métriques IA</h5>
                    <p class="text-muted"><strong>Prédiction IA :</strong> {{ number_format($quantityPred['predicted_quantity'], 0) }} kg</p>
                    <p class="text-muted"><strong>Qualité prédite :</strong> {{ $qualityPred['predicted_quality'] }}</p>
                    <p class="text-muted"><strong>Risque stock :</strong> {{ $stockRisk['risk_level'] }}</p>
                    <p class="text-muted"><strong>Décision IA :</strong> {{ ucfirst(str_replace('_', ' ', $decisionPred['decision_recommandee'])) }}</p>
                </div>
            </div>
        </div>
    </section>
@else
    <div class="alert alert-info">
        <x-icon name="alert" class="me-2" /> Connectez-vous pour accéder aux prédictions IA.
    </div>
@endif

@endsection