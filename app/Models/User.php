<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasTenants;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;

/**
 * Usuarios del panel web:
 *  - es_admin = true → administran la plataforma (panel /admin).
 *  - negocio_id      → dueño o encargado de una refaccionaria (panel /negocio/{slug}).
 * Los clientes finales (transportistas) NO son usuarios de esta tabla: entran por la app móvil.
 */
#[Fillable(['name', 'email', 'password', 'negocio_id'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, HasTenants
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'es_admin' => 'boolean',
        ];
    }

    public function negocio(): BelongsTo
    {
        return $this->belongsTo(Negocio::class);
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return match ($panel->getId()) {
            'admin' => (bool) $this->es_admin,
            'negocio' => $this->negocio_id !== null,
            default => false,
        };
    }

    /** Negocios a los que el usuario puede entrar (hoy: solo el suyo). */
    public function getTenants(Panel $panel): Collection
    {
        return collect([$this->negocio])->filter();
    }

    public function canAccessTenant(Model $tenant): bool
    {
        return $tenant instanceof Negocio && $tenant->getKey() === $this->negocio_id;
    }
}
