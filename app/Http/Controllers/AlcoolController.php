<?php

namespace App\Http\Controllers;

use App\Models\AlcoolMouvement;
use App\Models\AlcoolStock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AlcoolController extends Controller
{
    public function index(Request $request)
    {
        $stock = AlcoolStock::actuel();

        $mouvements = AlcoolMouvement::query()
            ->with('user')
            ->where('alcool_stock_id', $stock->id)
            ->when($request->filled('type') && in_array($request->string('type')->toString(), ['entree', 'sortie'], true), function ($query) use ($request) {
                $query->where('type', $request->string('type'));
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('alcool.index', compact('stock', 'mouvements'));
    }

    public function storeEntree(Request $request)
    {
        $validated = $request->validate([
            'quantite' => ['required', 'numeric', 'gt:0'],
            'commentaire' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $this->enregistrerMouvement('entree', (float) $validated['quantite'], $validated['commentaire'] ?? null);
        } catch (ValidationException $e) {
            return redirect()
                ->route('alcool.index')
                ->withInput()
                ->withErrors($e->errors())
                ->with('alcool_modal', 'entree');
        }

        return redirect()
            ->route('alcool.index')
            ->with('success', 'Entrée d’alcool enregistrée.');
    }

    public function storeSortie(Request $request)
    {
        $validated = $request->validate([
            'quantite' => ['required', 'numeric', 'gt:0'],
            'commentaire' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $this->enregistrerMouvement('sortie', (float) $validated['quantite'], $validated['commentaire'] ?? null);
        } catch (ValidationException $e) {
            return redirect()
                ->route('alcool.index')
                ->withInput()
                ->withErrors($e->errors())
                ->with('alcool_modal', 'sortie');
        }

        return redirect()
            ->route('alcool.index')
            ->with('success', 'Sortie d’alcool enregistrée.');
    }

    private function enregistrerMouvement(string $type, float $quantiteMl, ?string $commentaire): void
    {
        $quantiteMl = round($quantiteMl, 2);

        DB::transaction(function () use ($type, $quantiteMl, $commentaire) {
            $stock = AlcoolStock::query()->lockForUpdate()->first() ?? AlcoolStock::actuel();
            $stockAvant = (float) $stock->stock_ml;

            if ($type === 'sortie' && $stockAvant < $quantiteMl) {
                throw ValidationException::withMessages([
                    'quantite' => sprintf(
                        'Stock insuffisant : %s ml demandés, %s ml disponibles.',
                        number_format($quantiteMl, 0, ',', ' '),
                        number_format($stockAvant, 0, ',', ' ')
                    ),
                ]);
            }

            $stockApres = $type === 'entree'
                ? round($stockAvant + $quantiteMl, 2)
                : round($stockAvant - $quantiteMl, 2);

            $stock->update(['stock_ml' => $stockApres]);

            AlcoolMouvement::query()->create([
                'alcool_stock_id' => $stock->id,
                'user_id' => auth()->id(),
                'type' => $type,
                'quantite_ml' => $quantiteMl,
                'stock_avant' => $stockAvant,
                'stock_apres' => $stockApres,
                'commentaire' => $commentaire,
            ]);
        });
    }
}
