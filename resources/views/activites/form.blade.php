@extends('layouts.app')
@section('titre', 'Nouvelle activité')
@section('contenu')
<div class="page-head">
    <div>
        <h1>Nouvelle activité</h1>
        <p class="lead">Consignez un travail effectué sur une campagne en cours.</p>
    </div>
    <div class="actions">
        <a href="{{ route('activites.index') }}" class="btn btn-secondary"><x-icon name="chevron-left" /> Retour aux activités</a>
    </div>
</div>

<form method="POST" action="{{ route('activites.store') }}">
    @csrf

    <section class="panel activity-form">
        <div class="panel-head">
            <h3>Détails de l'activité</h3>
        </div>

        <div class="panel-body">
            @if ($campagnes->isEmpty())
                <div class="alert alert-warning">
                    <x-icon name="info" />
                    <div class="alert-body">
                        <strong>Aucune campagne en cours.</strong>
                        <p>Une activité doit être rattachée à une campagne active.</p>
                        @can('create', App\Models\Campagne::class)
                            <a href="{{ route('campagnes.create') }}" class="btn btn-sm btn-secondary">Créer une campagne</a>
                        @endcan
                    </div>
                </div>
            @endif

            <div class="activity-fields">
                <div class="field activity-campaign">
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
                    <label class="label" for="type">Type d'activité</label>
                    <select id="type" name="type" class="select" required>
                        @foreach ($types as $type)
                            <option value="{{ $type }}" @selected(old('type') === $type)>{{ ucfirst($type) }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="field">
                    <label class="label" for="date">Date</label>
                    <input id="date" type="date" name="date" class="input" value="{{ old('date', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required>
                </div>

                <div class="field activity-description">
                    <label class="label" for="description">Description</label>
                    <textarea id="description" name="description" class="textarea" rows="4" maxlength="1000" placeholder="Décrivez précisément le travail réalisé…">{{ old('description') }}</textarea>
                </div>

                <div class="field activity-cost">
                    <label class="label" for="cout">Coût optionnel</label>
                    <div class="input-unit">
                        <input id="cout" type="number" step="0.01" min="0" name="cout" class="input" value="{{ old('cout') }}" placeholder="0,00">
                        <span>Ariary</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="activity-form-footer">
            <p>Les champs principaux restent obligatoires pour enregistrer l'intervention.</p>
            <div class="form-actions">
                <a href="{{ route('activites.index') }}" class="btn btn-link">Annuler</a>
                <button type="submit" class="btn btn-primary" @disabled($campagnes->isEmpty())>
                    <x-icon name="check" /> Enregistrer l'activité
                </button>
            </div>
        </div>
    </section>
</form>
@endsection