<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Ldap\User as LdapUser;
use LdapRecord\Models\ActiveDirectory\Group as LdapGroupModel;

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
     * Tira o usuário do grupo de admin local e encerra a solicitação.
     * Só encerra depois de conferir no LDAP que ele saiu: se a remoção falhar, lança
     * exceção e a solicitação continua aberta, para o agendador tentar de novo.
     */
    public function revogar(): void
    {
        $groupname = $this->grupoLdap();
        $username = $this->user->username ?? null;

        // se o mesmo usuário tem outra solicitação vigente para o mesmo grupo,
        // não remove do grupo (só encerra esta)
        $outraVigente = self::abertas()
            ->where('id', '!=', $this->id)
            ->where('user_id', $this->user_id)
            ->get()
            ->contains(fn ($s) => $s->grupoLdap() === $groupname && $s->expiraEm()->isFuture());

        if ($username && !$outraVigente) {
            $ldapuser = LdapUser::obterUserPorUsername($username);
            $group = LdapGroupModel::where('cn', '=', $groupname)->first();

            if ($ldapuser && $group && $ldapuser->groups()->exists($group)) {
                $group->members()->detach($ldapuser);

                // o detach() ignora alguns erros do servidor sem lançar exceção: confere relendo do LDAP
                if (LdapUser::obterUserPorUsername($username)?->groups()->exists($group)) {
                    throw new \RuntimeException("{$username} continua no grupo {$groupname} após a remoção");
                }
            }
        }

        // encerra mesmo que o usuário/grupo não exista mais no LDAP,
        // senão a solicitação ficaria aberta para sempre
        $this->expired = true;
        $this->revogado_em = now();
        $this->save();
    }

    /**
     * Encerramento pedido por uma pessoa (admin ou o próprio usuário): o acesso acaba agora.
     * Encerra junto outras solicitações abertas do usuário para o mesmo grupo, senão
     * revogar() o manteria no grupo por causa delas.
     */
    public function encerrarAgora(): void
    {
        self::abertas()
            ->where('id', '!=', $this->id)
            ->where('user_id', $this->user_id)
            ->get()
            ->filter(fn ($s) => $s->grupoLdap() === $this->grupoLdap())
            ->each(fn ($s) => $s->revogar());

        $this->revogar();
    }

    /**
     * Encerrada antes do prazo, por um admin ou pelo próprio usuário
     */
    public function encerradaAntesDoPrazo(): bool
    {
        return $this->revogado_em !== null && $this->revogado_em->lt($this->expiraEm());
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
