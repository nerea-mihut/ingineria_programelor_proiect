<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Echipament extends Model
{
    protected $table = 'echipament';
    protected $primaryKey = 'id_echipament';
    public $timestamps = false;

    protected $fillable = [
        'denumire',
        'hala',
        'prioritate',
        'pozitie_x',
        'pozitie_y',
    ];

    protected function casts(): array
    {
        return [
            'prioritate' => 'integer',
            'pozitie_x'  => 'decimal:2',
            'pozitie_y'  => 'decimal:2',
        ];
    }

    /**
     * Sesizările înregistrate pentru acest echipament.
     */
    public function sesizari(): HasMany
    {
        return $this->hasMany(Sesizare::class, 'id_echipament', 'id_echipament');
    }
}