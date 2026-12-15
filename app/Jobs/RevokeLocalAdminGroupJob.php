<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use App\Models\Solicita;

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
                $solicitacao->revogar();
                $encerradas++;
            } catch (\Throwable $e) {
                // não interrompe as demais; tenta de novo na próxima execução
                Log::error('Falha ao revogar admin local da solicitação ' . $solicitacao->id . ': ' . $e->getMessage());
            }
        }

        return $encerradas;
    }
}
