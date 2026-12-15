@extends('layouts.app')

@section('content')

<div class="card mb-3">
  <div class="card-header">
    <span class="h4">Solicitações vigentes</span>
    <span class="badge badge-primary">{{ $vigentes->count() }}</span>
    <small class="text-muted ml-2">Privilégio dura {{ $horas }} {{ $horas == 1 ? 'hora' : 'horas' }}. A remoção do grupo é feita automaticamente a cada 5 minutos.</small>
  </div>
  <div class="card-body p-0">
    <table class="table table-sm table-striped mb-0">
      <thead>
        <tr>
          <th>Usuário</th>
          <th>Computador</th>
          <th>Grupo</th>
          <th>Justificativa</th>
          <th>Solicitado em</th>
          <th>Expira em</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        @forelse ($vigentes as $s)
          <tr>
            <td>
              {{ $s->user->name ?? '-' }}
              <br><small class="text-muted">{{ $s->user->username ?? '' }}</small>
            </td>
            <td>{{ $s->computer }}</td>
            <td><code>{{ $s->grupoLdap() }}</code></td>
            <td style="white-space: pre-wrap">{{ $s->justificativa }}</td>
            <td>{{ $s->created_at->format('d/m/Y H:i') }}</td>
            <td>
              {{ $s->expiraEm()->format('d/m/Y H:i') }}
              @if ($s->expiraEm()->isPast())
                <span class="badge badge-warning">aguardando remoção</span>
              @endif
            </td>
            <td class="text-right">
              <form method="POST" action="{{ url('solicitas/' . $s->id . '/revogar') }}"
                onsubmit="return confirm('Revogar agora o acesso de administrador deste usuário?')">
                @csrf
                <button type="submit" class="btn btn-sm btn-danger text-nowrap"><i class="fas fa-user-slash"></i> Revogar</button>
              </form>
            </td>
          </tr>
        @empty
          <tr><td colspan="7" class="text-center text-muted">Nenhuma solicitação vigente.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <span class="h4">Solicitações encerradas</span>
    <span class="badge badge-secondary">{{ $encerradas->total() }}</span>
  </div>
  <div class="card-body p-0">
    <table class="table table-sm table-striped mb-0">
      <thead>
        <tr>
          <th>Usuário</th>
          <th>Computador</th>
          <th>Grupo</th>
          <th>Justificativa</th>
          <th>Solicitado em</th>
          <th>Encerrado em</th>
        </tr>
      </thead>
      <tbody>
        @forelse ($encerradas as $s)
          <tr>
            <td>
              {{ $s->user->name ?? '-' }}
              <br><small class="text-muted">{{ $s->user->username ?? '' }}</small>
            </td>
            <td>{{ $s->computer }}</td>
            <td><code>{{ $s->grupoLdap() }}</code></td>
            <td style="white-space: pre-wrap">{{ $s->justificativa }}</td>
            <td>{{ $s->created_at->format('d/m/Y H:i') }}</td>
            <td>{{ ($s->revogado_em ?? $s->updated_at)->format('d/m/Y H:i') }}
              @if ($s->encerradaAntesDoPrazo())
                <br><span class="badge badge-danger">encerrada antes do prazo</span>
              @endif
            </td>
          </tr>
        @empty
          <tr><td colspan="6" class="text-center text-muted">Nenhuma solicitação encerrada.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  @if ($encerradas->hasPages())
    <div class="card-footer">{{ $encerradas->links() }}</div>
  @endif
</div>

@stop
