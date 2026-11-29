<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

abstract class Controller
{
    public function successResponse($data = null, $message = null, $code= 200): JsonResponse
    {
        return response()->json([
            'success'=>true,
            'data' => $data,
            'message' => $message,
            'errors'=>null
            ],$code
        );
    }
    public function errorResponse($message=null, $code=null): JsonResponse
    {
        return response()->json([
            'success'=> false,
            'data' => null,
            'message'=> $message,
            'errors'=>null
            ],$code
        );
    }

    public function sendResponseWithPaginate($result, $filters, $message = 'success'): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data'    => $result,
            'meta'    => [
                'current_page' => $result->currentPage(),
                'last_page'    => $result->lastPage(),
                'per_page'     => $result->perPage(),
                'total'        => $result->total(),
            ],
            'filters' => $filters ?? [],
            'message' => $message,
            'errors'  => null,
        ]);
    }
}
