<?php

namespace App\Http\Controllers;

use App\Models\AlcoolFormat;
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

        $ordreFormats = fn ($query) => $query
            ->orderByRaw("CASE WHEN unite = 'litre' THEN 1 ELSE 0 END")
            ->orderBy('quantite');

        $formats = AlcoolFormat::query()->actif()->tap($ordreFormats)->get();
        $stockParFormat = AlcoolFormat::query()->tap($ordreFormats)->get();

        $mouvements = AlcoolMouvement::query()
            ->with(['user', 'format'])
            ->where('alcool_stock_id', $stock->id)
            ->when($request->filled('type') && in_array($request->string('type')->toString(), ['entree', 'sortie'], true), function ($query) use ($request) {
                $query->where('type', $request->string('type'));
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('alcool.index', compact('stock', 'mouvements', 'formats', 'stockParFormat'));
    }

    public function storeEntree(Request $request)
    {
        try {
            $validated = $request->validate([
                'alcool_format_id' => ['required', 'integer', 'exists:alcool_formats,id'],
                'quantite' => ['required', 'integer', 'min:1'],
            ], [
                'alcool_format_id.required' => 'Choisissez un format.',
                'quantite.required' => 'Indiquez la quantité.',
                'quantite.min' => 'La quantité doit être au moins 1.',
            ]);
        } catch (ValidationException $e) {
            return redirect()
                ->route('alcool.index')
                ->withInput()
                ->withErrors($e->errors())
                ->with('alcool_modal', 'entree');
        }

        $format = AlcoolFormat::query()->actif()->find($validated['alcool_format_id']);

        if (! $format) {
            return redirect()
                ->route('alcool.index')
                ->withInput()
                ->withErrors(['alcool_format_id' => 'Ce format n’est plus disponible.'])
                ->with('alcool_modal', 'entree');
        }

        $nombre = (int) $validated['quantite'];
        $quantiteMl = round($format->volumeMl() * $nombre, 2);
        $prixUnitaire = (float) $format->prix;
        $montant = round($prixUnitaire * $nombre, 2);

        try {
            $this->enregistrerMouvement(
                'entree',
                $quantiteMl,
                null,
                [
                    'alcool_format_id' => $format->id,
                    'nombre' => $nombre,
                    'prix_unitaire' => $prixUnitaire,
                    'montant' => $montant,
                ]
            );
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

    /**
     * @param  array{alcool_format_id?: int, nombre?: int, prix_unitaire?: float, montant?: float}  $details
     */
    private function enregistrerMouvement(string $type, float $quantiteMl, ?string $commentaire, array $details = []): void
    {
        $quantiteMl = round($quantiteMl, 2);

        DB::transaction(function () use ($type, $quantiteMl, $commentaire, $details) {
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

            $stockAvantNombre = null;
            $stockApresNombre = null;

            if (! empty($details['alcool_format_id']) && ! empty($details['nombre'])) {
                $format = AlcoolFormat::query()->lockForUpdate()->find($details['alcool_format_id']);
                if ($format) {
                    $delta = $type === 'entree'
                        ? (int) $details['nombre']
                        : -(int) $details['nombre'];
                    $stockAvantNombre = (int) $format->stock;
                    $stockApresNombre = $stockAvantNombre + $delta;

                    if ($stockApresNombre < 0) {
                        throw ValidationException::withMessages([
                            'quantite' => 'Stock insuffisant pour ce format.',
                        ]);
                    }

                    $format->update(['stock' => $stockApresNombre]);
                }
            }

            AlcoolMouvement::query()->create([
                'alcool_stock_id' => $stock->id,
                'user_id' => auth()->id(),
                'alcool_format_id' => $details['alcool_format_id'] ?? null,
                'nombre' => $details['nombre'] ?? null,
                'prix_unitaire' => $details['prix_unitaire'] ?? null,
                'montant' => $details['montant'] ?? null,
                'type' => $type,
                'quantite_ml' => $quantiteMl,
                'stock_avant' => $stockAvant,
                'stock_apres' => $stockApres,
                'stock_avant_nombre' => $stockAvantNombre,
                'stock_apres_nombre' => $stockApresNombre,
                'commentaire' => $commentaire,
            ]);
        });
    }
}
