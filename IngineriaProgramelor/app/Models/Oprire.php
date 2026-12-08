<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class Oprire extends Model
{
    protected $table = 'oprire';
    protected $primaryKey = 'id_oprire';
    public $timestamps = false;

    protected $fillable = [
        'id_sesizare',
        'oprita_la',
        'reluata_la',
        'executa_comanda',
        'necesita_reparatie',
    ];

    protected function casts(): array
    {
        return [
            'id_sesizare'        => 'integer',
            'oprita_la'          => 'datetime',
            'reluata_la'         => 'datetime',
            'executa_comanda'    => 'boolean',  # in baza de date e tinyint!
            'necesita_reparatie' => 'boolean',  # in baza de date e tinyint!
        ];
    }

    /**
     * Sesizarea de care este legată această oprire.
     */
    public function sesizare(): BelongsTo
    {
        return $this->belongsTo(Sesizare::class, 'id_sesizare', 'id_sesizare');
    }

    /**
     * Acces rapid la echipament prin intermediul sesizării ($oprire->echipament).
     */
    protected function echipament(): Attribute
    {
        return Attribute::get(fn () => $this->sesizare?->echipament);
    }

    /**
     * Calculează durata de nefuncționare (inclusiv pe parcursul mai multor zile).
     */
    public function durataFormatata(): string
    {
        if (!$this->oprita_la) {
            return '—';
        }

        $sfarsit = $this->reluata_la ?? Carbon::now();
        $interval = $this->oprita_la->diff($sfarsit);

        $parti = [];
        if ($interval->days > 0) {
            $parti[] = $interval->days . ($interval->days === 1 ? ' zi' : ' zile');
        }
        if ($interval->h > 0) {
            $parti[] = $interval->h . ($interval->h === 1 ? ' oră' : ' ore');
        }
        $parti[] = $interval->i . ' min';

        return implode(', ', $parti);
    }
}