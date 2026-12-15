<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use App\Models\Solicita;
use App\Ldap\User as LdapUser;
use LdapRecord\Models\ActiveDirectory\Group as LdapGroupModel;

class RevokeLocalAdminGroupJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Remove os usuários dos grupos de admin local cujas solicitações já expiraram.
     * Executado pelo agendador (routes/console.php) e pelo comando solicita:revogar.
     *
     * @return int quantidade de solicitações encerradas
     */
    public function handle(): int
    {
        $encerradas = 0;
        $solicitacoes = Solicita::abertas()->with('user')->orderBy('created_at')->get();

        foreach ($solicitacoes as $solicitacao) {
            if ($solicitacao->expiraEm()->isFuture()) {
                continue;
            }

            try {
                $this->revogar($solicitacao);
                $encerradas++;
            } catch (\Throwable $e) {
                // não interrompe as demais; tenta de novo na próxima execução
                Log::error('Falha ao revogar admin local da solicitação ' . $solicitacao->id . ': ' . $e->getMessage());
            }
        }

        return $encerradas;
    }

    protected function revogar(Solicita $solicitacao): void
    {
        $groupname = $solicitacao->grupoLdap();
        $username = $solicitacao->user->username ?? null;

        // se o mesmo usuário tem outra solicitação vigente para o mesmo grupo,
        // não remove do grupo (só encerra esta)
        $outraVigente = Solicita::abertas()
            ->where('id', '!=', $solicitacao->id)
            ->where('user_id', $solicitacao->user_id)
            ->get()
            ->contains(fn ($s) => $s->grupoLdap() === $groupname && $s->expiraEm()->isFuture());

        if ($username && !$outraVigente) {
            $ldapuser = LdapUser::obterUserPorUsername($username);
            $group = LdapGroupModel::where('cn', '=', $groupname)->first();

            if ($ldapuser && $group && $ldapuser->groups()->exists($group)) {
                $group->members()->detach($ldapuser);
            }
        }

        // encerra mesmo que o usuário/grupo não exista mais no LDAP,
        // senão a solicitação ficaria aberta para sempre
        $solicitacao->expired = true;
        $solicitacao->revogado_em = now();
        $solicitacao->save();
    }
}
