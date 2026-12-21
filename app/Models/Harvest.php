<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Harvest extends Model
{
    use HasFactory;

    protected $fillable = ['crop_season_id', 'harvested_on', 'quantity_kg', 'price_per_kg_centavos'];

    protected $casts = ['harvested_on' => 'date', 'quantity_kg' => 'decimal:4', 'price_per_kg_centavos' => 'integer'];

    public function cropSeason()
    {
        return $this->belongsTo(CropSeason::class);
    }
}
