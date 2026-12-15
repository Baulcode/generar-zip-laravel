@extends('layouts.app')
@section('title', 'Mis archivos')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Mis archivos</h1>
    <span class="text-muted">{{ $files->count() }} archivos · {{ \App\Support\Bytes::human($totalSize) }}</span>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="POST" action="{{ route('files.store') }}" enctype="multipart/form-data" class="row g-2 align-items-center">
            @csrf
            <div class="col-md">
                <input class="form-control" type="file" name="archivos[]" multiple required
                       accept="{{ collect(config('zip.extensiones'))->map(fn ($e) => '.'.$e)->implode(',') }}">
                <div class="form-text">Tipos: {{ implode(', ', config('zip.extensiones')) }}. Máximo {{ config('zip.max_upload_kb') / 1024 }} MB por archivo. Se guardan en <code>storage/app/private</code>.</div>
            </div>
            <div class="col-md-auto"><button class="btn btn-outline-primary"><i class="bi bi-upload"></i> Subir</button></div>
        </form>
    </div>
</div>

<form method="POST" id="zip-form" action="{{ route('zip.download') }}">
    @csrf
    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                <tr>
                    <th style="width:2.5rem"><input class="form-check-input" type="checkbox" id="check-all" title="Seleccionar todos"></th>
                    <th>Archivo</th><th>Tipo</th><th class="text-end">Tamaño</th><th>Subido</th><th></th>
                </tr>
                </thead>
                <tbody>
                @forelse($files as $file)
                    <tr>
                        <td><input class="form-check-input file-check" type="checkbox" name="ids[]" value="{{ $file->id }}" data-size="{{ $file->size }}" @checked(in_array($file->id, old('ids', [])))></td>
                        <td><i class="bi {{ $file->icon() }} me-1"></i> {{ $file->original_name }}</td>
                        <td><span class="badge text-bg-light border">{{ strtoupper($file->extension()) }}</span></td>
                        <td class="text-end">{{ \App\Support\Bytes::human($file->size) }}</td>
                        <td class="text-muted small">{{ $file->created_at->format('d/m/Y H:i') }}</td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-outline-danger" form="del-{{ $file->id }}" title="Eliminar" onclick="return confirm('¿Eliminar {{ $file->original_name }}?')"><i class="bi bi-trash"></i></button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">Todavía no has subido archivos.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white">
            <div class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small mb-1" for="nombre">Nombre del ZIP</label>
                    <div class="input-group">
                        <input class="form-control" id="nombre" name="nombre" maxlength="60" placeholder="archivos" value="{{ old('nombre') }}">
                        <span class="input-group-text small">-{{ now()->format('Y-m-d_His') }}.zip</span>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-check mb-1">
                        <input class="form-check-input" type="checkbox" name="con_password" value="1" id="con_password" @checked(old('con_password'))>
                        <label class="form-check-label small" for="con_password">Proteger con contraseña</label>
                    </div>
                    <input class="form-control" type="password" name="password" id="password" placeholder="Contraseña (AES-256)" minlength="4" maxlength="64" autocomplete="new-password" @disabled(! old('con_password'))>
                </div>
                <div class="col-md-5 text-md-end">
                    <div class="small text-muted mb-1"><span id="sel-count">0</span> seleccionados · <span id="sel-size">0 B</span></div>
                    <div class="btn-group">
                        <button class="btn btn-primary" id="btn-zip" disabled><i class="bi bi-file-earmark-zip"></i> Generar ZIP</button>
                        <button class="btn btn-outline-primary needs-selection" formaction="{{ route('zip.stream') }}" disabled title="El ZIP se genera mientras se descarga (sin contraseña)"><i class="bi bi-lightning-charge"></i> Streaming</button>
                        <button class="btn btn-outline-secondary needs-selection" formaction="{{ route('zip.queue') }}" disabled title="Para selecciones grandes"><i class="bi bi-hourglass-split"></i> En segundo plano</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

@foreach($files as $file)
    <form method="POST" action="{{ route('files.destroy', $file) }}" id="del-{{ $file->id }}" class="d-none">@csrf @method('DELETE')</form>
@endforeach
@endsection

@push('scripts')
<script>
(() => {
    const checks = [...document.querySelectorAll('.file-check')];
    const all = document.getElementById('check-all');
    const pass = document.getElementById('password');
    const conPass = document.getElementById('con_password');
    const human = b => { const u = ['B', 'KB', 'MB', 'GB']; let i = 0; while (b >= 1024 && i < 3) { b /= 1024; i++; } return b.toFixed(i ? 1 : 0).replace('.', ',') + ' ' + u[i]; };

    function refresh() {
        const sel = checks.filter(c => c.checked);
        document.getElementById('sel-count').textContent = sel.length;
        document.getElementById('sel-size').textContent = human(sel.reduce((t, c) => t + Number(c.dataset.size), 0));
        document.querySelectorAll('#btn-zip, .needs-selection').forEach(b => b.disabled = sel.length === 0 || {{ $zipAvailable ? 'false' : 'true' }});
        all.checked = sel.length > 0 && sel.length === checks.length;
    }
    all.addEventListener('change', () => { checks.forEach(c => c.checked = all.checked); refresh(); });
    checks.forEach(c => c.addEventListener('change', refresh));
    conPass.addEventListener('change', () => { pass.disabled = !conPass.checked; pass.required = conPass.checked; if (conPass.checked) pass.focus(); });
    refresh();
})();
</script>
@endpush
