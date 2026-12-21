<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InputRecord extends Model
{
    use HasFactory;

    protected $fillable = ['farm_activity_id', 'category', 'name', 'quantity', 'unit'];

    protected $casts = ['quantity' => 'decimal:4'];

    public function farmActivity()
    {
        return $this->belongsTo(FarmActivity::class);
    }
}
