<?php

namespace App\Models;

use App\Support\Labels;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'role', 'nurse_id', 'ward_id', 'state_id', 'facility_id', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return filled($this->role) && $this->is_active;
    }

    public function nurse(): BelongsTo
    {
        return $this->belongsTo(Nurse::class);
    }

    public function ward(): BelongsTo
    {
        return $this->belongsTo(Ward::class);
    }

    public function state(): BelongsTo
    {
        return $this->belongsTo(State::class);
    }

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }

    /**
     * Geographic level the user works at: a facility (and its sub-facilities), a state JKN, or the whole country (KKM).
     */
    public function regionLevel(): string
    {
        return match (true) {
            filled($this->facility_id) => 'fasiliti',
            filled($this->state_id) => 'negeri',
            default => 'kebangsaan',
        };
    }

    public function regionLabel(): string
    {
        return match ($this->regionLevel()) {
            'fasiliti' => 'Fasiliti: '.($this->facility?->name ?? '-'),
            'negeri' => 'JKN: '.($this->state?->name ?? '-'),
            default => 'Seluruh negara (KKM)',
        };
    }

    public function isRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    /**
     * Accounts of the TPC module only: private facilities, the TPC unit and the registrar. They never see nurse records.
     */
    public function isTpcRole(): bool
    {
        return $this->isRole('fasiliti', 'unit_tpc', 'pendaftar');
    }

    /**
     * Accounts that work on applications only, never on nurse records.
     */
    public function handlesApplications(): bool
    {
        return $this->isTpcRole() || $this->isRole('unit_apc');
    }

    /**
     * Change what the account may do, in both places that keep its role.
     */
    public function assumeRole(string $role): void
    {
        $this->forceFill(['role' => $role])->save();
        $this->syncRoles([Role::findOrCreate($role)]);
    }

    public function roleLabel(): string
    {
        return Labels::ROLES[$this->role] ?? (string) $this->role;
    }
}
