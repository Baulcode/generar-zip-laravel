@extends('layouts.app')
@section('title', 'Panel admin')

@section('content')
<h1 class="h3 mb-3">Panel del administrador</h1>

<div class="card shadow-sm mb-4">
    <div class="card-header bg-white fw-semibold">Usuarios y archivos</div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light"><tr><th>Usuario</th><th>Email</th><th class="text-center">Archivos</th><th class="text-end">Tamaño</th><th class="text-end"></th></tr></thead>
            <tbody>
            @foreach($users as $user)
                <tr>
                    <td>{{ $user->name }} @if($user->is_admin)<span class="badge text-bg-dark">admin</span>@endif</td>
                    <td class="text-muted">{{ $user->email }}</td>
                    <td class="text-center">{{ $user->files_count }}</td>
                    <td class="text-end">{{ \App\Support\Bytes::human($user->files_sum_size ?? 0) }}</td>
                    <td class="text-end">
                        <form method="POST" action="{{ route('admin.zip-user', $user) }}">
                            @csrf
                            <button class="btn btn-sm btn-outline-primary" @disabled($user->files_count === 0)><i class="bi bi-file-earmark-zip"></i> ZIP de sus archivos</button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white fw-semibold">Exportaciones de todos los usuarios</div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light"><tr><th>Usuario</th><th>ZIP</th><th class="text-center">Archivos</th><th class="text-end">Tamaño</th><th>Estado</th><th>Creado</th></tr></thead>
            <tbody>
            @forelse($exports as $export)
                <tr>
                    <td>{{ $export->user->name }}</td>
                    <td>{{ $export->name }} @if($export->has_password)<i class="bi bi-lock-fill text-muted"></i>@endif
                        @if($export->sourceUser)<div class="small text-muted">Archivos de {{ $export->sourceUser->name }}</div>@endif</td>
                    <td class="text-center">{{ $export->files_count }}</td>
                    <td class="text-end">{{ $export->size ? \App\Support\Bytes::human($export->size) : '—' }}</td>
                    <td><span class="badge {{ $export->badgeClass() }}">{{ ucfirst($export->status) }}</span></td>
                    <td class="small text-muted">{{ $export->created_at->format('d/m/Y H:i') }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">No hay exportaciones.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<p class="small text-muted mt-2">Por privacidad, el administrador ve las exportaciones de todos pero solo puede descargar las suyas (Policy <code>ExportPolicy</code>).</p>
<div class="mt-3">{{ $exports->links() }}</div>
@endsection
