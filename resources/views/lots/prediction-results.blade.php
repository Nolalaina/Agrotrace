@extends('layouts.app')
@section('titre', 'Prédictions — '.$lot->code)
@section('contenu')
<div class="page-head">
    <div>
        <h1>Prédictions du lot {{ $lot->code }}</h1>
        <p class="lead">Analyse locale basée sur le poids, la qualité, la saisonnalité et les données disponibles.</p>
    </div>
    <div class="actions">
        <a href="{{ route('lots.show', $lot) }}" class="btn btn-secondary"><x-icon name="chevron-left" /> Retour au lot</a>
    </div>
</div>

<section class="prediction-grid">
    <article class="panel prediction-card">
        <div class="panel-head"><h3>Quantité prévue</h3></div>
        <div class="panel-body">
            <strong class="prediction-value">{{ number_format((float) $quantityPred['predicted_quantity'], 2, ',', ' ') }} kg</strong>
            <p>Quantité de base : {{ number_format((float) $quantityPred['base_quantity'], 2, ',', ' ') }} kg</p>
            <div class="prediction-progress"><span style="width: {{ (int) $quantityPred['confidence'] }}%"></span></div>
            <span class="prediction-meta">Confiance : {{ (int) $quantityPred['confidence'] }} %</span>
        </div>
    </article>

    <article class="panel prediction-card">
        <div class="panel-head"><h3>Revenus potentiels</h3></div>
        <div class="panel-body">
            <strong class="prediction-value">{{ $revenuePred['predicted_revenue'] }} Ariary</strong>
            <p>Prix ajusté : {{ $revenuePred['adjusted_price_per_kg'] }} Ariary/kg</p>
            <span class="prediction-meta">Estimation heuristique en Ariary</span>
        </div>
    </article>

    <article class="panel prediction-card">
        <div class="panel-head"><h3>Risque de stock</h3></div>
        <div class="panel-body">
            <span class="badge {{ $stockRisk['risk_level'] === 'critique' ? 'danger' : ($stockRisk['risk_level'] === 'élevée' ? 'warning' : 'info') }}">
                {{ ucfirst($stockRisk['risk_level']) }}
            </span>
            <p>{{ $stockRisk['recommendation'] }}</p>
            <span class="prediction-meta">Durée estimée : {{ $stockRisk['days_estimated'] }} jours</span>
        </div>
    </article>

    <article class="panel prediction-card">
        <div class="panel-head"><h3>Qualité prédite</h3></div>
        <div class="panel-body">
            <strong class="prediction-value">{{ $qualityPred['predicted_quality'] }}</strong>
            <p>Score : {{ $qualityPred['quality_score'] }}/100</p>
            <span class="prediction-meta">{{ implode(' · ', array_values($qualityPred['factors'])) }}</span>
        </div>
    </article>
</section>

<section class="panel prediction-decision">
    <div class="panel-head"><h3>Décision recommandée</h3></div>
    <div class="panel-body">
        <div class="prediction-decision-title">{{ ucfirst(str_replace('_', ' ', $decisionPred['decision_recommandee'])) }}</div>
        <p>{{ $decisionPred['action_details'] }}</p>
        <div class="prediction-decision-details">
            <span><small>Score global</small><strong>{{ $decisionPred['score_global'] }}/100</strong></span>
            <span><small>Risque</small><strong>{{ ucfirst($decisionPred['niveau_risque_stock']) }}</strong></span>
            <span><small>Qualité</small><strong>{{ $decisionPred['qualite_prevue'] }}</strong></span>
        </div>
    </div>
</section>
@endsection