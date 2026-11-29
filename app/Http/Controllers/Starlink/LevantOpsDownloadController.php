<?php

declare(strict_types=1);

namespace App\Http\Controllers\Starlink;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use PharData;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

final class LevantOpsDownloadController extends Controller
{
    public function __invoke(Request $request): BinaryFileResponse
    {
        abort_if($request->user()->isDisabled(), 403);
        $source = base_path('extension');
        abort_unless(is_file($source.'/manifest.json'), 404);

        $path = storage_path('app/levant-ops-'.Str::uuid().'.zip');
        try {
            $archive = new PharData($path);
            $files = [
                $source.'/manifest.json',
                ...glob($source.'/*.{js,css,html}', GLOB_BRACE),
                ...glob($source.'/ops/*.{js,css}', GLOB_BRACE),
            ];
            foreach ($files as $file) {
                $archive->addFile($file, substr($file, strlen($source) + 1));
            }
            unset($archive);

            return response()->download($path, 'levant-ops.zip', [
                'Content-Type' => 'application/zip',
                'Cache-Control' => 'private, no-store',
            ])->deleteFileAfterSend();
        } catch (Throwable $exception) {
            if (is_file($path)) {
                unlink($path);
            }

            throw $exception;
        }
    }
}
