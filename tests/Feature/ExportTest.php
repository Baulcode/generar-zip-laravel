<?php

namespace Tests\Feature;

use App\Jobs\GenerateZipExport;
use App\Models\Export;
use App\Models\User;
use App\Models\UserFile;
use App\Services\ZipBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class ExportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_queue_button_creates_pending_export_and_dispatches_job(): void
    {
        Queue::fake();
        $user = User::factory()->create();
        $file = UserFile::factory()->for($user)->withContent('hola', 'hola.txt')->create();

        $this->actingAs($user)->post('/zip/cola', ['ids' => [$file->id], 'nombre' => 'Backup'])
            ->assertRedirect('/mis-descargas');

        $export = Export::sole();
        $this->assertSame(Export::PENDIENTE, $export->status);
        $this->assertSame([$file->id], $export->file_ids);
        $this->assertStringStartsWith('backup-', $export->name);

        Queue::assertPushed(GenerateZipExport::class, fn ($job) => $job->export->is($export));
    }

    public function test_job_builds_the_zip_and_marks_export_ready(): void
    {
        $user = User::factory()->create();
        $file = UserFile::factory()->for($user)->withContent('contenido', 'informe.txt')->create();
        $export = Export::create(['user_id' => $user->id, 'name' => 'informe.zip', 'file_ids' => [$file->id], 'files_count' => 1]);

        (new GenerateZipExport($export))->handle(app(ZipBuilder::class));

        $export->refresh();
        $this->assertSame(Export::LISTO, $export->status);
        Storage::disk('local')->assertExists($export->path);

        $zip = new ZipArchive;
        $zip->open(Storage::disk('local')->path($export->path));
        $this->assertSame('contenido', $zip->getFromName('informe.txt'));
        $zip->close();

        // Polling: el JSON de estado incluye la URL de descarga.
        $this->actingAs($user)->getJson('/mis-descargas/estado?ids='.$export->id)
            ->assertOk()
            ->assertJsonPath('0.status', 'listo')
            ->assertJsonPath('0.download_url', route('exports.download', $export));
    }

    public function test_job_failure_marks_export_as_error(): void
    {
        $user = User::factory()->create();
        $export = Export::create(['user_id' => $user->id, 'name' => 'x.zip', 'file_ids' => [999]]);

        // Sin Queue::fake la cola es «sync»: el Job se ejecuta, falla y llama a failed().
        GenerateZipExport::dispatch($export);

        $this->assertSame(Export::ERROR, $export->fresh()->status);
        $this->assertSame('No hay archivos que comprimir.', $export->fresh()->error);
    }

    private function readyExport(User $user): Export
    {
        $path = "exports/{$user->id}/abc-mio.zip";
        Storage::disk('local')->put($path, 'PK-fake');

        return Export::create(['user_id' => $user->id, 'name' => 'mio.zip', 'status' => Export::LISTO, 'path' => $path, 'file_ids' => [], 'size' => 7]);
    }

    public function test_owner_can_download_export(): void
    {
        $user = User::factory()->create();
        $export = $this->readyExport($user);

        $this->actingAs($user)->get("/mis-descargas/{$export->id}/descargar")
            ->assertOk()
            ->assertDownload('mio.zip');
    }

    public function test_other_user_gets_403_even_if_admin(): void
    {
        $owner = User::factory()->create();
        $export = $this->readyExport($owner);

        $this->actingAs(User::factory()->create())->get("/mis-descargas/{$export->id}/descargar")->assertForbidden();
        $this->actingAs(User::factory()->create(['is_admin' => true]))->get("/mis-descargas/{$export->id}/descargar")->assertForbidden();
        $this->actingAs(User::factory()->create())->delete("/mis-descargas/{$export->id}")->assertForbidden();
    }

    public function test_manipulated_path_outside_user_folder_is_not_served(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        Storage::disk('local')->put("exports/{$other->id}/ajeno.zip", 'PK');
        Storage::disk('local')->makeDirectory("exports/{$user->id}");

        $export = Export::create(['user_id' => $user->id, 'name' => 'x.zip', 'status' => Export::LISTO,
            'path' => "exports/{$user->id}/../{$other->id}/ajeno.zip", 'file_ids' => []]);

        $this->actingAs($user)->get("/mis-descargas/{$export->id}/descargar")->assertNotFound();
    }

    public function test_status_endpoint_only_returns_own_exports(): void
    {
        $user = User::factory()->create();
        $ajena = Export::create(['user_id' => User::factory()->create()->id, 'name' => 'a.zip', 'file_ids' => []]);

        $this->actingAs($user)->getJson('/mis-descargas/estado?ids='.$ajena->id)->assertOk()->assertExactJson([]);
    }

    public function test_deleting_export_removes_zip_file(): void
    {
        $user = User::factory()->create();
        $export = $this->readyExport($user);

        $this->actingAs($user)->delete("/mis-descargas/{$export->id}")->assertRedirect();

        $this->assertModelMissing($export);
        Storage::disk('local')->assertMissing($export->path);
    }

    public function test_purge_command_deletes_zips_older_than_24_hours(): void
    {
        $user = User::factory()->create();
        $vieja = $this->readyExport($user);
        $vieja->forceFill(['created_at' => now()->subHours(25)])->save();
        Storage::disk('local')->put("exports/{$user->id}/nueva.zip", 'PK');
        $nueva = Export::create(['user_id' => $user->id, 'name' => 'nueva.zip', 'status' => Export::LISTO, 'path' => "exports/{$user->id}/nueva.zip", 'file_ids' => []]);

        $this->artisan('zips:limpiar')->assertSuccessful();

        $this->assertModelMissing($vieja);
        Storage::disk('local')->assertMissing($vieja->path);
        $this->assertModelExists($nueva);
    }

    public function test_admin_panel_and_zip_of_a_user(): void
    {
        Queue::fake();
        $admin = User::factory()->create(['is_admin' => true]);
        $laura = User::factory()->create(['name' => 'Laura']);
        UserFile::factory()->for($laura)->withContent('a', 'a.txt')->create();

        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('Laura');

        $this->actingAs($admin)->post("/admin/usuarios/{$laura->id}/zip")->assertRedirect('/mis-descargas');

        $export = Export::sole();
        $this->assertSame($admin->id, $export->user_id);
        $this->assertSame($laura->id, $export->source_user_id);
        Queue::assertPushed(GenerateZipExport::class);
    }

    public function test_pages_render(): void
    {
        $user = User::factory()->create();
        UserFile::factory()->for($user)->withContent('a', 'a.txt')->create();

        $this->actingAs($user)->get('/archivos')->assertOk()->assertSee('Generar ZIP')->assertSee('a.txt');
        $this->actingAs($user)->get('/mis-descargas')->assertOk()->assertSee('Mis descargas');
    }

    public function test_login_works_with_demo_credentials(): void
    {
        User::factory()->create(['email' => 'laura@example.com']);

        $this->post('/login', ['email' => 'laura@example.com', 'password' => 'password'])->assertRedirect('/archivos');
        $this->assertAuthenticated();
    }
}
