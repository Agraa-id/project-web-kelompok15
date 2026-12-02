<?php

namespace App\Http\Controllers;

use App\Models\Program;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProgramController extends Controller
{
    public function index(): View
    {
        $programs = Program::query()
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();

        return view('programs.index', compact('programs'));
    }

    public function create(): RedirectResponse
    {
        return redirect()->route('programs.index');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'deskripsi' => ['required', 'string', 'max:2000'],
            'image' => ['required', 'image', 'max:2048'],
        ], [
            'image.required' => 'Pilih gambar untuk program ini.',
            'image.image' => 'File yang diunggah harus berupa gambar.',
            'image.max' => 'Ukuran gambar maksimal 2 MB.',
        ]);

        $imagePath = $request->file('image')->store('programs', 'public');
        if ($imagePath === false) {
            return back()
                ->withInput()
                ->withErrors(['image' => 'Gambar gagal disimpan. Silakan coba lagi.']);
        }

        $validated['image'] = $imagePath;
        Program::create($validated);

        return redirect()
            ->route('programs.index')
            ->with('status', 'Program berhasil ditambahkan.');
    }

    public function edit(Program $program): View
    {
        return view('programs.edit', compact('program'));
    }

    public function update(Request $request, Program $program): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'deskripsi' => ['required', 'string', 'max:2000'],
            'image' => ['nullable', 'image', 'max:2048'],
        ], [
            'image.image' => 'File yang diunggah harus berupa gambar.',
            'image.max' => 'Ukuran gambar maksimal 2 MB.',
        ]);

        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('programs', 'public');
            if ($imagePath === false) {
                return back()
                    ->withInput()
                    ->withErrors(['image' => 'Gambar gagal disimpan. Silakan coba lagi.']);
            }

            $previousImage = $program->image;
            $validated['image'] = $imagePath;
        }

        $program->update($validated);

        if (isset($previousImage)) {
            Storage::disk('public')->delete($previousImage);
        }

        return redirect()
            ->route('programs.index')
            ->with('status', 'Program berhasil diperbarui.');
    }

    public function destroy(Program $program): RedirectResponse
    {
        $imagePath = $program->image;
        $program->delete();

        if ($imagePath !== null) {
            Storage::disk('public')->delete($imagePath);
        }

        return redirect()
            ->route('programs.index')
            ->with('status', 'Program berhasil dihapus.');
    }
}
