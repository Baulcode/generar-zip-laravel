@extends('layouts.app')
@section('title', 'Entrar')

@section('content')
<div class="row justify-content-center mt-5">
    <div class="col-md-5">
        <div class="text-center mb-4">
            <i class="bi bi-file-earmark-zip display-4 text-primary"></i>
            <h1 class="h3 mt-2">Generar ZIP en Laravel</h1>
            <p class="text-muted">Sube archivos, comprímelos y descárgalos.</p>
        </div>
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <form method="POST" action="{{ route('login') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label" for="email">Email</label>
                        <input class="form-control" type="email" id="email" name="email" value="{{ old('email', 'admin@example.com') }}" required autofocus>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password">Contraseña</label>
                        <input class="form-control" type="password" id="password" name="password" value="password" required>
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1">
                        <label class="form-check-label" for="remember">Recordarme</label>
                    </div>
                    <button class="btn btn-primary w-100">Entrar</button>
                </form>
            </div>
        </div>
        @if($demo->isNotEmpty())
            <div class="card mt-3">
                <div class="card-body small">
                    <strong>Usuarios de prueba</strong> (contraseña <code>password</code>):
                    <ul class="mb-0 mt-1">
                        @foreach($demo as $u)
                            <li><code>{{ $u->email }}</code> — {{ $u->name }} @if($u->is_admin)<span class="badge text-bg-dark">admin</span>@endif</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
