<?php

declare(strict_types=1);

namespace App\Http\Controllers\Starlink;

use App\Http\Controllers\Controller;
use App\Models\User\User;
use App\Services\Intake\IntakeRequestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

final class IntakeController extends Controller
{
    public function __construct(
        private readonly IntakeRequestService $intake,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $status = $request->query('status');

        return response()->json([
            'ok' => true,
            'implemented' => true,
            'data' => $this->intake->list(is_string($status) ? $status : null),
        ]);
    }

    public function show(string $id): JsonResponse
    {
        $row = $this->intake->find($id);
        if ($row === null) {
            return response()->json(['ok' => false, 'code' => 'request_not_found'], 404);
        }

        return response()->json([
            'ok' => true,
            'implemented' => true,
            'data' => $this->intake->present($row),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validate([
            'type' => ['required', 'string', 'max:64'],
            'acc_number' => ['sometimes', 'nullable', 'string', 'max:64'],
            'payload' => ['sometimes', 'array'],
        ]);

        return response()->json([
            'ok' => true,
            'implemented' => true,
            'data' => $this->intake->create($user, $data),
        ], 201);
    }

    public function claim(Request $request, string $id): JsonResponse
    {
        return $this->mutate($request, $id, fn (User $u, $row) => $this->intake->claim($u, $row));
    }

    public function supplierHandoff(Request $request, string $id): JsonResponse
    {
        $reason = $request->input('reason');

        return $this->mutate(
            $request,
            $id,
            fn (User $u, $row) => $this->intake->handoff($u, $row, is_string($reason) ? $reason : null),
        );
    }

    public function withdraw(Request $request, string $id): JsonResponse
    {
        return $this->mutate($request, $id, fn (User $u, $row) => $this->intake->withdrawHandoff($u, $row));
    }

    public function convert(Request $request, string $id): JsonResponse
    {
        $data = $request->validate([
            'target' => ['required', 'string', 'max:64'],
        ]);

        return $this->mutate(
            $request,
            $id,
            fn (User $u, $row) => $this->intake->convert($u, $row, $data['target']),
        );
    }

    public function complete(Request $request, string $id): JsonResponse
    {
        $data = $request->validate([
            'time_source' => ['sometimes', 'string', 'max:32'],
            'payment_due_date' => ['sometimes', 'nullable', 'string', 'max:32'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ]);

        return $this->mutate(
            $request,
            $id,
            fn (User $u, $row) => $this->intake->complete($u, $row, $data),
        );
    }

    /**
     * @param  callable(User, \App\Models\Intake\IntakeRequest): array<string, mixed>  $action
     */
    private function mutate(Request $request, string $id, callable $action): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $row = $this->intake->find($id);
        if ($row === null) {
            return response()->json(['ok' => false, 'code' => 'request_not_found'], 404);
        }

        try {
            $data = $action($user, $row);
        } catch (InvalidArgumentException $e) {
            $code = $e->getMessage();

            return response()->json(['ok' => false, 'code' => $code], match ($code) {
                'forbidden' => 403,
                'validation_error' => 422,
                default => 409,
            });
        }

        return response()->json(['ok' => true, 'implemented' => true, 'data' => $data]);
    }
}
