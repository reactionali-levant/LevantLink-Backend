<?php

namespace App\Http\Controllers\Device;

use App\Http\Controllers\Controller;
use App\Http\Requests\Device\AssignDeviceAccountRequest;
use App\Http\Requests\Device\ReserveDeviceAccountMailboxRequest;
use App\Http\Resources\Device\DeviceAccountDetailResource;
use App\Http\Resources\Device\DeviceAccountResource;
use App\Http\Resources\Invoice\InvoiceResource;
use App\Http\Resources\Order\OrderResource;
use App\Models\Device\DeviceAccount;
use App\Services\Device\DeviceAccountMailboxAllocator;
use App\Services\Device\DeviceAccountService;
use App\Support\Audit\AuditLogger;
use App\Support\Billing\AccountIdentifier;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class DeviceAccountController extends Controller
{
    public function __construct(
        protected DeviceAccountService $deviceAccountService,
        protected DeviceAccountMailboxAllocator $mailboxes,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->all();

        $accounts = $this->deviceAccountService->paginateFiltered(
            $filters,
            [],
            '*',
            $request->integer('per_page', 15)
        );

        return $this->sendResponseWithPaginate(
            DeviceAccountResource::collection($accounts),
            DeviceAccount::getAvailableFilters(),
            __('device_account.fetched_successfully')
        );
    }

    public function assignToCustomer(AssignDeviceAccountRequest $request): JsonResponse
    {
        $account = $this->deviceAccountService->assignToCustomer($request->validated());

        return $this->successResponse(DeviceAccountResource::make($account), __('device_account.assigned_successfully'), 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $account = $this->deviceAccountService->findById($id);

        if (! $account) {
            return $this->errorResponse(__('device_account.not_found'), 404);
        }

        if ($request->boolean('with_customer')) {
            $account->load('customer');
        }

        if ($request->boolean('with_customer_device')) {
            $account->load('customerDevice');
        }

        return $this->successResponse(DeviceAccountDetailResource::make($account), __('device_account.details_fetched'));
    }

    public function updateAccNumber(Request $request, int $id, AuditLogger $audit): JsonResponse
    {
        $data = $request->validate(['acc_number' => ['present', 'nullable', 'string', 'max:64']]);
        $acc = AccountIdentifier::normalize($data['acc_number']);

        try {
            [$account, $previous] = DB::transaction(function () use ($id, $acc): array {
                $account = DeviceAccount::query()->lockForUpdate()->findOrFail($id);
                $previous = $account->acc_number;
                $account->update(['acc_number' => $acc]);

                return [$account, $previous];
            });
        } catch (UniqueConstraintViolationException) {
            return $this->errorResponse(__('device_account.acc_number_conflict'), 422);
        }

        if ($previous !== $account->acc_number) {
            $audit->success('accounts', 'device_account.acc_number_updated', $request->user(), [
                'device_account_id' => $account->id,
                'previous_acc_number' => $previous,
                'acc_number' => $account->acc_number,
            ]);
        }

        return $this->successResponse(
            DeviceAccountDetailResource::make($account),
            __('device_account.acc_number_updated'),
        );
    }

    public function updateAlameenCode(Request $request, int $id): JsonResponse
    {
        $data = $request->validate(['alameen_code' => ['present', 'nullable', 'string', 'max:255']]);
        $account = DB::transaction(function () use ($id, $data): DeviceAccount {
            $account = DeviceAccount::query()->lockForUpdate()->findOrFail($id);
            $account->update(['alameen_code' => AccountIdentifier::normalize($data['alameen_code'])]);

            return $account;
        });

        return $this->successResponse(
            DeviceAccountDetailResource::make($account),
            __('device_account.alameen_code_updated'),
        );
    }

    public function destroy(int $id): JsonResponse
    {
        $account = $this->deviceAccountService->findById($id);

        if (! $account) {
            return $this->errorResponse(__('device_account.not_found'), 404);
        }

        $this->deviceAccountService->deleteById($id);

        return $this->successResponse(null, __('device_account.deleted_successfully'));
    }

    public function reserveMailbox(ReserveDeviceAccountMailboxRequest $request, int $id): JsonResponse
    {
        $account = $this->deviceAccountService->findById($id);
        if (! $account) {
            return $this->errorResponse(__('device_account.not_found'), 404);
        }

        $user = $request->user();
        if (! $user) {
            return $this->errorResponse(__('device_account.not_found'), 401);
        }

        try {
            $reservation = $this->mailboxes->reserve($user, $account, $request->validated('billing_day'));
        } catch (InvalidArgumentException $e) {
            return $this->errorResponse($e->getMessage(), 422);
        }

        $created = ($reservation['outcome'] ?? '') === DeviceAccountMailboxAllocator::OUTCOME_RESERVED;

        return $this->successResponse(
            $reservation,
            __('device_account.assigned_successfully'),
            $created ? 201 : 200
        );
    }

    public function commitMailbox(string $publicId): JsonResponse
    {
        try {
            $reservation = $this->mailboxes->commit($publicId);
        } catch (InvalidArgumentException $e) {
            $missing = $e->getMessage() === 'الحجز غير موجود';

            return $this->errorResponse($e->getMessage(), $missing ? 404 : 422);
        }

        return $this->successResponse($reservation, __('device_account.assigned_successfully'));
    }

    public function releaseMailbox(string $publicId): JsonResponse
    {
        try {
            $reservation = $this->mailboxes->release($publicId);
        } catch (InvalidArgumentException $e) {
            $missing = $e->getMessage() === 'الحجز غير موجود';

            return $this->errorResponse($e->getMessage(), $missing ? 404 : 422);
        }

        return $this->successResponse($reservation, __('device_account.assigned_successfully'));
    }

    public function getOrders(int $accountId): JsonResponse
    {
        $deviceAccount = $this->deviceAccountService->findById($accountId);

        if (! $deviceAccount) {
            return $this->errorResponse(__('device.account_not_found'), 404);
        }

        $orders = $this->deviceAccountService->getDeviceAccountOrders($accountId);

        if ($orders->isEmpty()) {
            return $this->successResponse([], __('order.no_orders_found'));
        }

        return $this->sendResponseWithPaginate(
            OrderResource::collection($orders),
            __('order.fetched_successfully')
        );
    }

    public function getInvoices(int $accountId): JsonResponse
    {
        $deviceAccount = $this->deviceAccountService->findById($accountId);

        if (! $deviceAccount) {
            return $this->errorResponse(__('device.account_not_found'), 404);
        }

        $invoices = $this->deviceAccountService->getDeviceAccountInvoices($accountId);

        if ($invoices->isEmpty()) {
            return $this->successResponse([], __('invoice.no_invoices_found'));
        }

        return $this->sendResponseWithPaginate(
            InvoiceResource::collection($invoices),
            __('invoice.fetched_successfully')
        );
    }
}
