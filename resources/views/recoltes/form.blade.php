@extends('layouts.app')
@section('titre', 'Nouvelle récolte')
@section('contenu')
<div class="page-head">
    <div>
        <h1>Enregistrer une récolte</h1>
        <p class="lead">Renseignez la campagne, la date et le poids récolté.</p>
    </div>
    <div class="actions">
        <a href="{{ route('recoltes.index') }}" class="btn btn-secondary"><x-icon name="chevron-left" /> Retour aux récoltes</a>
    </div>
</div>

<form method="POST" action="{{ route('recoltes.store') }}">
    @csrf

    <section class="panel harvest-form">
        <div class="panel-head">
            <h3>Informations de récolte</h3>
        </div>

        <div class="panel-body">
            @if ($campagnes->isEmpty())
                <div class="alert alert-warning">
                    <x-icon name="info" />
                    <div class="alert-body">
                        <strong>Aucune campagne en cours.</strong>
                        <p>Une récolte doit être rattachée à une campagne active.</p>
                        @can('create', App\Models\Campagne::class)
                            <a href="{{ route('campagnes.create') }}" class="btn btn-sm btn-secondary">Créer une campagne</a>
                        @endcan
                    </div>
                </div>
            @endif

            <div class="harvest-fields">
                <div class="field harvest-campaign">
                    <label class="label" for="campagne_id">Campagne en cours</label>
                    <select id="campagne_id" name="campagne_id" class="select" required @disabled($campagnes->isEmpty())>
                        @if ($campagnes->isEmpty())
                            <option value="">Aucune campagne disponible</option>
                        @else
                            <option value="">Sélectionner une campagne</option>
                            @foreach ($campagnes as $campagne)
                                <option value="{{ $campagne->id }}" @selected(old('campagne_id') == $campagne->id)>
                                    {{ $campagne->libelle }} — {{ $campagne->parcelle?->code }}
                                </option>
                            @endforeach
                        @endif
                    </select>
                </div>

                <div class="field">
                    <label class="label" for="date_recolte">Date de récolte</label>
                    <input id="date_recolte" type="date" name="date_recolte" class="input" value="{{ old('date_recolte', now()->toDateString()) }}" required>
                </div>

                <div class="field">
                    <label class="label" for="quantite_kg">Quantité récoltée</label>
                    <div class="input-unit">
                        <input id="quantite_kg" type="number" step="0.01" min="0.01" name="quantite_kg" class="input" value="{{ old('quantite_kg') }}" placeholder="0,00" required>
                        <span>kg</span>
                    </div>
                </div>

                <div class="field">
                    <label class="label" for="calibre">Calibre</label>
                    <select id="calibre" name="calibre" class="select">
                        <option value="">Non spécifié</option>
                        @foreach ($calibres as $calibre)
                            <option value="{{ $calibre }}" @selected(old('calibre') === $calibre)>{{ ucfirst($calibre) }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="field harvest-notes">
                    <label class="label" for="notes">Notes</label>
                    <textarea id="notes" name="notes" class="textarea" maxlength="500" placeholder="Observation, état du fruit, conditions particulières…">{{ old('notes') }}</textarea>
                </div>
            </div>
        </div>

        <div class="harvest-form-footer">
            <p>La quantité pourra ensuite être affectée à un lot.</p>
            <div class="form-actions">
                <a href="{{ route('recoltes.index') }}" class="btn btn-link">Annuler</a>
                <button type="submit" class="btn btn-primary" @disabled($campagnes->isEmpty())>
                    <x-icon name="check" /> Enregistrer la récolte
                </button>
            </div>
        </div>
    </section>
</form>
@endsection