<?php

namespace App\Http\Controllers;

use App\Models\Export;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ExportController extends Controller
{
    /** «Mis descargas»: historial de ZIP del usuario. */
    public function index(Request $request): View
    {
        return view('exports.index', [
            'exports' => $request->user()->exports()->with('sourceUser')->latest()->paginate(15),
        ]);
    }

    /** Polling: estado de las exportaciones indicadas (solo las del usuario). */
    public function status(Request $request): JsonResponse
    {
        $ids = array_filter(array_map('intval', explode(',', (string) $request->query('ids'))));

        $exports = $request->user()->exports()->whereIn('id', $ids)->get();

        return response()->json($exports->map->toStatusArray()->values());
    }

    public function download(Export $export): BinaryFileResponse
    {
        $this->authorize('download', $export);
        abort_unless($export->isReady(), 404, 'El ZIP todavía no está listo o ya se ha eliminado.');

        // Defensa extra contra rutas manipuladas: el archivo debe estar dentro de exports/{usuario}/.
        $base = realpath(Storage::disk('local')->path('exports/'.$export->user_id));
        $file = realpath(Storage::disk('local')->path($export->path));
        abort_unless($base && $file && str_starts_with($file, $base.DIRECTORY_SEPARATOR), 404);

        return response()->download($file, $export->name, ['Content-Type' => 'application/zip']);
    }

    public function destroy(Export $export): RedirectResponse
    {
        $this->authorize('delete', $export);
        $export->delete();

        return back()->with('ok', "ZIP «{$export->name}» eliminado.");
    }
}
