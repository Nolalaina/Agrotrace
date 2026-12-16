@extends('layouts.app')
@section('titre', 'Certificats NFT - Lot {{ $lot->code }}')
@section('contenu')

<div class="page-head">
    <div>
        <h1 class="display-5"><x-icon name="nft" class="display-6" /> Certificats NFT</h1>
        <p class="lead text-muted">Certificats numériques d'origine et de qualité</p>
    </div>
    <div class="actions">
        <a href="{{ route('lots.show', $lot) }}" class="btn btn-secondary"><x-icon name="chevron-left" /> Retour au lot</a>
    </div>
</div>

@if (Auth::check())
    @php
        $nftService = new App\Services\NFTService();
    @endphp

    @php
        $certificates = \App\Models\NFTCertificate::where('certifiable_type', \App\Models\Lot::class)
            ->where('certifiable_id', $lot->id)
            ->get();
        $totalCertificates = $certificates->count();
    @endphp

    <!-- Compteur et message -->
    @if ($totalCertificates > 0)
    <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
        <x-icon name="check" class="me-2" /> {{ $totalCertificates }} certificat{{ $totalCertificates > 1 ? 's' : '' }} trouvé{{ $totalCertificates > 1 ? 's' : '' }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    @else
    <div class="alert alert-info alert-dismissible fade show mb-4" role="alert">
        <x-icon name="alert" class="me-2" /> Aucun certificat NFT pour ce lot.
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    @endif

    <!-- Liste des certificats -->
    @if ($totalCertificates > 0)
    <div class="accordion" id="certificatesAccordion">
        @foreach ($certificates as $index => $cert)
        <div class="accordion-item">
            <h2 class="accordion-header" id="heading-{{ $index }}">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse-{{ $index }}" aria-expanded="false" aria-controls="collapse-{{ $index }}">
                    <div class="d-flex w-100 justify-between">
                        <div>
                            <small>{{ $index + 1 }}.</small>
                            <strong>NFT #{{ substr($cert->token_id, 0, 8) }}... </strong>
                            <span class="text-muted small">{{ $cert->certification_type }}</span>
                        </div>
                        <small>
                            {{ $cert->is_redeemed ? 'Redeemé' : 'Non redeemé' }}
                        </small>
                    </div>
                </button>
            </h2>
            <div id="collapse-{{ $index }}" class="accordion-collapse collapse" aria-labelledby="heading-{{ $index }}" data-bs-parent="#certificatesAccordion">
                <div class="accordion-body">
                    <p class="text-muted small"><strong>Token ID :</strong> {{ $cert->token_id }}</p>
                    <p class="text-muted small"><strong>Date récolte :</strong> {{ $cert->harvest_date }}</p>
                    <p class="text-muted small"><strong>Quantité :</strong> {{ number_format($cert->total_quantity, 0) }} kg</p>
                    
                    <div class="mt-3">
                        @if ($cert->is_redeemed)
                            <p class="text-danger small">Redeemé le {{ $cert->redeemed_at->format('d/m/Y') }}</p>
                            <a href="#" class="btn btn-link text-danger small">Voir détails</a>
                        @else
                            <a href="{{ route('certificates.verify', $cert->token_id) }}" class="btn btn-primary btn-sm">
                                <x-icon name="check" /> Vérifier le certificat
                            </a>
                            <a href="#" class="btn btn-secondary btn-sm" onclick="showRedeemModal('{{ $cert->token_id }}')">
                                <x-icon name="redeem" /> Redeem tokens
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        @endforeach
    </div>
    @endif

<!-- Modal Redeem (simulé) -->
@if ($totalCertificates > 0)
<div class="modal fade" id="redeemModal" tabindex="-1" aria-labelledby="redeemModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="redeemModalLabel">Redeem tokens</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Redeem tokens contre réduction sur le lot {{ $lot->code }} ?</p>
                <p class="text-muted small">Ce certificat NFT donne droit à une réduction.</p>
                <form id="redeemNFTForm">
                    @csrf
                    <input type="hidden" name="token_id" id="token_id_input">
                    <input type="hidden" name="amount" value="10">
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                <button type="submit" form="redeemNFTForm" class="btn btn-primary">Redeem</button>
            </div>
        </div>
    </div>
</div>
@endif

@endsection