<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
}
