<?php

namespace App\Http\Controllers;

use App\Models\UserFile;
use App\Services\ZipBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class FileController extends Controller
{
    public function index(Request $request): View
    {
        $files = $request->user()->files()->latest()->get();

        return view('files.index', [
            'files' => $files,
            'totalSize' => $files->sum('size'),
            'zipAvailable' => ZipBuilder::available(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $extensiones = config('zip.extensiones');

        $request->validate([
            'archivos' => ['required', 'array', 'max:20'],
            // mimes comprueba el contenido real del archivo; extensions, la extensión del nombre.
            'archivos.*' => ['file', 'max:'.config('zip.max_upload_kb'), 'mimes:'.implode(',', $extensiones), 'extensions:'.implode(',', $extensiones)],
        ]);

        $user = $request->user();
        foreach ($request->file('archivos') as $upload) {
            $ext = strtolower($upload->getClientOriginalExtension());
            // En disco se guarda con un nombre aleatorio: el nombre original nunca forma parte de la ruta.
            $path = $upload->storeAs('users/'.$user->id, Str::uuid().'.'.$ext, 'local');

            $user->files()->create([
                'original_name' => ZipBuilder::safeEntryName($upload->getClientOriginalName()),
                'path' => $path,
                'mime' => $upload->getMimeType(),
                'size' => $upload->getSize(),
            ]);
        }

        $n = count($request->file('archivos'));

        return back()->with('ok', $n === 1 ? 'Archivo subido.' : "{$n} archivos subidos.");
    }

    public function destroy(Request $request, UserFile $file): RedirectResponse
    {
        $this->authorize('delete', $file);
        $file->delete();

        return back()->with('ok', "Archivo «{$file->original_name}» eliminado.");
    }
}
