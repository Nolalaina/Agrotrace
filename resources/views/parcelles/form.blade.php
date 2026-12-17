@extends('layouts.app')
@section('titre', $parcelle->exists ? 'Modifier la parcelle' : 'Nouvelle parcelle')
@section('contenu')
<div class="page-head">
    <div>
        <h1>{{ $parcelle->exists ? 'Parcelle '.$parcelle->code : 'Nouvelle parcelle' }}</h1>
        <p class="lead">Identifiez la parcelle, sa variété, sa surface et son état actuel.</p>
    </div>
    <div class="actions">
        <a href="{{ route('parcelles.index') }}" class="btn btn-secondary"><x-icon name="chevron-left" /> Retour aux parcelles</a>
    </div>
</div>

<form method="POST" action="{{ $parcelle->exists ? route('parcelles.update', $parcelle) : route('parcelles.store') }}">
    @csrf
    @if ($parcelle->exists)
        @method('PUT')
    @endif

    <section class="panel parcel-form">
        <div class="panel-head"><h3>Fiche de la parcelle</h3></div>
        <div class="panel-body">
            <div class="parcel-fields">
                <div class="field">
                    <label class="label" for="code">Code</label>
                    <input id="code" name="code" class="input" value="{{ old('code', $parcelle->code) }}" maxlength="30" placeholder="Ex. PAR-01" required>
                </div>

                <div class="field parcel-name">
                    <label class="label" for="nom">Nom</label>
                    <input id="nom" name="nom" class="input" value="{{ old('nom', $parcelle->nom) }}" maxlength="255" placeholder="Nom de la parcelle" required>
                </div>

                <div class="field parcel-variety">
                    <label class="label" for="variete">Variété</label>
                    <input id="variete" name="variete" class="input" value="{{ old('variete', $parcelle->variete) }}" maxlength="255" placeholder="Ex. Mauritius" required>
                </div>

                <div class="field">
                    <label class="label" for="superficie_ha">Superficie</label>
                    <div class="input-unit">
                        <input id="superficie_ha" type="number" step="0.01" min="0.01" name="superficie_ha" class="input" value="{{ old('superficie_ha', $parcelle->superficie_ha) }}" placeholder="0,00" required>
                        <span>ha</span>
                    </div>
                </div>

                <div class="field parcel-location">
                    <label class="label" for="localisation">Localisation</label>
                    <input id="localisation" name="localisation" class="input" value="{{ old('localisation', $parcelle->localisation) }}" maxlength="255" placeholder="Quartier, zone ou repère">
                </div>

                <div class="field">
                    <label class="label" for="etat">État</label>
                    <select id="etat" name="etat" class="select" required>
                        @foreach (['productive' => 'Productive', 'en_repos' => 'En repos', 'en_replantation' => 'En replantation'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('etat', $parcelle->etat) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="field">
                    <label class="label" for="date_creation">Date de création</label>
                    <input id="date_creation" type="date" name="date_creation" max="{{ now()->toDateString() }}" class="input" value="{{ old('date_creation', optional($parcelle->date_creation)->toDateString()) }}">
                </div>
            </div>
        </div>

        <div class="parcel-form-footer">
            <p>Les informations alimentent les campagnes, récoltes et lots associés.</p>
            <div class="form-actions">
                <a href="{{ route('parcelles.index') }}" class="btn btn-link">Annuler</a>
                <button type="submit" class="btn btn-primary"><x-icon name="check" /> Enregistrer la parcelle</button>
            </div>
        </div>
    </section>
</form>

@if ($parcelle->exists)
    <section class="panel">
        <div class="panel-head"><h3>Lots produits <span class="muted">(traçabilité descendante)</span></h3></div>
        <div class="table-wrap">
            <table class="table">
                <tbody>
                @forelse ($lots as $lot)
                    <tr>
                        <td><a href="{{ route('lots.show', $lot) }}"><strong>{{ $lot->code }}</strong></a></td>
                        <td><span class="badge {{ $lot->statut === 'ouvert' ? 'success' : ($lot->statut === 'cloture' ? 'warning' : 'info') }}">{{ ['ouvert' => 'Ouvert', 'cloture' => 'Clôturé', 'vendu' => 'Vendu'][$lot->statut] ?? $lot->statut }}</span></td>
                        <td class="text-end">{{ $lot->poids_total_kg }} kg</td>
                    </tr>
                @empty
                    <tr class="empty-row"><td colspan="3">Aucun lot produit pour cette parcelle.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @can('delete', $parcelle)
        <section class="panel danger-zone">
            <div class="panel-head">
                <div>
                    <h3>Zone sensible</h3>
                    <p class="hint">La suppression est impossible tant que la parcelle possède des campagnes.</p>
                </div>
                <form method="POST" action="{{ route('parcelles.destroy', $parcelle) }}" data-confirm="Supprimer définitivement cette parcelle ?" data-confirm-label="Supprimer">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-outline-danger">Supprimer la parcelle</button>
                </form>
            </div>
        </section>
    @endcan
@endif
@endsection