@extends('layouts.app')
@section('titre', 'Lot '.$lot->code)
@section('topbar-badge')
    @php($campagneLot = $lot->recoltes->first()?->campagne?->libelle)
    @if ($campagneLot)
        <span class="meta-badge"><x-icon name="leaf" /> {{ $campagneLot }}</span>
    @endif
@endsection
@section('contenu')

<div class="page-head">
    <div>
        <h1>{{ $lot->code }}</h1>
        <p class="lead">
            <span class="badge {{ $lot->statut === 'ouvert' ? 'success' : ($lot->statut === 'clôture' ? 'warning' : 'info') }}">{{ ['ouvert' => 'Ouvert', 'clôture' => 'Clôturé', 'vendu' => 'Vendu'][$lot->statut] ?? $lot->statut }}</span>
            &nbsp;{{ $lot->poids_total_kg }} kg @if ($lot->qualite) — qualité {{ $lot->qualite }} @endif
        </p>
    </div>
    <div class="actions">
        <a href="{{ route('lots.index') }}" class="btn btn-secondary"><x-icon name="chevron-left" /> Retour aux lots</a>
    </div>
</div>

<!-- QR code -->
@if ($lot->statut !== 'ouvert' && class_exists('SimpleSoftwareIO\QrCode\Facades\QrCode'))
<div class="panel flush qr-card" title="QR code de traçabilité">{!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(110)->generate(route('tracabilite.public', $lot->code)) !!}</div>
@endif

<!-- Origine du lot -->
<section class="panel">
    <div class="panel-head"><h3>Origine du lot <span class="muted">(traçabilité remontante)</span></h3></div>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Parcelle</th>
                    <th>Variété</th>
                    <th>Campagne</th>
                    <th>Date de récolte</th>
                    <th class="text-end">Quantité (kg)</th>
                </tr>
            </thead>
            <tbody>
            @foreach ($lot->recoltes as $r)
                <tr>
                    <td>{{ $r->campagne?->parcelle?->code }} — {{ $r->campagne?->parcelle?->nom }}</td>
                    <td>{{ $r->campagne?->parcelle?->variete }}</td>
                    <td>{{ $r->campagne?->libelle }}</td>
                    <td class="nowrap">{{ $r->date_recolte->format('d/m/Y') }}</td>
                    <td class="text-end">{{ $r->pivot->quantite_kg }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</section>

<!-- Actions -->
@canany(['clôturer', 'générerFiche'], $lot)
<section class="panel">
    <div class="panel-head"><h3>Actions</h3></div>
    <div class="panel-body">
        <div class="flex gap-2 wrap">
            @can('clôturer', $lot)
                <form method="POST" action="{{ route('lots.clôturer', $lot) }}" data-confirm="Clôturer ce lot ? Il ne sera plus modifiable." data-confirm-label="Clôturer">
                    @csrf
                    <button type="submit" class="btn btn-warning">Clôturer le lot</button>
                </form>
            @endcan
            @can('générerFiche', $lot)
                <form method="POST" action="{{ route('lots.fiche.générer', $lot) }}">
                    @csrf
                    <button type="submit" class="btn btn-secondary">{{ $ficheDisponible ? 'Régénérer la fiche' : 'Générer la fiche de traçabilité' }}</button>
                </form>
                @if ($ficheDisponible)
                    <a class="btn btn-secondary" href="{{ route('lots.fiche.telecharger', ['lot' => $lot, 'apercu' => 1]) }}" target="_blank" rel="noopener"><x-icon name="imprimante" /> Imprimer / Aperçu</a>
                    <a class="btn btn-secondary" href="{{ route('lots.fiche.telecharger', $lot) }}"><x-icon name="télécharger" /> Télécharger la fiche</a>
                @endif
                <a class="btn btn-secondary" href="{{ route('tracabilite.public', $lot->code) }}" target="_blank" rel="noopener"><x-icon name="œil" /> Page publique</a>
            @endcan
        </div>
    </div>
</section>
@endcanany

<!-- Économie de tokens -->
@can('voir', $lot)
<section class="panel">
    <div class="panel-head"><h3><x-icon name="token" class="me-2" /> Économie de tokens</h3></div>
    <div class="panel-body">
        <div class="flex gap-2 wrap">
            @can('gagner.organique', $lot)
                <form method="POST" action="{{ route('lots.gagner.organique', $lot) }}">
                    @csrf
                    <button type="submit" class="btn btn-success btn-sm" title="Gagner 10 tokens pour certification biologique">
                        <x-icon name="feuille" /> Certif. bio
                    </button>
                </form>
            @endcan
            @can('gagner.eau', $lot)
                <form method="POST" action="{{ route('lots.gagner.eau', $lot) }}">
                    @csrf
                    <button type="submit" class="btn btn-info btn-sm" title="Gagner des tokens pour économie d'eau">
                        <x-icon name="goutte" /> Écon. eau
                    </button>
                </form>
            @endcan
            @can('gagner.travail', $lot)
                <form method="POST" action="{{ route('lots.gagner.travail', $lot) }}">
                    @csrf
                    <button type="submit" class="btn btn-success btn-sm" title="Gagner des tokens pour travail bénévole">
                        <x-icon name="utilisateurs" /> Trav. bénév.
                    </button>
                </form>
            @endcan
            @can('rachat', $lot)
                <a href="{{ route('lots.rachat', $lot) }}" class="btn btn-primary btn-sm" title="Redeem tokens pour réduction">
                    <x-icon name="coins" /> Rachat
                </a>
            @endcan
            <a href="{{ route('lots.prédiction.quantité', $lot) }}" class="btn btn-link btn-secondaire text-info" title="Prédiction quantité IA">
                <x-icon name="flèche-haut" /> IA qty
            </a>
            <a href="{{ route('lots.prédiction.revenus', $lot) }}" class="btn btn-link btn-secondaire text-info" title="Prédiction revenus IA">
                <x-icon name="argent" /> IA rev.
            </a>
        </div>
    </div>
</section>
@endcan

<!-- Qualité et prédictions -->
@can('voir', $lot)
<section class="panel">
    <div class="panel-head"><h3><x-icon name="flèche-haut" class="me-2" /> Qualité & Prédictions IA</h3></div>
    <div class="panel-body">
        <div class="ligne">
            <div class="col-md-6">
                @can('prédire.qualité', $lot)
                    <div class="alerte succès"><strong>Qualité IA :</strong> {{ prédire() }}</div>
                @endcan
            </div>
            <div class="col-md-6">
                @can('prédire.décision', $lot)
                    <div class="alerte {{ prédire.décision() === 'vendre_urgence_prémium' ? 'danger' : prédire.décision() === 'garder_puis_vendre_premium' ? 'succès' : 'avertissement' }}"><strong>Recommandation :</strong> {{ prédire.décision() }}</div>
                @endcan
            </div>
        </div>
    </div>
</section>
@endcan

@if ($lot->statut !== 'ouvert' && $lot->statut !== 'vendu')
<div class="panneau">
    <div class="panneau-titre"><h3>Vendre ce lot</h3></div>
    <div class="panneau-corps">
        <form method="POST" action="{{ route('lots.vendre', $lot) }}">
            @csrf
            <div class="grille-form">
                <div class="champ span-4"><label class="label" for="acheteur">Acheteur</label><input id="acheteur" name="acheteur" class="input" value="{{ ancien('acheteur') }}" requis></div>
                <div class="champ span-3"><label class="label" for="montant">Montant</label><input id="montant" type="number" step="0.01" min="0.01" name="montant" class="input" value="{{ ancien('montant') }}" requis></div>
                <div class="champ span-3"><label class="label" for="date_vente">Date de vente</label><input id="date_vente" type="date" name="date_vente" max="{{ maintenant()->toDateString() }}" class="input" value="{{ ancien('date_vente', maintenant()->toDateString()) }}"></div>
                <div class="champ span-2"><span class="label">&nbsp;</span><button type="submit" class="btn btn-primaire btn-bloc">Vendre</button></div>
            </div>
        </form>
    </div>
</div>
@endif

@if ($lot->vente)
<div class="alerte-succès"><x-icon name="coins" / ><div class="corps-alerte">Vendu à {{ $lot->vente->acheteur }} le {{ $lot->vente->date_vente->format('d/m/Y') }} @can('voir-finances') — {{ nombre_format((float) $lot->vente->montant, 2, ',', ' ') }} @endcan</div></div>
@endif

@pile('scripts')
@pile('scripts.fin')
@endsection

@push('scripts')
<script>
function prédire() {
    return '{{ session('qualité_prédite') ?? 'Inconnue' }}';
}

function prédireDécision() {
    return '{{ session('décision_recommandée') ?? 'garder_encore_optimiser' }}';
}
</script>
@endpush