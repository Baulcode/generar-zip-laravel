<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserFile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/archivos')->assertRedirect('/login');
    }

    public function test_user_can_upload_files_to_private_storage(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/archivos', [
            'archivos' => [
                UploadedFile::fake()->create('contrato.pdf', 120, 'application/pdf'),
                UploadedFile::fake()->createWithContent('notas.txt', "hola\n"),
            ],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(2, $user->files()->count());
        $file = $user->files()->where('original_name', 'contrato.pdf')->first();
        $this->assertStringStartsWith("users/{$user->id}/", $file->path);
        Storage::disk('local')->assertExists($file->path);
    }

    public function test_upload_rejects_disallowed_type_and_oversized_files(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/archivos', ['archivos' => [UploadedFile::fake()->create('script.php', 1, 'application/x-php')]])
            ->assertSessionHasErrors('archivos.0');

        $this->actingAs($user)->post('/archivos', ['archivos' => [UploadedFile::fake()->create('enorme.pdf', 6000, 'application/pdf')]])
            ->assertSessionHasErrors('archivos.0');

        $this->assertSame(0, UserFile::count());
    }

    public function test_user_can_delete_own_file_but_not_others(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $mine = UserFile::factory()->for($user)->withContent('a')->create();
        $theirs = UserFile::factory()->for($other)->withContent('b')->create();

        $this->actingAs($user)->delete("/archivos/{$theirs->id}")->assertForbidden();
        $this->actingAs($user)->delete("/archivos/{$mine->id}")->assertRedirect();

        $this->assertModelMissing($mine);
        Storage::disk('local')->assertMissing($mine->path);
        $this->assertModelExists($theirs);
    }
}
