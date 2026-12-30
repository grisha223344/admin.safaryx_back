<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AdminActionResource;
use App\Models\AdminAction;
use Illuminate\Http\JsonResponse;

class JournalController extends Controller
{
    public function index(): JsonResponse
    {
        $page = AdminAction::query()
            ->with('admin')
            ->latest()
            ->paginate(30);

        return response()->json([
            'data' => AdminActionResource::collection($page)->resolve(),
            'meta' => $this->pageMeta($page),
        ]);
    }
}
