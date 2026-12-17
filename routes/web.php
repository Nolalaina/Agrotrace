<?php

use App\Http\Controllers\ActiviteController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\CampagneController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\IntrantController;
use App\Http\Controllers\LotController;
use App\Http\Controllers\NFTController;
use App\Http\Controllers\ParcelleController;
use App\Http\Controllers\RecolteController;
use App\Http\Controllers\TokenController;
use App\Http\Controllers\TracabilitePublicController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));

// Module personnel : traçabilité publique (QR code), sans authentification
Route::get('/tracabilite/{code}', [TracabilitePublicController::class, 'show'])->name('tracabilite.public');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:5,1');  // 5 attempts per 1 minute
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:5,1');  // 5 attempts per 1 minute
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::resource('parcelles', ParcelleController::class)->except(['show']);
    Route::resource('campagnes', CampagneController::class)->except(['show']);
    Route::resource('activites', ActiviteController::class)->only(['index', 'create', 'store']);
    Route::resource('recoltes', RecolteController::class)->only(['index', 'create', 'store', 'destroy']);

    Route::get('/intrants', [IntrantController::class, 'index'])->name('intrants.index');
    Route::post('/intrants', [IntrantController::class, 'store'])->name('intrants.store');
    Route::post('/intrants/{intrant}/mouvements', [IntrantController::class, 'mouvement'])->name('intrants.mouvement');

    Route::resource('lots', LotController::class)->only(['index', 'create', 'store', 'show']);
    Route::post('/lots/{lot}/cloturer', [LotController::class, 'cloturer'])->name('lots.cloturer');
    Route::post('/lots/{lot}/vendre', [LotController::class, 'vendre'])->name('lots.vendre');
    Route::post('/lots/{lot}/fiche', [LotController::class, 'genererFiche'])->name('lots.fiche.generer');
    Route::get('/lots/{lot}/fiche', [LotController::class, 'telechargerFiche'])->name('lots.fiche.telecharger');

    // Token economy routes
    Route::get('/tokens/resume', [TokenController::class, 'resume'])->name('tokens.resume');
    Route::post('/lots/{lot}/earn-organic', [TokenController::class, 'earnOrganic'])->name('lots.earn.organic');
    Route::post('/lots/{lot}/earn-water', [TokenController::class, 'earnWater'])->name('lots.earn.water');
    Route::post('/lots/{lot}/earn-labor', [TokenController::class, 'earnLabor'])->name('lots.earn.labor');
    Route::post('/lots/{lot}/redeem', [TokenController::class, 'redeem'])->name('lots.redeem');
    Route::get('/lots/{lot}/can-redeem', [TokenController::class, 'canRedeem'])->name('lots.can.redeem');

    // Prédictions ML AgroTrace
    Route::get('/lots/{lot}/prediction/quantity', [LotController::class, 'predictQuantity'])->name('lots.predict.quantity');
    Route::get('/lots/{lot}/prediction/revenue', [LotController::class, 'predictRevenue'])->name('lots.predict.revenue');
    Route::get('/lots/{lot}/prediction/stock-risk', [LotController::class, 'predictStockRisk'])->name('lots.predict.stock_risk');
    Route::get('/lots/{lot}/prediction/quality', [LotController::class, 'predictQuality'])->name('lots.predict.quality');
    Route::get('/lots/{lot}/prediction/decision', [LotController::class, 'predictDecision'])->name('lots.predict.decision');
    Route::get('/lots/{lot}/predictions', [LotController::class, 'predictions'])->name('lots.predictions');

    // NFT certificate routes
    Route::post('/lots/{lot}/generate-nft', [NFTController::class, 'generate'])->name('lots.generate.nft');
    Route::get('/certificates/verify/{tokenId}', [NFTController::class, 'verify'])->name('certificates.verify');
    Route::get('/certificates/stats', [NFTController::class, 'stats'])->name('certificates.stats');

    Route::get('/finances', [FinanceController::class, 'index'])->middleware('role:admin,responsable')->name('finances.index');

    Route::middleware('role:admin')->group(function () {
        Route::get('/utilisateurs', [UserController::class, 'index'])->name('users.index');
        Route::post('/utilisateurs', [UserController::class, 'store'])->name('users.store');
        Route::delete('/utilisateurs/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    });
});
