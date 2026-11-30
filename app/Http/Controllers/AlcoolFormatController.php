<?php

namespace App\Http\Controllers;

use App\Models\AlcoolFormat;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AlcoolFormatController extends Controller
{
    public function index(Request $request)
    {
        $formats = AlcoolFormat::query()
            ->when($request->filled('q'), function ($query) use ($request) {
                $q = '%'.$request->string('q').'%';
                $query->where(function ($inner) use ($q) {
                    $inner->where('unite', 'like', $q)
                        ->orWhere('quantite', 'like', $q);
                });
            })
            ->when($request->filled('unite') && in_array($request->string('unite')->toString(), ['ml', 'litre'], true), function ($query) use ($request) {
                $query->where('unite', $request->string('unite'));
            })
            ->orderByRaw("CASE WHEN unite = 'litre' THEN 1 ELSE 0 END")
            ->orderBy('quantite')
            ->paginate(20)
            ->withQueryString();

        return view('alcool.formats', compact('formats'));
    }

    public function store(Request $request)
    {
        $validated = $this->donneesValidees($request);

        AlcoolFormat::query()->create($validated);

        return redirect()
            ->route('alcool.formats.index')
            ->with('success', 'Format enregistré.');
    }

    public function update(Request $request, AlcoolFormat $alcoolFormat)
    {
        $validated = $this->donneesValidees($request, $alcoolFormat);

        $alcoolFormat->update($validated);

        return redirect()
            ->route('alcool.formats.index')
            ->with('success', 'Format mis à jour.');
    }

    public function destroy(AlcoolFormat $alcoolFormat)
    {
        $alcoolFormat->delete();

        return redirect()
            ->route('alcool.formats.index')
            ->with('success', 'Format supprimé.');
    }

    /**
     * @return array{quantite: float, unite: string, prix: float, statut: string}
     */
    private function donneesValidees(Request $request, ?AlcoolFormat $format = null): array
    {
        $validated = $request->validate([
            'quantite' => ['required', 'numeric', 'gt:0'],
            'unite' => ['required', Rule::in(['ml', 'litre'])],
            'prix' => ['required', 'numeric', 'min:0'],
            'statut' => ['required', 'in:actif,inactif'],
        ], [
            'quantite.required' => 'Indiquez le volume du format.',
            'quantite.gt' => 'Le volume doit être supérieur à 0.',
            'unite.in' => 'L’unité doit être ml ou litre.',
            'prix.required' => 'Indiquez le prix du format.',
        ]);

        $quantite = round((float) $validated['quantite'], 2);
        $prix = round((float) $validated['prix'], 2);

        $existe = AlcoolFormat::query()
            ->where('unite', $validated['unite'])
            ->where('quantite', $quantite)
            ->when($format, fn ($q) => $q->where('id', '!=', $format->id))
            ->exists();

        if ($existe) {
            throw ValidationException::withMessages([
                'quantite' => 'Ce format existe déjà.',
            ]);
        }

        return [
            'quantite' => $quantite,
            'unite' => $validated['unite'],
            'prix' => $prix,
            'statut' => $validated['statut'],
        ];
    }
}
