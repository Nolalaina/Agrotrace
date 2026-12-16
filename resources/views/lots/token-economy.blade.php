@extends('layouts.app')
@section('titre', 'Économie de tokens - Lot {{ $lot->code }}')
@section('contenu')

<div class="page-head">
    <div>
        <h1 class="display-5"><x-icon name="token" class="display-6" /> Économie de tokens</h1>
        <p class="lead text-muted">Gagnez des tokens pour vos pratiques agricoles durables</p>
    </div>
    <div class="actions">
        <a href="{{ route('lots.show', $lot) }}" class="btn btn-secondary"><x-icon name="chevron-left" /> Retour au lot</a>
    </div>
</div>

@if (Auth::check())
    @php
        $tokenService = new App\Services\TokenService();
    @endphp

    @php
        $resume = $tokenService->resume(Auth::user());
        $totalMinted = $resume['total_minted'];
        $totalRedeemed = $resume['total_redeemed'];
    @endphp

    <!-- Statistiques des tokens en grille -->
    <div class="grid desktop:grid-4 tablet:grid-2 gap-4 mb-6">
        
        <!-- Tokens gagnés -->
        <div class="card panel-rounded p-4" style="background: #1e293b; border: 1px solid #334155;">
            <div class="d-flex justify-between align-items-start">
                <div>
                    <h3 class="mb-1 text-primary">Tokens gagnés</h3>
                    <p class="text-muted small">Total minté</p>
                </div>
                <div class="text-end">
                    <h3 class="display-5 fw-bold text-primary">{{ number_format($totalMinted, 0) }}</h3>
                    <p class="text-muted tiny">tokens</p>
                </div>
            </div>
        </div>

        <!-- Tokens redeemés -->
        <div class="card panel-rounded p-4" style="background: #1e293b; border: 1px solid #334155;">
            <div class="d-flex justify-between align-items-start">
                <div>
                    <h3 class="mb-1 text-secondary">Tokens redeemés</h3>
                    <p class="text-muted small">Total échangé</p>
                </div>
                <div class="text-end">
                    <h3 class="display-5 fw-bold text-secondary">{{ number_format($totalRedeemed, 0) }}</h3>
                    <p class="text-muted tiny">tokens</p>
                </div>
            </div>
        </div>

        <!-- Tokens disponibles -->
        <div class="card panel-rounded p-4" style="background: #1e293b; border: 1px solid #334155;">
            <div class="d-flex justify-between align-items-start">
                <div>
                    <h3 class="mb-1 text-success">Disponibles</h3>
                    <p class="text-muted small">Restant pour redeem</p>
                </div>
                <div class="text-end">
                    <h3 class="display-5 fw-bold text-success">{{ number_format($totalMinted - $totalRedeemed, 0) }}</h3>
                    <p class="text-muted tiny">tokens</p>
                </div>
            </div>
        </div>

    </div>

    <!-- Méthodes d'obtention de tokens -->
    <section class="py-4" style="background: #0f172a; border: 1px solid #334155;">
        <div class="container-fluid">
            <h4 class="mb-3"><x-icon name="gift" class="me-2 text-success" /> Gagnez des tokens</h4>
            <p class="text-muted small mb-4">Obtenez des tokens pour vos pratiques agricoles durables :</p>
            
            <div class="row g-3">
                <div class="col-md-6 col-lg-4">
                    <div class="card panel-rounded p-3 hover:shadow-xl transition-all duration-300" style="background: #1e293b; border: 1px solid #334155; cursor: pointer;" 
                         onclick="window.location.href='{{ route('lots.earn.organic', $lot) }}'"
                         style="transition: all 0.2s ease;">
                        <div class="text-primary mb-3"><x-icon name="leaf" style="font-size: 1.75rem;" /></div>
                        <h5 class="card-title">Certification biologique</h5>
                        <p class="text-muted small">+10 tokens</p>
                        <p class="text-success small">Pour lots clôturés</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4">
                    <div class="card panel-rounded p-3 hover:shadow-xl transition-all duration-300" style="background: #1e293b; border: 1px solid #334155; cursor: pointer;" 
                         onclick="window.location.href='{{ route('lots.earn.water', $lot) }}'"
                         style="transition: all 0.2s ease;">
                        <div class="text-info mb-3"><x-icon name="droplet" style="font-size: 1.75rem;" /></div>
                        <h5 class="card-title">Économie d'eau</h5>
                        <p class="text-muted small">Basé sur litres sauvegardés</p>
                        <p class="text-info small">À saisir dans le formulaire</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4">
                    <div class="card panel-rounded p-3 hover:shadow-xl transition-all duration-300" style="background: #1e293b; border: 1px solid #334155; cursor: pointer;" 
                         onclick="window.location.href='{{ route('lots.earn.labor', $lot) }}'"
                         style="transition: all 0.2s ease;">
                        <div class="text-success mb-3"><x-icon name="users" style="font-size: 1.75rem;" /></div>
                        <h5 class="card-title">Travail bénévole</h5>
                        <p class="text-muted small">heures validées</p>
                        <p class="text-success small">Sur justificatif</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Redeem tokens -->
    <section class="py-4" style="background: #0f172a; border: 1px solid #334155;">
        <div class="container-fluid">
            <h4 class="mb-3"><x-icon name="check" class="me-2 text-success" /> Redeem vos tokens</h4>
            <p class="text-muted small">Échangez vos tokens contre réduction sur vos lots :</p>
            
            @canRedeem
            <div class="card panel-rounded p-4" style="background: #1e293b; border: 1px solid #334155;">
                <h5 class="card-title text-success mb-3">Redeem tokens pour réduction</h5>
                <form method="POST" action="{{ route('lots.redeem', $lot) }}" id="redeemForm" class="row g-3">
                    @csrf
                    <input type="hidden" name="amount" value="10">
                    <p class="text-muted small mb-3">Coût : 10 tokens pour une réduction sur ce lot</p>
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary w-100">
                            <x-icon name="check" me-2 /> Redeem maintenant
                        </button>
                    </div>
                </form>
            </div>
            @else
            <div class="alert alert-info">
                <x-icon name="alert" class="me-2" /> Non disponible
            </div>
            <p class="text-muted small">Le lot doit être clôturé et n'avoir été redeemé précédemment</p>
            @endcan
        </div>
    </section>
@else
    <div class="alert alert-info">
        <x-icon name="alert" class="me-2" /> Connectez-vous pour accéder à l'économie de tokens.
    </div>
@endif

@endsection