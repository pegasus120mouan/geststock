<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AlcoolMouvement extends Model
{
    protected $table = 'alcool_mouvements';

    protected $fillable = [
        'alcool_stock_id',
        'user_id',
        'alcool_format_id',
        'nombre',
        'prix_unitaire',
        'montant',
        'type',
        'quantite_ml',
        'stock_avant',
        'stock_apres',
        'stock_avant_nombre',
        'stock_apres_nombre',
        'commentaire',
    ];

    protected function casts(): array
    {
        return [
            'nombre' => 'integer',
            'prix_unitaire' => 'decimal:2',
            'montant' => 'decimal:2',
            'quantite_ml' => 'decimal:2',
            'stock_avant' => 'decimal:2',
            'stock_apres' => 'decimal:2',
            'stock_avant_nombre' => 'integer',
            'stock_apres_nombre' => 'integer',
        ];
    }

    public function stock(): BelongsTo
    {
        return $this->belongsTo(AlcoolStock::class, 'alcool_stock_id');
    }

    public function format(): BelongsTo
    {
        return $this->belongsTo(AlcoolFormat::class, 'alcool_format_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isEntree(): bool
    {
        return $this->type === 'entree';
    }

    public function formatLabel(): string
    {
        return $this->format?->quantiteLabel() ?? '—';
    }

    public function nombreAffiche(): string
    {
        if ($this->nombre) {
            return (string) $this->nombre;
        }

        return $this->nombreDepuisMl((float) $this->quantite_ml);
    }

    public function stockAvantNombre(): string
    {
        if ($this->alcool_format_id) {
            return (string) (int) $this->stock_avant_nombre;
        }

        return $this->nombreDepuisMl((float) $this->stock_avant);
    }

    public function stockApresNombre(): string
    {
        if ($this->alcool_format_id) {
            return (string) (int) $this->stock_apres_nombre;
        }

        return $this->nombreDepuisMl((float) $this->stock_apres);
    }

    private function nombreDepuisMl(float $volumeMl): string
    {
        return rtrim(rtrim(number_format($volumeMl, 2, ',', ' '), '0'), ',');
    }
}
