<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Association extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'municipality', 'province', 'contact', 'address', 'latitude', 'longitude'];

    protected $casts = ['latitude' => 'decimal:7', 'longitude' => 'decimal:7', 'location_confirmed' => 'boolean'];

    public function located(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    public function members()
    {
        return $this->hasMany(AssociationMember::class);
    }

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }

    public function subscribed(): bool
    {
        return $this->subscriptions()->where('status', 'active')->where('starts_on', '<=', today())->where('ends_on', '>=', today()->toDateString())->exists();
    }
}
