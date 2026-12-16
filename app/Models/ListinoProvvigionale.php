<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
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

    /** Voci di compenso per prodotto (id di `tipoprodotto`) dei listini all'1%. */
    public const VOCI_PER_PRODOTTO = [
        7 => ['standard', 'special'],
        9 => ['standard', 'special'],
        16 => ['banca'],
        13 => ['banca', 'mediazione', 'polizza'],
        5 => ['consulenza'],
        15 => ['premio', 'brokeraggio'],
    ];

    /**
     * Listini con tutte le voci all'1%, uno per prodotto (creati se mancano): il punto di partenza di un produttore nuovo.
     *
     * @return Collection<int, self>
     */
    public static function listiniUnPercento(): Collection
    {
        return collect(self::VOCI_PER_PRODOTTO)->map(function (array $voci, int $tipoprodottoId) {
            $listino = self::firstOrCreate(
                ['code' => 'UNO-'.$tipoprodottoId, 'coordinamento' => false],
                [
                    'name' => (TipoProdotto::find($tipoprodottoId)?->name ?? 'Prodotto '.$tipoprodottoId).' 1%',
                    'tipoprodotto_id' => $tipoprodottoId,
                    'value' => 1,
                    'is_active' => true,
                ],
            );

            foreach ($voci as $voce) {
                ListinoProvvigionaleVoce::firstOrCreate(
                    ['listino_provvigionale_id' => $listino->id, 'voce' => $voce],
                    ['percentuale' => 1, 'precaricato' => 0],
                );
            }

            return $listino;
        })->values();
    }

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
