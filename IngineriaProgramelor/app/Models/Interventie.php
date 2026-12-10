<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Interventie extends Model
{
    public const STARE_IN_LUCRU = 'in_lucru';
    public const STARE_IN_ASTEPTARE = 'in_asteptare';
    public const STARE_FINALIZATA = 'finalizata';

    protected $table = 'interventie';

    protected $primaryKey = 'id_interventie';

    public $incrementing = true;

    protected $keyType = 'int';

    public $timestamps = false;

    protected $fillable = [
        'id_sesizare',
        'id_mecanic',
        'stare',
        'preluata_la',
        'finalizata_la',
        'constatari',
        'lucrari',
    ];

    protected $casts = [
        'id_sesizare' => 'integer',
        'id_mecanic' => 'integer',
        'preluata_la' => 'datetime',
        'finalizata_la' => 'datetime',
    ];

    public function sesizare()
    {
        return $this->belongsTo(Sesizare::class, 'id_sesizare', 'id_sesizare');
    }

    public static function getStareBySesizare(int $idSesizare): string
    {
        $stare = DB::table('interventie')
            ->where('id_sesizare', $idSesizare)
            ->orderByDesc('id_interventie')
            ->value('stare');

        return $stare ?? self::STARE_IN_ASTEPTARE;
    }
}
