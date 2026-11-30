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
        'type',
        'quantite_ml',
        'stock_avant',
        'stock_apres',
        'commentaire',
    ];

    protected function casts(): array
    {
        return [
            'quantite_ml' => 'decimal:2',
            'stock_avant' => 'decimal:2',
            'stock_apres' => 'decimal:2',
        ];
    }

    public function stock(): BelongsTo
    {
        return $this->belongsTo(AlcoolStock::class, 'alcool_stock_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isEntree(): bool
    {
        return $this->type === 'entree';
    }
}
