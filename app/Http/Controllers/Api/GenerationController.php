<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\GenerationResource;
use App\Models\Generation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GenerationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', '');
        $modality = (string) $request->query('modality', '');

        $page = Generation::query()
            ->with(['user', 'aiModel'])
            ->when(in_array($status, ['pending', 'completed', 'failed'], true), function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->when(in_array($modality, ['photo', 'video', 'text'], true), function ($query) use ($modality) {
                $query->where('modality', $modality);
            })
            ->when($search !== '', function ($query) use ($search) {
                $needle = '%'.mb_strtolower($search).'%';
                $query->where(function ($inner) use ($needle) {
                    $inner->whereRaw('lower(prompt) like ?', [$needle])
                        ->orWhereRaw('lower(public_id) like ?', [$needle]);
                });
            })
            ->latest()
            ->paginate(20);

        return response()->json([
            'data' => GenerationResource::collection($page)->resolve(),
            'meta' => $this->pageMeta($page),
        ]);
    }

    public function show(Generation $generation): GenerationResource
    {
        $generation->load(['user', 'aiModel']);

        return (new GenerationResource($generation))->additional([
            'result_text' => $generation->result_text,
        ]);
    }
}
