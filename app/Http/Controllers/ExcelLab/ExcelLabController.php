<?php

declare(strict_types=1);

namespace App\Http\Controllers\ExcelLab;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

/**
 * Excel lab surface — disabled by default via EXCEL_LAB_ENABLED.
 */
final class ExcelLabController extends Controller
{
    public function disabled(): JsonResponse
    {
        if (! (bool) config('excel_lab.enabled', false)) {
            return response()->json([
                'ok' => false,
                'code' => 'excel_lab_disabled',
                'message' => 'Excel lab is disabled. Set EXCEL_LAB_ENABLED=true to enable.',
            ], 404);
        }

        return response()->json([
            'ok' => true,
            'module' => 'excel-lab',
            'implemented' => false,
            'message' => 'Excel lab is enabled but bulk tools are not wired yet.',
        ], 501);
    }
}
