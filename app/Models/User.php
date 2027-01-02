<?php

namespace App\Models;

use App\Domain\Identity\Events\RoleChanged;
use App\Notifications\VerifyAccountEmail;
use App\Services\SamplePeople;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'phone', 'locale',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed', 'email_verification_required' => 'boolean',
        ];
    }

    public function routeNotificationForMail($notification = null): ?string
    {
        // Sample Gmail addresses may belong to unrelated people.
        return SamplePeople::number($this->email, $this->phone) === null ? $this->email : null;
    }

    public function sendEmailVerificationNotification(): void
    {
        if (in_array(config('mail.default'), ['log', 'array']) && ! app()->runningUnitTests()) {
            abort(503);
        }
        $this->notify((new VerifyAccountEmail)->locale($this->locale)->afterCommit());
    }

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    public function memberships()
    {
        return $this->hasMany(AssociationMember::class);
    }

    public function officerAssociationId(): ?int
    {
        return $this->role->name === 'association' ? $this->memberships()->where(['status' => 'active', 'position' => 'officer'])->value('association_id') : null;
    }

    public function assignRole(Role $role, ?int $actor): void
    {
        DB::transaction(function () use ($role, $actor) {
            $this->role()->associate($role);
            $this->save();
            event(new RoleChanged($this->id, $actor, $role->name));
        });
    }
}
