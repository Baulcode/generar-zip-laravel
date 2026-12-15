<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserFile;
use App\Services\ZipBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Tests\TestCase;
use ZipArchive;

class ZipDownloadTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->user = User::factory()->create();
    }

    private function files(): array
    {
        return [
            UserFile::factory()->for($this->user)->withContent("uno\n", 'uno.txt')->create(),
            UserFile::factory()->for($this->user)->withContent("id,nombre\n1,Ana\n", 'clientes.csv')->create(),
        ];
    }

    public function test_generates_zip_with_selected_files_and_deletes_temp_file_after_send(): void
    {
        [$a, $b] = $this->files();

        $response = $this->actingAs($this->user)->post('/zip/descargar', ['ids' => [$a->id, $b->id], 'nombre' => 'Facturas del mes']);

        $response->assertOk();
        $this->assertInstanceOf(BinaryFileResponse::class, $response->baseResponse);
        $this->assertMatchesRegularExpression('/attachment; filename=facturas-del-mes-\d{4}-\d{2}-\d{2}_\d{6}\.zip/', $response->headers->get('Content-Disposition'));

        // Abrimos el ZIP generado y comprobamos su contenido.
        $path = $response->baseResponse->getFile()->getPathname();
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($path) === true);
        $this->assertSame(2, $zip->numFiles);
        $this->assertSame("uno\n", $zip->getFromName('uno.txt'));
        $this->assertSame("id,nombre\n1,Ana\n", $zip->getFromName('clientes.csv'));
        $zip->close();

        // deleteFileAfterSend(): al enviar la respuesta, el temporal desaparece.
        ob_start();
        $response->baseResponse->sendContent();
        ob_end_clean();
        $this->assertFileDoesNotExist($path);
    }

    public function test_zip_with_password_is_encrypted(): void
    {
        [$a] = $this->files();

        $response = $this->actingAs($this->user)->post('/zip/descargar', ['ids' => [$a->id], 'con_password' => '1', 'password' => 'secreta123']);

        $zip = new ZipArchive;
        $zip->open($response->baseResponse->getFile()->getPathname());
        $this->assertSame(ZipArchive::EM_AES_256, $zip->statIndex(0)['encryption_method']);
        $this->assertFalse($zip->getFromName('uno.txt'));       // sin contraseña no se lee
        $zip->setPassword('secreta123');
        $this->assertSame("uno\n", $zip->getFromName('uno.txt'));
        $zip->close();
    }

    public function test_password_is_required_when_checkbox_is_marked(): void
    {
        [$a] = $this->files();

        $this->actingAs($this->user)->post('/zip/descargar', ['ids' => [$a->id], 'con_password' => '1'])
            ->assertSessionHasErrors('password');
    }

    public function test_streaming_variant_returns_valid_zip(): void
    {
        [$a, $b] = $this->files();

        $response = $this->actingAs($this->user)->post('/zip/stream', ['ids' => [$a->id, $b->id]]);
        $response->assertOk()->assertHeader('Content-Type', 'application/zip');

        $tmp = tempnam(sys_get_temp_dir(), 'zip');
        file_put_contents($tmp, $response->streamedContent());
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($tmp) === true);
        $this->assertSame(2, $zip->numFiles);
        $this->assertSame("uno\n", $zip->getFromName('uno.txt'));
        $zip->close();
        unlink($tmp);
    }

    public function test_cannot_zip_files_of_another_user(): void
    {
        $other = UserFile::factory()->for(User::factory())->withContent('privado', 'privado.txt')->create();

        $this->actingAs($this->user)->post('/zip/descargar', ['ids' => [$other->id]])->assertForbidden();
        $this->actingAs($this->user)->post('/zip/stream', ['ids' => [$other->id]])->assertForbidden();
    }

    public function test_total_size_limit_is_enforced(): void
    {
        config(['zip.max_total_mb' => 0]);
        [$a] = $this->files();

        $this->actingAs($this->user)->post('/zip/descargar', ['ids' => [$a->id]])
            ->assertSessionHasErrors('ids');
    }

    public function test_entry_names_are_sanitized_against_zip_slip(): void
    {
        $this->assertSame('passwd', ZipBuilder::safeEntryName('../../etc/passwd'));
        $this->assertSame('evil.txt', ZipBuilder::safeEntryName('..\\..\\Windows\\evil.txt'));
        $this->assertSame('archivo', ZipBuilder::safeEntryName('..'));
        $this->assertSame('a_b.txt', ZipBuilder::safeEntryName("a\0:b.txt"));

        // Aunque en la BD hubiera un nombre manipulado, la entrada del ZIP no lleva rutas.
        $file = UserFile::factory()->for($this->user)->withContent('x', 'ok.txt')->create();
        $file->forceFill(['original_name' => '../../../tmp/zip-slip.txt'])->save();

        $response = $this->actingAs($this->user)->post('/zip/descargar', ['ids' => [$file->id]]);
        $zip = new ZipArchive;
        $zip->open($response->baseResponse->getFile()->getPathname());
        $this->assertSame('zip-slip.txt', $zip->getNameIndex(0));
        $zip->close();
    }

    public function test_duplicate_names_get_a_suffix(): void
    {
        UserFile::factory()->for($this->user)->withContent('1', 'foto.png')->create();
        UserFile::factory()->for($this->user)->withContent('2', 'foto.png')->create();

        $response = $this->actingAs($this->user)->post('/zip/descargar', ['ids' => $this->user->files()->pluck('id')->all()]);
        $zip = new ZipArchive;
        $zip->open($response->baseResponse->getFile()->getPathname());
        $this->assertNotFalse($zip->locateName('foto.png'));
        $this->assertNotFalse($zip->locateName('foto (2).png'));
        $zip->close();
    }
}
