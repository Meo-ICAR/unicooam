<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Unico\Core\Models\TipoProdotto;

/** Budget stimato di un produttore per prodotto e anno (tabella `fornitori_budget` del core). */
class FornitoreBudget extends Model
{
    public function getConnectionName(): ?string
    {
        return config('unico-core.connection');
    }

    protected $table = 'fornitori_budget';

    protected $guarded = ['id'];

    protected $casts = [
        'anno' => 'integer',
        'importo' => 'decimal:2',
    ];

    public function fornitore(): BelongsTo
    {
        return $this->belongsTo(Fornitore::class, 'fornitori_id');
    }

    public function tipoprodotto(): BelongsTo
    {
        return $this->belongsTo(TipoProdotto::class, 'tipoprodotto_id');
    }
}
