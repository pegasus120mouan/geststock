<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AlcoolFormat extends Model
{
    public const SEUIL_ALERTE_NOMBRE = 20;

    protected $fillable = [
        'quantite',
        'unite',
        'prix',
        'stock',
        'statut',
    ];

    protected function casts(): array
    {
        return [
            'quantite' => 'decimal:2',
            'prix' => 'decimal:2',
            'stock' => 'integer',
        ];
    }

    public function isActif(): bool
    {
        return $this->statut === 'actif';
    }

    public function isLitre(): bool
    {
        return $this->unite === 'litre';
    }

    public function volumeMl(): float
    {
        $quantite = (float) $this->quantite;

        return $this->isLitre() ? round($quantite * 1000, 2) : $quantite;
    }

    public function quantiteLabel(): string
    {
        $valeur = rtrim(rtrim(number_format((float) $this->quantite, 2, ',', ' '), '0'), ',');

        return $this->isLitre() ? $valeur.' L' : $valeur.' ml';
    }

    public function uniteLabel(): string
    {
        return $this->isLitre() ? 'Litre' : 'Millilitre (ml)';
    }

    public function isSousSeuilAlerte(): bool
    {
        return $this->isActif() && (int) $this->stock <= self::SEUIL_ALERTE_NOMBRE;
    }

    public function scopeActif($query)
    {
        return $query->where('statut', 'actif');
    }

    public function scopeSousSeuilAlerte($query)
    {
        return $query
            ->actif()
            ->where('stock', '<=', self::SEUIL_ALERTE_NOMBRE);
    }
}
