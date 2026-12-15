<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Auth;
use App\Models\Solicita;
use App\Ldap\Group as LdapGroup;
use App\Ldap\User as LdapUser;

use LdapRecord\Models\ActiveDirectory\Computer;
use Carbon\Carbon;

class SolicitaController extends Controller
{
    /**
     * Garante que o recurso está habilitado (SOLICITA_CONTA_ADMIN) e que
     * o usuário logado pode usá-lo
     */
    protected function autorizarSolicitante()
    {
        $modo = (int) config('web-ldap-admin.solicitaContaAdmin');
        if ($modo === 0) {
            abort(404);
        }
        $this->authorize($modo === 2 ? 'servidor' : 'user');
    }

    /**
     * Solicitação de conta de administração local do windows
     */
    public function create(Request $request)
    {
        // menu "Solicitação de Conta de Administrador"

        $this->autorizarSolicitante();

        // a url ativa não está funcionando com menu dinâmico issue #98
        \UspTheme::activeUrl('solicita');

        $ldap_computers = Computer::orderBy('cn')->get();
        $computers = [];

        foreach ($ldap_computers as $computer) {

            $lastLogon = $computer->getFirstAttribute('lastlogontimestamp');
            $os = $computer->getFirstAttribute('operatingsystem');

            if ($lastLogon && $os) {
                $seconds = ((float)$lastLogon / 10000000) - 11644473600;
                $carbon = Carbon::createFromTimestamp($seconds);

                if ($carbon->diffInDays(Carbon::now()) < 120) {
                    array_push($computers, [
                        'computer' => $computer->getFirstAttribute('name'),
                        'os' => $os,
                        'lastLogon' => $carbon->format('d/m/Y H:i:s')
                    ]);
                }
            }
        }
        return view('solicita.create',[
            'computers' => $computers,
            'horas' => Solicita::horas(),
        ]);
    }

    public function store(Request $request){

        // menu "Solicitação de Conta de Administrador" -> botão "Enviar"

        $this->autorizarSolicitante();

        $request->validate([
            'computer'      => ['required', 'string', 'max:64'],
            'justificativa' => ['required'],
            'ciencia1'      => ['required'],
            'ciencia2'      => ['required'],
            'ciencia3'      => ['required'],
        ]);

        $vigente = Solicita::abertas()->where('user_id', auth()->user()->id)->get()
            ->first(fn ($s) => $s->expiraEm()->isFuture());
        if ($vigente) {
            request()->session()->flash('alert-danger',
            'Atenção: Você já está com uma solicitação em aberto no computador ' . $vigente->computer .
            ' (válida até ' . $vigente->expiraEm()->format('d/m/Y H:i') . '). Reinicie seu computador para
            obter os privilégios.');
            return redirect('/');
        }

        // o computador precisa existir no AD: evita criar grupos com nomes arbitrários
        $computer = Computer::where('cn', '=', trim($request->computer))->first();
        if (!$computer) {
            return back()->withInput()->withErrors(['computer' => 'Computador não encontrado no domínio.']);
        }
        $computerName = $computer->getFirstAttribute('cn');

        $user = LdapUser::obterUserPorUsername(auth()->user()->username);
        if (!$user) {
            request()->session()->flash('alert-danger', 'Sua conta não foi encontrada no domínio.');
            return redirect('/');
        }

        $porComputador = (bool) config('web-ldap-admin.localAdminPorComputador');
        $groupname = Solicita::grupoParaComputador($computerName);
        $group = LdapGroup::createOrUpdate($groupname, !$porComputador);

        if(!$user->groups()->exists($group)){
            $group->members()->attach($user);
        }

        // grava somente depois de conceder no LDAP: se o LDAP falhar,
        // o usuário não fica bloqueado por uma solicitação que não valeu
        $horas = Solicita::horas();
        $solicita = new Solicita;
        $solicita->expired = false;
        $solicita->justificativa = $request->justificativa;
        $solicita->computer = $computerName;
        $solicita->grupo = $groupname;
        $solicita->expira_em = now()->addHours($horas);
        $solicita->user_id = auth()->user()->id;
        $solicita->save();

        request()->session()->flash('alert-info',
            'Privilégio administrativo concedido no equipamento: ' . $computerName .
            '.  Reinicie o computador para que os privilégios possam ser carregados.
            Lembre-se que as permissões duram apenas ' . $horas . ' ' . ($horas == 1 ? 'hora' : 'horas') .
            ' (até ' . $solicita->expira_em->format('d/m/Y H:i') . ').');

        return redirect('/');
    }

    /**
     * Lista de solicitações vigentes e encerradas (admin)
     */
    public function index(Request $request)
    {
        $this->authorize('admin');

        \UspTheme::activeUrl('solicitas');

        $vigentes = Solicita::abertas()->with('user')->orderBy('created_at', 'desc')->get();

        $encerradas = Solicita::encerradas()->with('user')
            ->orderBy('updated_at', 'desc')
            ->paginate(config('web-ldap-admin.registrosPorPagina'));

        return view('solicita.index', [
            'vigentes' => $vigentes,
            'encerradas' => $encerradas,
            'horas' => Solicita::horas(),
        ]);
    }
}
