<?php

namespace App\Http\Controllers;

use App\Exceptions\ZipException;
use App\Models\Export;
use App\Models\UserFile;
use App\Services\ZipBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ZipController extends Controller
{
    public function __construct(private ZipBuilder $zip) {}

    /** Botón «Generar ZIP»: crea el ZIP en storage/app/private/tmp, lo envía y lo borra. */
    public function download(Request $request): BinaryFileResponse|RedirectResponse
    {
        [$files, $data] = $this->selection($request);

        // Si la selección es muy grande, mejor en segundo plano.
        if ($files->sum('size') > config('zip.umbral_cola_mb') * 1024 * 1024) {
            Export::dispatchFor($request->user(), $files, $data['nombre'] ?? null, $data['password'] ?? null);

            return redirect()->route('exports.index')
                ->with('ok', 'La selección es grande: el ZIP se está generando en segundo plano.');
        }

        $name = ZipBuilder::zipName($data['nombre'] ?? null);

        try {
            $path = $this->zip->toFile($files, 'tmp/'.Str::uuid().'.zip', $data['password'] ?? null);
        } catch (ZipException $e) {
            return back()->withInput()->withErrors(['ids' => $e->getMessage()]);
        }

        return response()->download($path, $name, ['Content-Type' => 'application/zip'])
            ->deleteFileAfterSend();
    }

    /** Variante por streaming: el ZIP se genera mientras se descarga, sin archivo temporal. */
    public function stream(Request $request): StreamedResponse|RedirectResponse
    {
        [$files, $data] = $this->selection($request, allowPassword: false);

        try {
            $this->zip->ensureAvailable();
            $entries = $this->zip->entries($files);
        } catch (ZipException $e) {
            return back()->withInput()->withErrors(['ids' => $e->getMessage()]);
        }

        return response()->streamDownload(
            fn () => $this->zip->stream($entries),
            ZipBuilder::zipName($data['nombre'] ?? null),
            ['Content-Type' => 'application/zip', 'X-Accel-Buffering' => 'no'],
        );
    }

    /** Botón «Exportar en segundo plano»: crea la exportación pendiente y encola el Job. */
    public function queue(Request $request): RedirectResponse
    {
        [$files, $data] = $this->selection($request);

        try {
            $this->zip->ensureAvailable();
            $this->zip->entries($files);                  // valida límites antes de encolar
        } catch (ZipException $e) {
            return back()->withInput()->withErrors(['ids' => $e->getMessage()]);
        }

        Export::dispatchFor($request->user(), $files, $data['nombre'] ?? null, $data['password'] ?? null);

        return redirect()->route('exports.index')->with('ok', 'Exportación en cola. Esta página se actualiza sola cuando el ZIP esté listo.');
    }

    /**
     * Valida el formulario y devuelve SOLO archivos del usuario autenticado:
     * un id manipulado de otro usuario simplemente no aparece en la consulta.
     *
     * @return array{0: Collection<int, UserFile>, 1: array}
     */
    private function selection(Request $request, bool $allowPassword = true): array
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:'.config('zip.max_archivos')],
            'ids.*' => ['integer', 'distinct'],
            'nombre' => ['nullable', 'string', 'max:60'],
            'con_password' => ['nullable', 'boolean'],
            'password' => [$allowPassword ? 'required_if:con_password,1' : 'nullable', 'nullable', 'string', 'min:4', 'max:64'],
        ]);

        if (! $allowPassword || ! $request->boolean('con_password')) {
            $data['password'] = null;
        }

        $files = $request->user()->files()->whereIn('id', $data['ids'])->get();
        if ($files->count() !== count($data['ids'])) {
            abort(403, 'Alguno de los archivos seleccionados no es tuyo.');
        }

        return [$files, $data];
    }
}
