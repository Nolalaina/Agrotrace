<?php

namespace App\Http\Controllers;

use App\Http\Requests\ComposerLotRequest;
use App\Http\Requests\VendreLotRequest;
use App\Jobs\GenererFicheTracabilite;
use App\Models\Lot;
use App\Models\Recolte;
use App\Services\FinanceService;
use App\Services\LotService;
use App\Services\PredictionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class LotController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Lot::class);

        $lots = Lot::query()
            ->when($request->filled('statut'), fn ($q) => $q->where('statut', $request->statut))
            ->when($request->filled('q'), fn ($q) => $q->where('code', 'like', '%'.$request->q.'%'))
            ->orderByDesc('created_at')->paginate(10)->withQueryString();

        return view('lots.index', compact('lots'));
    }

    public function create()
    {
        $this->authorize('create', Lot::class);

        return view('lots.create', [
            'recoltes' => Recolte::with('campagne.parcelle')
                ->where('quantite_disponible_kg', '>', 0)->orderBy('date_recolte')->get(),
        ]);
    }

    public function store(ComposerLotRequest $request, LotService $service)
    {
        $lot = $service->composer($request->user(), $request->validated('lignes'), $request->validated('qualite'));

        return redirect()->route('lots.show', $lot)->with('succes', 'Lot '.$lot->code.' créé.');
    }

    public function show(Lot $lot)
    {
        $this->authorize('view', $lot);

        $lot->load(['recoltes.campagne.parcelle', 'vente']);

        return view('lots.show', [
            'lot' => $lot,
            'ficheDisponible' => Storage::disk('local')->exists(GenererFicheTracabilite::chemin($lot->code)),
        ]);
    }

    public function cloturer(Request $request, Lot $lot, LotService $service)
    {
        $this->authorize('cloturer', $lot);
        $service->cloturer($request->user(), $lot->id);

        return back()->with('succes', 'Lot clôturé : il n\'est plus modifiable.');
    }

    public function vendre(VendreLotRequest $request, Lot $lot, FinanceService $finance)
    {
        $finance->vendreLot($request->user(), $lot->id, $request->validated('acheteur'),
            (float) $request->validated('montant'), $request->validated('date_vente'));

        return back()->with('succes', 'Vente enregistrée.');
    }

    public function genererFiche(Lot $lot)
    {
        $this->authorize('genererFiche', $lot);
        // Exécution immédiate : la fiche est disponible tout de suite, sans worker de queue.
        GenererFicheTracabilite::dispatchSync($lot);

        return back()->with('succes', 'Fiche de traçabilité générée : vous pouvez la télécharger.');
    }

    public function telechargerFiche(Request $request, Lot $lot)
    {
        $this->authorize('genererFiche', $lot);
        $chemin = GenererFicheTracabilite::chemin($lot->code);
        abort_unless(Storage::disk('local')->exists($chemin), 404);

        if ($request->boolean('apercu')) {
            return response(Storage::disk('local')->get($chemin), 200, [
                'Content-Type' => 'text/html; charset=utf-8',
                'Content-Disposition' => 'inline; filename="'.$lot->code.'.html"',
            ]);
        }

        return Storage::disk('local')->download($chemin, $lot->code.'.html');
    }

    public function predictions(Lot $lot, PredictionService $service)
    {
        $this->authorize('view', $lot);

        return view('lots.prediction-results', [
            'lot' => $lot,
            'quantityPred' => $service->predictHarvestQuantity($lot->id),
            'revenuePred' => $service->predictPotentialRevenue($lot->id),
            'stockRisk' => $service->predictStockRisk($lot->id),
            'qualityPred' => $service->predictLotQuality($lot->id),
            'decisionPred' => $service->predictManagementDecision($lot->id),
        ]);
    }

    public function predictQuantity(Lot $lot)
    {
        $this->authorize('view', $lot);
        $service = new PredictionService;
        $prediction = $service->predictHarvestQuantity($lot->id);

        return response()->json([
            'success' => true,
            'lot_code' => $lot->code,
            'prediction' => $prediction,
        ]);
    }

    public function predictRevenue(Lot $lot)
    {
        $this->authorize('view', $lot);
        $service = new PredictionService;
        $prediction = $service->predictPotentialRevenue($lot->id);

        return response()->json([
            'success' => true,
            'lot_code' => $lot->code,
            'prediction' => $prediction,
        ]);
    }

    public function predictStockRisk(Lot $lot)
    {
        $this->authorize('view', $lot);
        $service = new PredictionService;
        $prediction = $service->predictStockRisk($lot->id);

        return response()->json([
            'success' => true,
            'lot_code' => $lot->code,
            'prediction' => $prediction,
        ]);
    }

    public function predictQuality(Lot $lot)
    {
        $this->authorize('view', $lot);
        $service = new PredictionService;
        $prediction = $service->predictLotQuality($lot->id);

        return response()->json([
            'success' => true,
            'lot_code' => $lot->code,
            'prediction' => $prediction,
        ]);
    }

    public function predictDecision(Lot $lot)
    {
        $this->authorize('view', $lot);
        $service = new PredictionService;
        $prediction = $service->predictManagementDecision($lot->id);

        return response()->json([
            'success' => true,
            'lot_code' => $lot->code,
            'prediction' => $prediction,
        ]);
    }
}
