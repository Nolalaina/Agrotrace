@extends('layouts.app')
@section('titre', 'Composer un lot')
@section('contenu')
<div class="page-head">
    <div>
        <h1>Composer un lot</h1>
        <p class="lead">Sélectionnez les quantités à prélever dans les récoltes disponibles.</p>
    </div>
    <div class="actions">
        <a href="{{ route('lots.index') }}" class="btn btn-secondary"><x-icon name="chevron-left" /> Retour aux lots</a>
    </div>
</div>

<form method="POST" action="{{ route('lots.store') }}" data-lot-form>
    @csrf

    <section class="panel lot-composer">
        <div class="panel-head">
            <h3>Composition du lot</h3>
            <div class="lot-composer-summary" aria-live="polite">
                <span><strong id="lot-count">0</strong> récolte(s)</span>
                <span><strong id="lot-total-poids">0,00</strong> kg</span>
            </div>
        </div>

        <div class="panel-body">
            <div class="lot-options">
                <div class="field">
                    <label class="label" for="qualite">Qualité finale</label>
                    <select id="qualite" name="qualite" class="select">
                        <option value="">Non spécifiée</option>
                        @foreach (['extra' => 'Extra', 'premiere' => 'Première', 'standard' => 'Standard'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('qualite') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="lot-bulk-actions" aria-label="Actions sur les quantités">
                    <button type="button" class="btn btn-secondary btn-sm" data-lot-fill-all>Tout affecter</button>
                    <button type="button" class="btn btn-link btn-sm" data-lot-clear-all>Tout effacer</button>
                </div>
            </div>

            <div class="table-wrap lot-table-wrap">
                <table class="table lot-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Parcelle</th>
                            <th>Campagne</th>
                            <th>Calibre</th>
                            <th class="text-end">Disponible</th>
                            <th>À affecter</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse ($recoltes as $i => $recolte)
                        <tr>
                            <td class="nowrap">
                                {{ $recolte->date_recolte->format('d/m/Y') }}
                                <input type="hidden" name="lignes[{{ $i }}][recolte_id]" value="{{ $recolte->id }}">
                            </td>
                            <td>
                                <strong>{{ $recolte->campagne?->parcelle?->code }}</strong>
                                @if ($recolte->campagne?->parcelle?->nom)
                                    <span class="lot-subtext">{{ $recolte->campagne->parcelle->nom }}</span>
                                @endif
                            </td>
                            <td>{{ $recolte->campagne?->libelle }}</td>
                            <td>{{ ucfirst($recolte->calibre ?? '—') }}</td>
                            <td class="text-end lot-quantity">{{ number_format((float) $recolte->quantite_disponible_kg, 2, ',', ' ') }} kg</td>
                            <td>
                                <div class="lot-quantity-control">
                                    <input type="number" step="0.01" min="0.01" max="{{ $recolte->quantite_disponible_kg }}"
                                           name="lignes[{{ $i }}][quantite_kg]" value="{{ old('lignes.'.$i.'.quantite_kg') }}"
                                           class="input input-sm lot-qty-input" aria-label="Quantité à affecter pour la récolte du {{ $recolte->date_recolte->format('d/m/Y') }}"
                                           data-dispo="{{ $recolte->quantite_disponible_kg }}" placeholder="0,00">
                                    <button type="button" class="btn btn-sm btn-secondary" data-lot-max title="Affecter le maximum disponible">Max</button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr class="empty-row">
                            <td colspan="6">
                                <div class="lot-empty">
                                    <strong>Aucune récolte disponible</strong>
                                    <span>Enregistrez une récolte disponible avant de composer le lot.</span>
                                    @can('create', App\Models\Recolte::class)
                                        <a href="{{ route('recoltes.create') }}" class="btn btn-sm btn-primary"><x-icon name="plus" /> Enregistrer une récolte</a>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="lot-composer-footer">
            <div class="lot-composer-total">
                <span>Total affecté</span>
                <strong><span id="lot-total-poids-footer">0,00</span> kg</strong>
            </div>
            <div class="form-actions">
                <a href="{{ route('lots.index') }}" class="btn btn-link">Annuler</a>
                <button type="submit" class="btn btn-primary" @disabled($recoltes->isEmpty())>Créer le lot</button>
            </div>
        </div>
    </section>
</form>
@endsection