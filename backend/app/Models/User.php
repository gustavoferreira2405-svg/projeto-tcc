<?php

namespace App\Models;

use App\Enums\Role;
use App\Notifications\RedefinicaoDeSenha;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $attributes = [
        'role' => 'funcionario',
        'ativo' => true,
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'ativo' => 'boolean',
        ];
    }

    /** @return BelongsTo<Empresa, $this> */
    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    /** @return HasMany<Lote, $this> */
    public function lotes(): HasMany
    {
        return $this->hasMany(Lote::class);
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new RedefinicaoDeSenha($token));
    }

    public function mesmaEmpresaQue(User $outro): bool
    {
        return $this->empresa_id !== null && $this->empresa_id === $outro->empresa_id;
    }

    public function pode(string $permissao): bool
    {
        return $this->ativo && $this->role->pode($permissao);
    }

    public function ehAdministrador(): bool
    {
        return $this->role === Role::Administrador;
    }

    public function encerrarAcessos(): void
    {
        $this->tokens()->delete();
    }
}
