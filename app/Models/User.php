<?php

namespace App\Models;

use App\Enums\MedioDeConfirmacion;
use App\Enums\Rol;
use App\Support\Registro\Verificable;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

/**
 * Una cuenta del sitio. Estar en esta tabla no es el permiso: lo que cada quien
 * puede hacer lo dicen sus roles (`Rol`), que se acumulan.
 *
 * Dos puertas, dos sesiones: el panel (`web`, con contraseña, solo Admin) y
 * `/constructores` (guard `constructores`, con un código al correo). Entrar con
 * el código no abre el panel aunque la cuenta sea Admin.
 */
#[Fillable([
    'name', 'apellido', 'email', 'password', 'constructora', 'telefono',
    'declaro_constructor_en', 'aceptado_en', 'aviso_version',
])]
#[Hidden([
    'password', 'remember_token', 'correo_codigo_hash', 'correo_enlace_hash',
    'telefono_codigo_hash', 'acceso_codigo_hash',
])]
class User extends Authenticatable implements FilamentUser, Verificable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /** Los roles son los mismos entre por donde entre la persona. */
    protected string $guard_name = 'web';

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->hasRole(Rol::Admin->value);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'declaro_constructor_en' => 'datetime',
            'aceptado_en' => 'datetime',
            'correo_expira_en' => 'datetime',
            'correo_enviado_en' => 'datetime',
            'correo_verificado_en' => 'datetime',
            'correo_verificado_por' => MedioDeConfirmacion::class,
            'telefono_expira_en' => 'datetime',
            'telefono_enviado_en' => 'datetime',
            'telefono_verificado_en' => 'datetime',
            'acceso_expira_en' => 'datetime',
            'acceso_enviado_en' => 'datetime',
            'avisado_en' => 'datetime',
        ];
    }

    /**
     * @return HasMany<AutorizacionDeSabado, $this>
     */
    public function autorizaciones(): HasMany
    {
        return $this->hasMany(AutorizacionDeSabado::class, 'constructor_id')->orderByDesc('fecha');
    }

    public function nombreCompleto(): string
    {
        return trim($this->name.' '.$this->apellido);
    }

    /** `ConfirmacionDelRegistro` los llama así en los dos registros. */
    public function getNombreAttribute(): ?string
    {
        return $this->name;
    }

    public function getCorreoAttribute(): ?string
    {
        return $this->email;
    }

    public function enlaceDeCorreo(string $token): string
    {
        return route('constructores.enlace', ['usuario' => $this->id, 'token' => $token]);
    }

    public function tieneCorreo(): bool
    {
        return filled($this->email);
    }

    public function tieneTelefono(): bool
    {
        return filled($this->telefono);
    }

    public function correoVerificado(): bool
    {
        return $this->correo_verificado_en !== null;
    }

    public function telefonoVerificado(): bool
    {
        return $this->telefono_verificado_en !== null;
    }

    public function correoVencido(): bool
    {
        return $this->correo_expira_en === null || $this->correo_expira_en->isPast();
    }

    public function telefonoVencido(): bool
    {
        return $this->telefono_expira_en === null || $this->telefono_expira_en->isPast();
    }

    public function accesoVencido(): bool
    {
        return $this->acceso_expira_en === null || $this->acceso_expira_en->isPast();
    }

    /** Correo y celular verificados. */
    public function estaVerificado(): bool
    {
        return $this->correoVerificado() && $this->telefonoVerificado();
    }

    /**
     * Un registro de `/constructores` a medias: solo es constructor y le falta
     * verificar. Se puede volver a llenar y todavía no entra a ningún lado.
     */
    public function esRegistroPendiente(): bool
    {
        return ! $this->estaVerificado()
            && $this->roles->pluck('name')->all() === [Rol::Constructor->value];
    }

    public function puedeEntrarComoConstructor(): bool
    {
        return $this->hasRole(Rol::Constructor->value) && ! $this->esRegistroPendiente();
    }

    /**
     * Los constructores a cuyo nombre se puede pedir un permiso.
     *
     * @param  Builder<User>  $query
     */
    #[Scope]
    protected function constructores(Builder $query): void
    {
        $query->role(Rol::Constructor->value)->where(fn (Builder $q): Builder => $q
            ->where(fn (Builder $v): Builder => $v->whereNotNull('correo_verificado_en')->whereNotNull('telefono_verificado_en'))
            ->orWhereHas('roles', fn (Builder $r): Builder => $r->where('name', '!=', Rol::Constructor->value)));
    }
}
