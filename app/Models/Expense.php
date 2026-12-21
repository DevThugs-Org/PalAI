<?php

namespace App\Models;

use App\Domain\Farming\Enums\ExpenseCategory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    use HasFactory;

    protected $fillable = ['crop_season_id', 'category', 'amount_centavos', 'spent_on', 'description'];

    protected $casts = ['category' => ExpenseCategory::class, 'amount_centavos' => 'integer', 'spent_on' => 'date'];

    public function cropSeason()
    {
        return $this->belongsTo(CropSeason::class);
    }
}
