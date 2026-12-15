@extends('layouts.app')
@section('title', 'Mis descargas')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Mis descargas</h1>
    <span class="text-muted small"><i class="bi bi-clock-history"></i> Los ZIP se borran automáticamente a las {{ config('zip.horas_retencion') }} h</span>
</div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light">
            <tr><th>ZIP</th><th class="text-center">Archivos</th><th class="text-end">Tamaño</th><th>Estado</th><th>Creado</th><th class="text-end">Acciones</th></tr>
            </thead>
            <tbody>
            @forelse($exports as $export)
                <tr data-export="{{ $export->id }}" data-status="{{ $export->status }}">
                    <td>
                        <i class="bi bi-file-earmark-zip text-warning"></i> {{ $export->name }}
                        @if($export->has_password)<i class="bi bi-lock-fill text-muted" title="Con contraseña"></i>@endif
                        @if($export->sourceUser)<div class="small text-muted">Archivos de {{ $export->sourceUser->name }}</div>@endif
                    </td>
                    <td class="text-center">{{ $export->files_count }}</td>
                    <td class="text-end js-size">{{ $export->size ? \App\Support\Bytes::human($export->size) : '—' }}</td>
                    <td class="js-status">
                        <span class="badge {{ $export->badgeClass() }}">
                            @if($export->status === 'pendiente')<span class="spinner-border spinner-border-sm me-1"></span>@endif{{ ucfirst($export->status) }}
                        </span>
                        @if($export->error)<div class="small text-danger js-error">{{ $export->error }}</div>@endif
                    </td>
                    <td class="small text-muted">{{ $export->created_at->format('d/m/Y H:i') }}</td>
                    <td class="text-end text-nowrap">
                        <a class="btn btn-sm btn-success js-download @unless($export->isReady()) d-none @endunless"
                           href="{{ $export->isReady() ? route('exports.download', $export) : '#' }}"><i class="bi bi-download"></i> Descargar</a>
                        <form method="POST" action="{{ route('exports.destroy', $export) }}" class="d-inline" onsubmit="return confirm('¿Eliminar este ZIP?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger" title="Eliminar"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">Aún no has generado ningún ZIP en segundo plano.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $exports->links() }}</div>
@endsection

@push('scripts')
<script>
// Polling: cada 2 s pregunta el estado de las exportaciones pendientes hasta que estén listas.
(() => {
    const url = @json(route('exports.status'));
    const labels = { pendiente: 'Pendiente', listo: 'Listo', error: 'Error' };
    const badges = { pendiente: 'text-bg-warning', listo: 'text-bg-success', error: 'text-bg-danger' };

    async function poll() {
        const rows = [...document.querySelectorAll('tr[data-status="pendiente"]')];
        if (!rows.length) return;

        try {
            const res = await fetch(url + '?ids=' + rows.map(r => r.dataset.export).join(','), { headers: { Accept: 'application/json' } });
            for (const e of await res.json()) {
                const row = document.querySelector(`tr[data-export="${e.id}"]`);
                if (!row || e.status === 'pendiente') continue;
                row.dataset.status = e.status;
                row.querySelector('.js-status').innerHTML = `<span class="badge ${badges[e.status]}">${labels[e.status]}</span>`
                    + (e.error ? `<div class="small text-danger"></div>` : '');
                if (e.error) row.querySelector('.js-status .text-danger').textContent = e.error;
                if (e.size) row.querySelector('.js-size').textContent = e.size;
                if (e.download_url) {
                    const a = row.querySelector('.js-download');
                    a.href = e.download_url;
                    a.classList.remove('d-none');
                }
            }
        } catch (err) { console.error(err); }

        setTimeout(poll, 2000);
    }
    setTimeout(poll, 1000);
})();
</script>
@endpush
