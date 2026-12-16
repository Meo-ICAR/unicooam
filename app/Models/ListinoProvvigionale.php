<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Unico\Core\Models\TipoProdotto;

/**
 * Listino provvigionale di un prodotto (tabella del core, applicata da unicofinance): ha una o più voci
 * (standard e special per cessione e delega, banca/mediazione/polizza per il mutuo...).
 */
class ListinoProvvigionale extends Model
{
    public function getConnectionName(): ?string
    {
        return config('unico-core.connection');
    }

    protected $table = 'listini_provvigionali';

    protected $guarded = ['id'];

    protected $casts = [
        'coordinamento' => 'boolean',
        'is_active' => 'boolean',
        'value' => 'decimal:4',
    ];

    public function tipoprodotto(): BelongsTo
    {
        return $this->belongsTo(TipoProdotto::class, 'tipoprodotto_id');
    }

    public function voci(): HasMany
    {
        return $this->hasMany(ListinoProvvigionaleVoce::class, 'listino_provvigionale_id');
    }

    /** Percentuale di una voce (es. «standard»), nulla se il listino non la prevede. */
    public function percentuale(string $voce): ?float
    {
        $riga = $this->voci->firstWhere('voce', $voce);

        return $riga === null ? null : (float) $riga->percentuale;
    }
}
