@extends('layouts.app')
@section('titre', 'Lots de production')
@section('contenu')
<div class="page-head">
    <div>
        <h1>Lots de production</h1>
        <p class="lead">Chaque lot relie les récoltes d'origine à sa vente et à sa fiche de traçabilité.</p>
    </div>
    <div class="actions">
        @can('create', App\Models\Lot::class)
            <a href="{{ route('lots.create') }}" class="btn btn-primary"><x-icon name="plus" /> Composer un lot</a>
        @endcan
    </div>
</div>

<div class="wrapper">
    <div class="card" style="background: #0f172a; border: 1px solid #334155">
        <div class="card-head" style="background: #1e293b; color: #f1f5f9; padding: 16px">
            <div class="head-actions">
                <form method="GET" action="{{ route('lots.index') }}" class="filters">
                    <div class="field grow">
                        <label class="label" for="q">Code du lot</label>
                        <input id="q" type="search" name="q" value="{{ request('q') }}" class="input" placeholder="Rechercher un code">
                    </div>
                    <div class="field">
                        <label class="label" for="statut">Statut</label>
                        <select id="statut" name="statut" class="select">
                            <option value="">Tous les statuts</option>
                            @foreach (['ouvert' => 'Ouvert', 'cloture' => 'Clôturé', 'vendu' => 'Vendu'] as $s => $libelle)
                                <option value="{{ $s }}" @selected(request('statut') === $s)>{{ $libelle }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="filter-actions">
                        <button type="submit" class="btn btn-secondary">Filtrer</button>
                        @if (request()->hasAny(['q', 'statut']))
                            <a href="{{ route('lots.index') }}" class="btn btn-link">Réinitialiser</a>
                        @endif
                    </div>
                </form>
            </div>
        </div>
        <div class="card-body table-wrap" style="border-color: #334155">
            <table class="table">
                <thead>
                    <tr style="border-color: #334155">
                        <th>Code</th>
                        <th>Statut</th>
                        <th>Qualité</th>
                        <th class="text-end">Poids (kg)</th>
                        <th>Créé le</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($lots as $l)
                    <tr style="border-color: #334155">
                        <td><a href="{{ route('lots.show', $l) }}"><strong>{{ $l->code }}</strong></a></td>
                        <td><span class="badge {{ $l->statut === 'ouvert' ? 'success' : ($l->statut === 'cloture' ? 'warning' : 'info') }}">{{ ['ouvert' => 'Ouvert', 'cloture' => 'Clôturé', 'vendu' => 'Vendu'][$l->statut] ?? $l->statut }}</span></td>
                        <td>{{ ucfirst($l->qualite ?? '—') }}</td>
                        <td class="text-end">{{ $l->poids_total_kg }}</td>
                        <td class="nowrap">{{ $l->created_at->format('d/m/Y') }}</td>
                        <td class="col-actions text-end">
                            <div class="row-actions">
                                <a href="{{ route('lots.show', $l) }}" class="btn btn-sm btn-secondary">Consulter</a>
                                @if ($l->statut !== 'ouvert')
                                    <a href="{{ route('tracabilite.public', $l->code) }}" target="_blank" rel="noopener" class="btn btn-sm btn-link" title="Voir la page publique de traçabilité">Public</a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr class="empty-row"><td colspan="6">Aucun lot.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{ $lots->links() }}
@endsection