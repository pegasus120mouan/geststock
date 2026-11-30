<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CocktailController;
use App\Http\Controllers\CommandeController;
use App\Http\Controllers\CommuneController;
use App\Http\Controllers\CoutLivraisonController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\FlaconController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PrixUnitaireController;
use App\Http\Controllers\ProduitController;
use App\Http\Controllers\AlcoolController;
use App\Http\Controllers\AlcoolFormatController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\UtilisateurController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware(['auth', 'module'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/finance/bilan-mois', [FinanceController::class, 'bilanMois'])->name('finance.bilan-mois');
    Route::get('/finance/statistiques', [FinanceController::class, 'statistiques'])->name('finance.statistiques');

    Route::resource('produits', ProduitController::class)->except(['create']);
    Route::post('/produits/{produit}/prix', [ProduitController::class, 'storePrix'])->name('produits.prix.store');
    Route::put('/produits/{produit}/prix', [ProduitController::class, 'updatePrix'])->name('produits.prix.update');
    Route::put('/produits/{produit}/seuil-alerte', [ProduitController::class, 'updateSeuil'])->name('produits.seuil.update');
    Route::resource('flacons', FlaconController::class)->except(['show', 'create']);
    Route::resource('cocktails', CocktailController::class);

    Route::get('/stock/entrees', [StockController::class, 'entrees'])->name('stock.entrees');
    Route::post('/stock/entrees', [StockController::class, 'storeEntree'])->name('stock.entrees.store');
    Route::get('/stock/sorties', [StockController::class, 'sorties'])->name('stock.sorties');

    Route::get('/alcool', [AlcoolController::class, 'index'])->name('alcool.index');
    Route::post('/alcool/entrees', [AlcoolController::class, 'storeEntree'])->name('alcool.entrees.store');
    Route::post('/alcool/sorties', [AlcoolController::class, 'storeSortie'])->name('alcool.sorties.store');
    Route::get('/alcool/formats', [AlcoolFormatController::class, 'index'])->name('alcool.formats.index');
    Route::post('/alcool/formats', [AlcoolFormatController::class, 'store'])->name('alcool.formats.store');
    Route::put('/alcool/formats/{alcoolFormat}', [AlcoolFormatController::class, 'update'])->name('alcool.formats.update');
    Route::delete('/alcool/formats/{alcoolFormat}', [AlcoolFormatController::class, 'destroy'])->name('alcool.formats.destroy');

    Route::get('/commandes', [CommandeController::class, 'index'])->name('commandes.index');
    Route::post('/commandes/cocktails', [CocktailController::class, 'storeFromCommande'])->name('commandes.cocktails.store');
    Route::post('/commandes', [CommandeController::class, 'store'])->name('commandes.store');
    Route::get('/commandes/{commande}', [CommandeController::class, 'show'])->name('commandes.show');
    Route::put('/commandes/{commande}', [CommandeController::class, 'update'])->name('commandes.update');
    Route::patch('/commandes/{commande}/statut', [CommandeController::class, 'updateStatut'])->name('commandes.statut');
    Route::post('/commandes/{commande}/envoyer-ovl', [CommandeController::class, 'envoyerOvl'])->name('commandes.envoyer-ovl');

    Route::get('/prix-unitaires', [PrixUnitaireController::class, 'index'])->name('prix-unitaires.index');
    Route::post('/prix-unitaires', [PrixUnitaireController::class, 'store'])->name('prix-unitaires.store');
    Route::delete('/prix-unitaires/parfums/{produit}', [PrixUnitaireController::class, 'retirerParfumCategorie'])->name('prix-unitaires.produits.retirer-categorie');
    Route::get('/prix-unitaires/{prixUnitaire}', [PrixUnitaireController::class, 'show'])->name('prix-unitaires.show');
    Route::put('/prix-unitaires/{prixUnitaire}', [PrixUnitaireController::class, 'update'])->name('prix-unitaires.update');
    Route::post('/prix-unitaires/{prixUnitaire}/produits', [PrixUnitaireController::class, 'attachProduit'])->name('prix-unitaires.produits.attach');
    Route::delete('/prix-unitaires/{prixUnitaire}/produits/{produit}', [PrixUnitaireController::class, 'detachProduit'])->name('prix-unitaires.produits.detach');
    Route::delete('/prix-unitaires/{prixUnitaire}', [PrixUnitaireController::class, 'destroy'])->name('prix-unitaires.destroy');

    Route::resource('communes', CommuneController::class)->except(['show', 'create', 'edit']);
    Route::resource('couts-livraison', CoutLivraisonController::class)->except(['show', 'create', 'edit']);

    Route::resource('utilisateurs', UtilisateurController::class)->except(['show']);
});


