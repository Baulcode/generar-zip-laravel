<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * 3 usuarios (contraseña «password») y 15 archivos de ejemplo generados por código:
 * txt, csv, pdf y png pequeños, guardados en storage/app/private/users/{id}/.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::factory()->create(['name' => 'Ana Admin', 'email' => 'admin@example.com', 'is_admin' => true]);
        $laura = User::factory()->create(['name' => 'Laura Gómez', 'email' => 'laura@example.com']);
        $carlos = User::factory()->create(['name' => 'Carlos Ruiz', 'email' => 'carlos@example.com']);

        $archivos = [
            $laura->id => [
                'factura-2026-001.pdf' => fn () => $this->pdf(['Factura 2026-001', 'Cliente: Papelería Sol', 'Total: 245,00 EUR']),
                'factura-2026-002.pdf' => fn () => $this->pdf(['Factura 2026-002', 'Cliente: Taller Norte', 'Total: 1.180,50 EUR']),
                'factura-2026-003.pdf' => fn () => $this->pdf(['Factura 2026-003', 'Cliente: Café Central', 'Total: 89,90 EUR']),
                'clientes.csv' => fn () => $this->csv([['id', 'nombre', 'ciudad', 'email'], [1, 'Papelería Sol', 'Sevilla', 'sol@example.com'], [2, 'Taller Norte', 'Bilbao', 'norte@example.com'], [3, 'Café Central', 'Madrid', 'cafe@example.com']]),
                'ventas-diciembre.csv' => fn () => $this->csv(array_merge([['fecha', 'producto', 'unidades', 'importe']], array_map(fn ($d) => ["2026-12-".str_pad($d, 2, '0', STR_PAD_LEFT), 'Producto '.(($d % 4) + 1), $d * 3, number_format($d * 12.5, 2, '.', '')], range(1, 15)))),
                'notas-reunion.txt' => fn () => "Reunión de equipo — 12/12/2026\n\n- Revisar facturas pendientes\n- Enviar el informe mensual en ZIP\n- Próxima reunión: 19/12/2026\n",
            ],
            $carlos->id => [
                'logo-azul.png' => fn () => $this->png('#1E3A5F', 'LOGO'),
                'banner-rojo.png' => fn () => $this->png('#E63946', 'BANNER'),
                'foto-producto-1.png' => fn () => $this->png('#2A9D8F', 'P-1'),
                'foto-producto-2.png' => fn () => $this->png('#E9C46A', 'P-2'),
                'informe-trimestral.pdf' => fn () => $this->pdf(['Informe trimestral Q4 2026', 'Ventas: +12 %', 'Clientes nuevos: 34']),
                'inventario.csv' => fn () => $this->csv([['sku', 'articulo', 'stock'], ['A-001', 'Cuaderno A4', 120], ['A-002', 'Bolígrafo azul', 540], ['A-003', 'Carpeta', 75]]),
                'leeme.txt' => fn () => "Fotos de producto para el catálogo 2027.\nFormato PNG, 320×200 px.\n",
            ],
            $admin->id => [
                'politica-privacidad.txt' => fn () => "Política de privacidad (borrador)\n\nLos archivos se guardan en almacenamiento privado y solo su dueño puede descargarlos.\n",
                'backup-config.csv' => fn () => $this->csv([['clave', 'valor'], ['retencion_horas', 24], ['max_total_mb', 50]]),
            ],
        ];

        foreach ($archivos as $userId => $lista) {
            foreach ($lista as $nombre => $generar) {
                $contenido = $generar();
                $ext = pathinfo($nombre, PATHINFO_EXTENSION);
                $path = "users/{$userId}/".Str::uuid().'.'.$ext;
                Storage::disk('local')->put($path, $contenido);

                User::find($userId)->files()->create([
                    'original_name' => $nombre,
                    'path' => $path,
                    'mime' => match ($ext) { 'pdf' => 'application/pdf', 'png' => 'image/png', 'csv' => 'text/csv', default => 'text/plain' },
                    'size' => strlen($contenido),
                ]);
            }
        }
    }

    private function csv(array $filas): string
    {
        $h = fopen('php://temp', 'r+');
        foreach ($filas as $fila) {
            fputcsv($h, $fila, ',', '"', '');
        }
        rewind($h);

        return stream_get_contents($h);
    }

    /** PDF mínimo de una página escrito a mano (sin librerías). */
    private function pdf(array $lineas): string
    {
        $texto = "BT /F1 18 Tf 72 760 Td (".$this->pdfText(array_shift($lineas)).") Tj ET\n";
        $y = 720;
        foreach ($lineas as $linea) {
            $texto .= "BT /F1 12 Tf 72 {$y} Td (".$this->pdfText($linea).") Tj ET\n";
            $y -= 22;
        }

        $objetos = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            "<< /Length ".strlen($texto)." >>\nstream\n{$texto}endstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objetos as $i => $obj) {
            $offsets[] = strlen($pdf);
            $pdf .= ($i + 1)." 0 obj\n{$obj}\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objetos) + 1)."\n0000000000 65535 f \n";
        foreach ($offsets as $o) {
            $pdf .= sprintf("%010d 00000 n \n", $o);
        }

        return $pdf."trailer\n<< /Size ".(count($objetos) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";
    }

    private function pdfText(string $s): string
    {
        $s = mb_convert_encoding($s, 'Windows-1252', 'UTF-8');

        return strtr($s, ['\\' => '\\\\', '(' => '\(', ')' => '\)']);
    }

    /** PNG de 320×200 con un color y un texto (GD). Sin GD, un PNG de 1×1. */
    private function png(string $hex, string $texto): string
    {
        if (! function_exists('imagecreatetruecolor')) {
            return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');
        }

        [$r, $g, $b] = sscanf($hex, '#%02x%02x%02x');
        $img = imagecreatetruecolor(320, 200);
        imagefill($img, 0, 0, imagecolorallocate($img, $r, $g, $b));
        $blanco = imagecolorallocate($img, 255, 255, 255);
        imagerectangle($img, 10, 10, 309, 189, $blanco);
        $x = (int) ((320 - imagefontwidth(5) * strlen($texto)) / 2);
        imagestring($img, 5, $x, 92, $texto, $blanco);

        ob_start();
        imagepng($img);
        imagedestroy($img);

        return ob_get_clean();
    }
}
