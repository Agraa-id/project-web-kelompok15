<?php

namespace Tests\Feature;

use App\Models\Program;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProgramCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_displays_saved_programs(): void
    {
        Program::create([
            'nama' => 'Servis rutin',
            'deskripsi' => 'Periksa rem dan ganti oli.',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSeeText('Program Prioritas')
            ->assertSeeText('Servis rutin');
    }

    public function test_program_can_be_created(): void
    {
        Storage::fake('public');

        $this->post(route('programs.store'), [
            'nama' => 'Ganti oli',
            'deskripsi' => 'Ganti oli mesin setiap 2.000 km.',
            'image' => UploadedFile::fake()->image('oli.jpg'),
        ])
            ->assertRedirect(route('programs.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('programs', [
            'nama' => 'Ganti oli',
            'deskripsi' => 'Ganti oli mesin setiap 2.000 km.',
        ]);
    }

    public function test_program_image_is_uploaded_saved_and_displayed(): void
    {
        Storage::fake('public');

        $this->post(route('programs.store'), [
            'nama' => 'Ganti oli',
            'deskripsi' => 'Ganti oli mesin secara berkala.',
            'image' => UploadedFile::fake()->image('oli.jpg'),
        ])->assertRedirect(route('programs.index'));

        $program = Program::firstOrFail();
        $this->assertNotNull($program->image);
        Storage::disk('public')->assertExists($program->image);

        $this->get(route('programs.index'))
            ->assertOk()
            ->assertSee('storage/'.$program->image, false)
            ->assertSee('alt="Ganti oli"', false);
    }

    public function test_program_image_is_required_when_creating(): void
    {
        $this->post(route('programs.store'), [
            'nama' => 'Ganti oli',
            'deskripsi' => 'Ganti oli mesin secara berkala.',
        ])->assertSessionHasErrors('image');
    }

    public function test_program_image_must_be_an_image_within_size_limit(): void
    {
        $payload = [
            'nama' => 'Ganti oli',
            'deskripsi' => 'Ganti oli mesin secara berkala.',
        ];

        $this->post(route('programs.store'), [
            ...$payload,
            'image' => UploadedFile::fake()->create('catatan.txt', 10, 'text/plain'),
        ])->assertSessionHasErrors('image');

        $this->post(route('programs.store'), [
            ...$payload,
            'image' => UploadedFile::fake()->image('besar.jpg')->size(2049),
        ])->assertSessionHasErrors('image');
    }

    public function test_program_can_be_updated(): void
    {
        $program = Program::create([
            'nama' => 'Servis awal',
            'deskripsi' => 'Pemeriksaan awal.',
        ]);

        $this->put(route('programs.update', $program), [
            'nama' => 'Servis berkala',
            'deskripsi' => 'Periksa kondisi motor setiap bulan.',
        ])
            ->assertRedirect(route('programs.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('programs', [
            'id' => $program->id,
            'nama' => 'Servis berkala',
            'deskripsi' => 'Periksa kondisi motor setiap bulan.',
        ]);
    }

    public function test_program_image_can_be_replaced_and_is_removed_when_program_is_deleted(): void
    {
        Storage::fake('public');

        $program = Program::create([
            'nama' => 'Servis awal',
            'deskripsi' => 'Pemeriksaan awal.',
        ]);
        $previousImage = UploadedFile::fake()->image('lama.jpg')->store('programs', 'public');
        $program->update(['image' => $previousImage]);

        $this->put(route('programs.update', $program), [
            'nama' => 'Servis berkala',
            'deskripsi' => 'Pemeriksaan berkala.',
            'image' => UploadedFile::fake()->image('baru.jpg'),
        ])->assertRedirect(route('programs.index'));

        $program->refresh();
        $this->assertNotSame($previousImage, $program->image);
        Storage::disk('public')->assertMissing($previousImage);
        Storage::disk('public')->assertExists($program->image);

        $this->delete(route('programs.destroy', $program))
            ->assertRedirect(route('programs.index'));

        Storage::disk('public')->assertMissing($program->image);
    }

    public function test_program_can_be_deleted(): void
    {
        $program = Program::create([
            'nama' => 'Program sementara',
            'deskripsi' => 'Data yang akan dihapus.',
        ]);

        $this->delete(route('programs.destroy', $program))
            ->assertRedirect(route('programs.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('programs', ['id' => $program->id]);
    }

    public function test_program_name_is_required(): void
    {
        $this->post(route('programs.store'), [
            'nama' => '',
            'deskripsi' => 'Deskripsi program.',
        ])->assertSessionHasErrors('nama');
    }

    public function test_program_description_is_required(): void
    {
        $this->post(route('programs.store'), [
            'nama' => 'Program baru',
            'deskripsi' => '',
        ])->assertSessionHasErrors('deskripsi');
    }

    public function test_program_update_validation_is_applied(): void
    {
        $program = Program::create([
            'nama' => 'Nama lama',
            'deskripsi' => 'Deskripsi lama.',
        ]);

        $this->put(route('programs.update', $program), [
            'nama' => str_repeat('A', 121),
            'deskripsi' => '',
        ])
            ->assertSessionHasErrors(['nama', 'deskripsi']);
    }

    public function test_create_route_opens_program_index(): void
    {
        $this->get(route('programs.create'))
            ->assertRedirect(route('programs.index'));
    }
}
