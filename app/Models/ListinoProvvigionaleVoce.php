<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Percentuale di una voce di compenso di un listino provvigionale. */
class ListinoProvvigionaleVoce extends Model
{
    public function getConnectionName(): ?string
    {
        return config('unico-core.connection');
    }

    protected $table = 'listini_provvigionali_voci';

    protected $guarded = ['id'];

    protected $casts = [
        'percentuale' => 'decimal:4',
        'precaricato' => 'decimal:1',
    ];

    public function listino(): BelongsTo
    {
        return $this->belongsTo(ListinoProvvigionale::class, 'listino_provvigionale_id');
    }
}
