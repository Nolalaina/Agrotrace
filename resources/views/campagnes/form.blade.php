@extends('layouts.app')
@section('titre', $campagne->exists ? 'Modifier la campagne' : 'Nouvelle campagne')
@section('contenu')
<div class="page-head">
    <div>
        <h1>{{ $campagne->exists ? 'Modifier la campagne' : 'Nouvelle campagne' }}</h1>
        <p class="lead">Planifiez le cycle de production lié à une parcelle.</p>
    </div>
    <div class="actions">
        <a href="{{ route('campagnes.index') }}" class="btn btn-secondary"><x-icon name="chevron-left" /> Retour aux campagnes</a>
    </div>
</div>

<form method="POST" action="{{ $campagne->exists ? route('campagnes.update', $campagne) : route('campagnes.store') }}">
    @csrf
    @if ($campagne->exists)
        @method('PUT')
    @endif

    <section class="panel campaign-form">
        <div class="panel-head"><h3>Informations de la campagne</h3></div>
        <div class="panel-body">
            <div class="campaign-fields">
                <div class="field campaign-name">
                    <label class="label" for="libelle">Libellé</label>
                    <input id="libelle" name="libelle" class="input" value="{{ old('libelle', $campagne->libelle) }}" maxlength="255" placeholder="Ex. Campagne litchi 2026" required>
                </div>

                <div class="field campaign-parcelle">
                    <label class="label" for="parcelle_id">Parcelle</label>
                    <select id="parcelle_id" name="parcelle_id" class="select" required>
                        <option value="">Sélectionner une parcelle</option>
                        @foreach ($parcelles as $parcelle)
                            <option value="{{ $parcelle->id }}" @selected(old('parcelle_id', $campagne->parcelle_id) == $parcelle->id)>
                                {{ $parcelle->code }} — {{ $parcelle->nom }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="field">
                    <label class="label" for="date_debut">Date de début</label>
                    <input id="date_debut" type="date" name="date_debut" class="input" value="{{ old('date_debut', optional($campagne->date_debut)->toDateString()) }}" required>
                </div>

                <div class="field">
                    <label class="label" for="date_fin_prevue">Fin prévue</label>
                    <input id="date_fin_prevue" type="date" name="date_fin_prevue" class="input" value="{{ old('date_fin_prevue', optional($campagne->date_fin_prevue)->toDateString()) }}" required>
                </div>

                <div class="field">
                    <label class="label" for="statut">Statut</label>
                    <select id="statut" name="statut" class="select" required>
                        @foreach (App\Models\Campagne::STATUTS as $statut)
                            <option value="{{ $statut }}" @selected(old('statut', $campagne->statut) === $statut)>
                                {{ ucfirst(str_replace('_', ' ', $statut)) }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <div class="campaign-form-footer">
            <p>Une seule campagne peut être en cours pour une même parcelle.</p>
            <div class="form-actions">
                <a href="{{ route('campagnes.index') }}" class="btn btn-link">Annuler</a>
                <button type="submit" class="btn btn-primary"><x-icon name="check" /> Enregistrer la campagne</button>
            </div>
        </div>
    </section>
</form>

@if ($campagne->exists)
    @can('delete', $campagne)
        <section class="panel danger-zone">
            <div class="panel-head">
                <div>
                    <h3>Zone sensible</h3>
                    <p class="hint">Une campagne contenant des activités ou des récoltes ne peut pas être supprimée.</p>
                </div>
                <form method="POST" action="{{ route('campagnes.destroy', $campagne) }}" data-confirm="Supprimer définitivement cette campagne ?" data-confirm-label="Supprimer">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-outline-danger">Supprimer la campagne</button>
                </form>
            </div>
        </section>
    @endcan
@endif
@endsection