@extends('layouts.app')
@section('titre', 'Parcelles')
@section('contenu')
<div class="page-head">
    <div>
        <h1>Parcelles</h1>
        <p class="lead">Le registre des parcelles, variétés et surfaces de l'exploitation.</p>
    </div>
    <div class="actions">
        @can('create', App\Models\Parcelle::class)
            <a href="{{ route('parcelles.create') }}" class="btn btn-primary"><x-icon name="plus" /> Nouvelle parcelle</a>
        @endcan
    </div>
</div>

<div class="wrapper">
    <div class="card">
        <div class="card-head">
            <div class="head-actions">
                <form method="GET" action="{{ route('parcelles.index') }}" class="filters">
                    <div class="field grow">
                        <label class="label" for="q">Recherche</label>
                        <input id="q" type="search" name="q" value="{{ request('q') }}" class="input" placeholder="Code ou nom de la parcelle">
                    </div>
                    <div class="field">
                        <label class="label" for="etat">État</label>
                        <select id="etat" name="etat" class="select">
                            <option value="">Tous les états</option>
                            @foreach (['productive' => 'Productive', 'en_repos' => 'En repos', 'en_replantation' => 'En replantation'] as $v => $l)
                                <option value="{{ $v }}" @selected(request('etat') === $v)>{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="filter-actions">
                        <button type="submit" class="btn btn-secondary">Filtrer</button>
                        @if (request()->hasAny(['q', 'etat']))
                            <a href="{{ route('parcelles.index') }}" class="btn btn-link">Réinitialiser</a>
                        @endif
                    </div>
                </form>
            </div>
        </div>
        <div class="card-body table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Nom</th>
                        <th>Variété</th>
                        <th class="text-end">Superficie (ha)</th>
                        <th>État</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($parcelles as $p)
                    <tr>
                        <td><a href="{{ route('parcelles.edit', $p) }}"><strong>{{ $p->code }}</strong></a></td>
                        <td>{{ $p->nom }}</td>
                        <td>{{ $p->variete }}</td>
                        <td class="text-end">{{ $p->superficie_ha }}</td>
                        <td><span class="badge {{ $p->etat === 'productive' ? 'success' : ($p->etat === 'en_repos' ? 'info' : 'warning') }}">{{ str_replace('_', ' ', $p->etat) }}</span></td>
                        <td class="col-actions text-end">
                            <div class="row-actions">
                                @can('update', $p)
                                    <a href="{{ route('parcelles.edit', $p) }}" class="btn btn-sm btn-secondary">Modifier</a>
                                @endcan
                                @can('delete', $p)
                                    <form method="POST" action="{{ route('parcelles.destroy', $p) }}" data-confirm="Supprimer définitivement la parcelle {{ $p->code }} ?" data-confirm-label="Supprimer">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Supprimer</button>
                                    </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr class="empty-row"><td colspan="6">Aucune parcelle.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{ $parcelles->links() }}
@endsection