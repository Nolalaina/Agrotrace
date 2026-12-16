@extends('layouts.app')
@section('titre', 'Abonnement')
@section('contenu')
<div class="page-head">
    <div>
        <h1>Abonnement</h1>
        <p class="lead">Choisissez un plan pour accéder à toutes les fonctionnalités d'AgroTrace.</p>
    </div>
</div>

<div class="wrapper">
    <div class="card" style="background: #0f172a; border: 1px solid #334155">
        <div class="card-head" style="background: #1e293b; color: #f1f5f9; padding: 16px">
            <h3>Sélectionnez un plan</h3>
        </div>
        <div class="card-body">
            <div class="grid desktop:grid-3 tablet:grid-2 gap-3">
                <div class="plan-card" style="background: #1e293b; color: #f1f5f9; border: 1px solid #334155">
                    <div class="plan-header">
                        <div class="plan-name">Plan Basique</div>
                        <div class="plan-price">9,99&nbsp;€ / mois</div>
                    </div>
                    <ul class="plan-features">
                        <li>Jusqu'à 5 parcelles</li>
                        <li>Suivi des récoltes</li>
                        <li>Gestion des stocks</li>
                        <li>Alertes de seuil</li>
                    </ul>
                    <a href="#" class="btn btn-primary btn-block w-full">S'abonner</a>
                </div>
                <div class="plan-card recommended" style="background: #3b82f6; color: white; border: 1px solid #63b3ed">
                    <div class="plan-header">
                        <div class="plan-name">Plan Pro</div>
                        <div class="plan-price">19,99&nbsp;€ / mois</div>
                        <span class="recommended-badge" style="background: #1e293b">Recommandé</span>
                    </div>
                    <ul class="plan-features">
                        <li>Nombre illimité de parcelles</li>
                        <li>Toutes les cultures</li>
                        <li>Suivi financier complet</li>
                        <li>Rapports avancés</li>
                        <li>Support prioritaire</li>
                    </ul>
                    <a href="#" class="btn btn-primary btn-block w-full">S'abonner</a>
                </div>
                <div class="plan-card" style="background: #0f172a; color: #f1f5f9; border: 1px solid #334155">
                    <div class="plan-header">
                        <div class="plan-name">Plan Entreprise</div>
                        <div class="plan-price">49,99&nbsp;€ / mois</div>
                    </div>
                    <ul class="plan-features">
                        <li>Tout inclus Plan Pro</li>
                        <li>Gestion multiple exploitations</li>
                        <li>API d'accès</li>
                        <li>Formation personnalisée</li>
                        <li>SLA de disponibilité</li>
                    </ul>
                    <a href="#" class="btn btn-primary btn-block w-full">S'abonner</a>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="wrapper">
    <div class="card" style="background: #0f172a; border: 1px solid #334155">
        <div class="card-head"><h3>Fonnalités par plan</h3></div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead>
                        <tr style="border-color: #334155; background: #1e293b; color: #f1f5f9">
                            <th>Fonctionnalité</th>
                            <th>Basique</th>
                            <th>Pro</th>
                            <th>Entreprise</th>
                        </tr>
                    </thead>
                    <tbody>
                    <tr style="background: #0f172a; border-color: #334155; color: #f1f5f9">
                        <td>Nombre de parcelles</td>
                        <td>5</td>
                        <td>Illimité</td>
                        <td>Multiple</td>
                    </tr>
                    <tr style="background: #0f172a; border-color: #334155; color: #f1f5f9">
                        <td>Suivi financier</td>
                        <td>Non</td>
                        <td>Oui</td>
                        <td>Oui</td>
                    </tr>
                    <tr style="background: #0f172a; border-color: #334155; color: #f1f5f9">
                        <td>Rapports avancés</td>
                        <td>Non</td>
                        <td>Oui</td>
                        <td>Oui</td>
                    </tr>
                    <tr style="background: #0f172a; border-color: #334155; color: #f1f5f9">
                        <td>Support</td>
                        <td>Standard</td>
                        <td>Prioritaire</td>
                        <td>Dédié</td>
                    </tr>
                    <tr style="background: #0f172a; border-color: #334155; color: #f1f5f9">
                        <td>API</td>
                        <td>Non</td>
                        <td>Non</td>
                        <td>Oui</td>
                    </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection