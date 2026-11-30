<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Sesizare extends Model
{
    protected $table = 'sesizare';
    protected $primaryKey = 'id_sesizare';
    public $timestamps = false;

    protected $fillable = [
        'id_echipament',
        'id_operator',
        'descriere_problema',
        'raportata_la',
    ];
}