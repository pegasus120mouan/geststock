<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AlcoolStock extends Model
{
    protected $table = 'alcool_stocks';

    protected $fillable = [
        'nom',
        'stock_ml',
        'seuil_alerte_ml',
    ];

    protected function casts(): array
    {
        return [
            'stock_ml' => 'decimal:2',
            'seuil_alerte_ml' => 'decimal:2',
        ];
    }

    public static function actuel(): self
    {
        return static::query()->firstOrCreate([], [
            'nom' => 'Alcool éthylique',
            'stock_ml' => 0,
            'seuil_alerte_ml' => 100,
        ]);
    }

    public function mouvements(): HasMany
    {
        return $this->hasMany(AlcoolMouvement::class)->latest();
    }

    public function isSousSeuilAlerte(): bool
    {
        $seuil = (float) $this->seuil_alerte_ml;

        if ($seuil <= 0) {
            $seuil = 100;
        }

        return (float) $this->stock_ml <= $seuil;
    }

    public static function appliquerMouvementFormat(AlcoolFormat $format, string $type, int $nombre, ?string $commentaire = null): void
    {
        if (! in_array($type, ['entree', 'sortie'], true) || $nombre < 1) {
            return;
        }

        DB::transaction(function () use ($format, $type, $nombre, $commentaire) {
            $format = AlcoolFormat::query()->lockForUpdate()->findOrFail($format->id);
            $quantiteMl = round($format->volumeMl() * $nombre, 2);
            $stock = static::query()->lockForUpdate()->first() ?? static::actuel();
            $stockAvant = (float) $stock->stock_ml;
            $stockAvantNombre = (int) $format->stock;
            $delta = $type === 'entree' ? $nombre : -$nombre;
            $stockApresNombre = $stockAvantNombre + $delta;

            if ($stockApresNombre < 0) {
                $message = sprintf(
                    'Stock d’alcool insuffisant pour le format %s : %s demandés, %s disponibles.',
                    $format->quantiteLabel(),
                    number_format($nombre, 0, ',', ' '),
                    number_format($stockAvantNombre, 0, ',', ' ')
                );

                throw ValidationException::withMessages([
                    'statut' => $message,
                    'lignes_alcool' => $message,
                ]);
            }

            $stockApres = $type === 'entree'
                ? round($stockAvant + $quantiteMl, 2)
                : max(0, round($stockAvant - $quantiteMl, 2));

            $stock->update(['stock_ml' => $stockApres]);
            $format->update(['stock' => $stockApresNombre]);

            AlcoolMouvement::query()->create([
                'alcool_stock_id' => $stock->id,
                'user_id' => auth()->id(),
                'alcool_format_id' => $format->id,
                'nombre' => $nombre,
                'prix_unitaire' => $format->prix,
                'montant' => round((float) $format->prix * $nombre, 2),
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
