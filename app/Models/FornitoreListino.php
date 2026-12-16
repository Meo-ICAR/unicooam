<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Listino provvigionale assegnato a un produttore: unicofinance applica quello del prodotto della pratica. */
class FornitoreListino extends Model
{
    public function getConnectionName(): ?string
    {
        return config('unico-core.connection');
    }

    protected $table = 'fornitori_listini_provvigionali';

    protected $guarded = ['id'];

    protected $casts = [
        'predefinito' => 'boolean',
    ];

    public function fornitore(): BelongsTo
    {
        return $this->belongsTo(Fornitore::class, 'fornitori_id');
    }

    public function listino(): BelongsTo
    {
        return $this->belongsTo(ListinoProvvigionale::class, 'listino_provvigionale_id');
    }
}
