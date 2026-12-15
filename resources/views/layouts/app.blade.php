<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Generar ZIP') · {{ config('app.name') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
</head>
<body class="bg-body-tertiary">
@auth
<nav class="navbar navbar-expand-md navbar-dark bg-dark mb-4">
    <div class="container">
        <a class="navbar-brand" href="{{ route('files.index') }}"><i class="bi bi-file-earmark-zip"></i> Generar ZIP</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="menu">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link @if(request()->routeIs('files.*')) active @endif" href="{{ route('files.index') }}">Mis archivos</a></li>
                <li class="nav-item"><a class="nav-link @if(request()->routeIs('exports.*')) active @endif" href="{{ route('exports.index') }}">Mis descargas</a></li>
                @can('admin')
                    <li class="nav-item"><a class="nav-link @if(request()->routeIs('admin.*')) active @endif" href="{{ route('admin.index') }}">Panel admin</a></li>
                @endcan
            </ul>
            <span class="navbar-text me-3"><i class="bi bi-person-circle"></i> {{ auth()->user()->name }}</span>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-outline-light btn-sm">Salir</button></form>
        </div>
    </div>
</nav>
@endauth

<main class="container pb-5">
    @unless(\App\Services\ZipBuilder::available())
        <div class="alert alert-danger"><i class="bi bi-exclamation-triangle"></i> La extensión <code>zip</code> de PHP no está activa. Actívala en <code>php.ini</code> (<code>extension=zip</code>) para poder generar archivos ZIP.</div>
    @endunless
    @if(session('ok'))
        <div class="alert alert-success alert-dismissible fade show">{{ session('ok') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    @yield('content')
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>
