<?php

namespace Tests\Feature;

use App\Models\Program;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProgramApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_lists_programs(): void
    {
        Program::create([
            'nama' => 'Servis rutin',
            'deskripsi' => 'Periksa rem dan ganti oli.',
        ]);

        $this->getJson('/api/programs')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nama', 'Servis rutin');
    }

    public function test_api_creates_program(): void
    {
        $this->postJson('/api/programs', [
            'nama' => 'Ganti oli',
            'deskripsi' => 'Ganti oli mesin setiap 2.000 km.',
        ])
            ->assertCreated()
            ->assertJsonPath('data.nama', 'Ganti oli');

        $this->assertDatabaseHas('programs', [
            'nama' => 'Ganti oli',
        ]);
    }

    public function test_api_returns_single_program(): void
    {
        $program = Program::create([
            'nama' => 'Servis awal',
            'deskripsi' => 'Pemeriksaan awal.',
        ]);

        $this->getJson("/api/programs/{$program->id}")
            ->assertOk()
            ->assertJsonPath('data.nama', 'Servis awal');
    }

    public function test_api_updates_program_with_put_and_patch(): void
    {
        $program = Program::create([
            'nama' => 'Nama lama',
            'deskripsi' => 'Deskripsi lama.',
        ]);

        $this->putJson("/api/programs/{$program->id}", [
            'nama' => 'Nama baru',
            'deskripsi' => 'Deskripsi baru.',
        ])
            ->assertOk()
            ->assertJsonPath('data.nama', 'Nama baru');

        $this->patchJson("/api/programs/{$program->id}", [
            'nama' => 'Nama hasil patch',
        ])
            ->assertOk()
            ->assertJsonPath('data.nama', 'Nama hasil patch')
            ->assertJsonPath('data.deskripsi', 'Deskripsi baru.');
    }

    public function test_api_deletes_program(): void
    {
        $program = Program::create([
            'nama' => 'Program sementara',
            'deskripsi' => 'Data yang akan dihapus.',
        ]);

        $this->deleteJson("/api/programs/{$program->id}")
            ->assertOk();

        $this->assertDatabaseMissing('programs', ['id' => $program->id]);
    }

    public function test_api_rejects_invalid_program(): void
    {
        $this->postJson('/api/programs', [
            'nama' => '',
            'deskripsi' => '',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nama', 'deskripsi']);
    }

    public function test_api_returns_not_found_for_unknown_program(): void
    {
        $this->getJson('/api/programs/999999')
            ->assertNotFound();
    }
}
