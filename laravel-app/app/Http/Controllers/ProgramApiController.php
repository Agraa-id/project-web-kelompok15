<?php

namespace App\Http\Controllers;

use App\Models\Program;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProgramApiController extends Controller
{
    public function index(): JsonResponse
    {
        $programs = Program::query()
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'data' => $programs,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'deskripsi' => ['required', 'string', 'max:2000'],
        ]);

        $program = Program::create($validated);

        return response()->json([
            'message' => 'Program berhasil dibuat.',
            'data' => $program,
        ], 201);
    }

    public function show(Program $program): JsonResponse
    {
        return response()->json([
            'data' => $program,
        ]);
    }

    public function update(Request $request, Program $program): JsonResponse
    {
        $validated = $request->validate([
            'nama' => [
                $request->isMethod('PUT') ? 'required' : 'sometimes',
                'string',
                'max:120',
            ],
            'deskripsi' => [
                $request->isMethod('PUT') ? 'required' : 'sometimes',
                'string',
                'max:2000',
            ],
        ]);

        $program->update($validated);

        return response()->json([
            'message' => 'Program berhasil diperbarui.',
            'data' => $program->fresh(),
        ]);
    }

    public function destroy(Program $program): JsonResponse
    {
        $program->delete();

        return response()->json([
            'message' => 'Program berhasil dihapus.',
        ]);
    }
}
