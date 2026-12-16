@extends('layouts.app')
@section('titre', 'Activités techniques')
@section('contenu')
<div class="page-head">
    <div>
        <h1>Activités techniques</h1>
        <p class="lead">Travaux de terrain, traitements et interventions, filtrables par campagne.</p>
    </div>
    <div class="actions">
        <a href="{{ route('activites.create') }}" class="btn btn-primary"><x-icon name="plus" /> Nouvelle activité</a>
    </div>
</div>

<div class="wrapper">
    <div class="card" style="background: #0f172a; border: 1px solid #334155">
        <div class="card-head" style="background: #1e293b; color: #f1f5f9; padding: 16px">
            <div class="head-actions">
                <form method="GET" action="{{ route('activites.index') }}" class="filters">
                    <div class="field">
                        <label class="label" for="campagne_id">Campagne</label>
                        <select id="campagne_id" name="campagne_id" class="select">
                            <option value="">Toutes</option>
                            @foreach ($campagnes as $c)
                                <option value="{{ $c->id }}" @selected(request('campagne_id') == $c->id)>{{ $c->libelle }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label class="label" for="type">Type</label>
                        <select id="type" name="type" class="select">
                            <option value="">Tous</option>
                            @foreach ($types as $t)
                                <option value="{{ $t }}" @selected(request('type') === $t)>{{ ucfirst($t) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label class="label" for="user_id">Utilisateur</label>
                        <select id="user_id" name="user_id" class="select">
                            <option value="">Tous</option>
                            @foreach ($utilisateurs as $u)
                                <option value="{{ $u->id }}" @selected(request('user_id') == $u->id)>{{ $u->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label class="label" for="du">Du</label>
                        <input id="du" type="date" name="du" value="{{ request('du') }}" class="input">
                    </div>
                    <div class="field">
                        <label class="label" for="au">Au</label>
                        <input id="au" type="date" name="au" value="{{ request('au') }}" class="input">
                    </div>
                    <div class="field grow">
                        <label class="label" for="q">Recherche</label>
                        <input id="q" type="search" name="q" value="{{ request('q') }}" class="input" placeholder="Dans la description">
                    </div>
                    <div class="field">
                        <label class="label" for="tri">Trier par</label>
                        <select id="tri" name="tri" class="select">
                            @foreach (['date' => 'Date', 'cout' => 'Coût', 'type' => 'Type'] as $k => $v)
                                <option value="{{ $k }}" @selected(request('tri', 'date') === $k)>{{ $v }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label class="label" for="sens">Ordre</label>
                        <select id="sens" name="sens" class="select">
                            <option value="desc" @selected(request('sens', 'desc') === 'desc')>Décroissant</option>
                            <option value="asc" @selected(request('sens') === 'asc')>Croissant</option>
                        </select>
                    </div>
                    <div class="filter-actions">
                        <button type="submit" class="btn btn-secondary">Filtrer</button>
                        <a href="{{ route('activites.index') }}" class="btn btn-link">Réinitialiser</a>
                    </div>
                </form>
            </div>
        </div>
        <div class="card-body table-wrap" style="border-color: #334155">
            <table class="table">
                <thead>
                    <tr style="border-color: #334155">
                        <th>Date</th>
                        <th>Type</th>
                        <th>Campagne</th>
                        <th>Description</th>
                        <th>Par</th>
                        @can('voir-finances')<th class="text-end">Coût</th>@endcan
                    </tr>
                </thead>
                <tbody>
                @forelse ($activites as $a)
                    <tr style="border-color: #334155">
                        <td class="nowrap">{{ $a->date->format('d/m/Y') }}</td>
                        <td><span class="badge info">{{ ucfirst($a->type) }}</span></td>
                        <td>{{ $a->campagne?->libelle }}</td>
                        <td>{{ $a->description }}</td>
                        <td>{{ $a->user?->name }}</td>
                        @can('voir-finances')<td class="text-end nowrap">{{ number_format((float) $a->cout, 2, ',', ' ') }}</td>@endcan
                    </tr>
                @empty
                    <tr class="empty-row"><td colspan="6">Aucune activité.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{ $activites->links() }}
@endsection