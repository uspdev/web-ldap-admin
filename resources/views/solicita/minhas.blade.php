@extends('layouts.app')

@section('content')

<div class="card">
  <div class="card-header">
    <span class="h4">Minhas solicitações de administrador</span>
    <a href="{{ url('solicita') }}" class="btn btn-sm btn-primary ml-2"><i class="fas fa-plus"></i> Nova solicitação</a>
    <br><small class="text-muted">O acesso dura {{ $horas }} {{ $horas == 1 ? 'hora' : 'horas' }} e termina automaticamente. Se não precisar mais dele, você pode cancelar antes.</small>
  </div>
  <div class="card-body p-0 table-responsive">
    <table class="table table-sm table-striped mb-0">
      <thead>
        <tr>
          <th>Computador</th>
          <th>Justificativa</th>
          <th>Solicitado em</th>
          <th>Situação</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        @forelse ($solicitacoes as $s)
          <tr>
            <td>{{ $s->computer }}</td>
            <td style="white-space: pre-wrap">{{ $s->justificativa }}</td>
            <td>{{ $s->created_at->format('d/m/Y H:i') }}</td>
            <td>
              @if (!$s->expired)
                @if ($s->expiraEm()->isFuture())
                  <span class="badge badge-success">vigente</span> até {{ $s->expiraEm()->format('d/m/Y H:i') }}
                @else
                  <span class="badge badge-warning">encerrando</span>
                @endif
              @else
                <span class="badge badge-secondary">encerrada</span> em {{ ($s->revogado_em ?? $s->updated_at)->format('d/m/Y H:i') }}
              @endif
            </td>
            <td class="text-right">
              @if (!$s->expired)
                <form method="POST" action="{{ url('solicitas/' . $s->id . '/cancelar') }}"
                  onsubmit="return confirm('Cancelar agora o seu acesso de administrador neste computador?')">
                  @csrf
                  <button type="submit" class="btn btn-sm btn-danger text-nowrap"><i class="fas fa-times"></i> Cancelar acesso</button>
                </form>
              @endif
            </td>
          </tr>
        @empty
          <tr><td colspan="5" class="text-center text-muted">Você ainda não fez nenhuma solicitação.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  @if ($solicitacoes->hasPages())
    <div class="card-footer">{{ $solicitacoes->links() }}</div>
  @endif
</div>

@stop
