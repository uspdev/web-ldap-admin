<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Solicita extends Model
{
    use HasFactory;

    protected $casts = [
        'expired' => 'boolean',
        'expira_em' => 'datetime',
        'revogado_em' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Duração do privilégio em horas
     */
    public static function horas(): int
    {
        return max(1, (int) config('web-ldap-admin.localAdminHoras', 3));
    }

    /**
     * Nome do grupo LDAP que dá privilégio de admin no computador informado
     */
    public static function grupoParaComputador(string $computer): string
    {
        if (config('web-ldap-admin.localAdminPorComputador')) {
            return config('web-ldap-admin.localAdminGroupPrefix', 'admin-') . trim($computer);
        }
        return config('web-ldap-admin.localAdminGroupLdap');
    }

    /**
     * Grupo em que o usuário foi colocado.
     * Solicitações anteriores a esta versão não gravavam o grupo: usam o grupo fixo.
     */
    public function grupoLdap(): string
    {
        return $this->grupo ?: config('web-ldap-admin.localAdminGroupLdap');
    }

    /**
     * Momento em que o privilégio expira.
     * Solicitações antigas não gravavam expira_em: calcula pelo created_at.
     */
    public function expiraEm(): Carbon
    {
        return $this->expira_em ?? $this->created_at->copy()->addHours(self::horas());
    }

    /**
     * Solicitações ainda não revogadas
     */
    public function scopeAbertas(Builder $query): Builder
    {
        return $query->where('expired', false);
    }

    /**
     * Solicitações já revogadas
     */
    public function scopeEncerradas(Builder $query): Builder
    {
        return $query->where('expired', true);
    }
}
