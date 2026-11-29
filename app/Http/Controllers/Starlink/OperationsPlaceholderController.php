<?php

declare(strict_types=1);

namespace App\Http\Controllers\Starlink;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

/**
 * Phase 0 placeholder — Starlink operations relay lands in a later phase.
 */
class OperationsPlaceholderController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'module' => 'operations',
            'phase' => 0,
        ]);
    }
}
