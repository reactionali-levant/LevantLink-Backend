<?php

namespace App\Http\Controllers\Order;

use App\Enums\OrderStatusEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Order\CancelOrderRequest;
use App\Http\Requests\Order\ChangeSubscriptionOrderRequest;
use App\Http\Requests\Device\ActivateDeviceRequest;
use App\Http\Requests\Device\ActivateExternalDeviceRequest;
use App\Http\Requests\Device\AddCustomerDeviceRequest;
use App\Http\Requests\Device\AddDeviceOrderRequest;
use App\Http\Requests\Device\StoreBulkCustomerDevicesRequest;
use App\Http\Requests\Order\InstallationOrderRequest;
use App\Http\Requests\Order\ReactivationOrderRequest;
use App\Http\Requests\Order\StorePurchaseOrderRequest;
use App\Http\Requests\Order\SuspendOrderRequest;
use App\Http\Requests\Order\TerminateDeviceRequest;
use App\Http\Resources\Order\OrderDetailResource;
use App\Http\Resources\Order\OrderResource;
use App\Http\Resources\Order\OrderStatusResource;
use App\Http\Resources\Order\OrderTypeResource;
use App\Models\Classification\Classification;
use App\Models\Order\Order;
use App\Models\Order\OrderType;
use App\Services\Order\OrderService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(protected OrderService $orderService) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->only(Order::filterKeys());

        $orders = $this->orderService->paginateFiltered(
            $filters,
            ['customer', 'orderType', 'status'],
            '*',
            $request->integer('per_page', 15)
        );

        return $this->sendResponseWithPaginate(
            OrderResource::collection($orders),
            Order::getAvailableFilters(),
            __('order.fetched_successfully')
        );
    }
    public function forClassification(Request $request, Classification $classification): JsonResponse
    {
        $orders = Order::query()
            ->whereIn('customer_id', $classification->scopedAgencies()->select('id'))
            ->with(['customer', 'orderType', 'status'])
            ->latest('id')
            ->paginate(min(100, max(1, $request->integer('per_page', 15))));

        return $this->sendResponseWithPaginate(
            OrderResource::collection($orders),
            [],
            __('order.fetched_successfully')
        );
    }

    public function classificationAgencyOptions(Classification $classification): JsonResponse
    {
        $agencies = $classification->scopedAgencies()
            ->with('classification:id,name')
            ->orderBy('full_name')
            ->orderBy('id')
            ->get(['id', 'full_name', 'classification_id'])
            ->map(fn ($agency) => [
                'id' => $agency->id,
                'name' => $agency->full_name,
                'parent_name' => $classification->id !== (int) $agency->classification_id
                    ? $agency->classification?->name
                    : null,
            ]);

        return $this->successResponse($agencies, __('classification.fetched_successfully'));
    }

    public function show(int $id): JsonResponse
    {
        $order = $this->orderService->findById($id, ['*'], [
            'customer',
            'warehouse',
            'orderType',
            'status',
            'invoice.type',
            'invoice.status',
            'invoice.items.device',
            'invoice.items.service',
            'orderPurchases.deviceModel',
            'customerDevice.deviceModel',
            'account',
            'orderUpdates.oldService',
            'orderUpdates.newService',
            'logs' => fn($q) => $q->with(['newStatus', 'oldStatus', 'createdBy'])
        ]);

        if (! $order) {
            return $this->errorResponse(__('order.not_found'), 404);
        }

        return $this->successResponse(
            OrderDetailResource::make($order),
            __('order.details_fetched')
        );
    }

    public function createPurchaseOrder(StorePurchaseOrderRequest $request): JsonResponse
    {
        try {
            $order = $this->orderService->createPurchaseOrder($request->validated());

            return $this->successResponse(
                new OrderDetailResource($order),
                __('order.purchase_order_created_successfully'),
                201
            );
        } catch (Exception $e) {
            return $this->errorResponse($e->getMessage(), 422);
        }
    }

    public function addCustomerDeviceByOrder(AddCustomerDeviceRequest $request): JsonResponse
    {
        try {
            $order = $this->orderService->addCustomerDeviceByOrder($request->validated());

            return $this->successResponse(
                new OrderDetailResource($order),
                __('order.device_attached_to_order_successfully')
            );
        } catch (Exception $e) {
            return $this->errorResponse($e->getMessage(), 422);
        }
    }

    public function addBulkCustomerDevicesByOrder(StoreBulkCustomerDevicesRequest $request): JsonResponse
    {
        try {
            $order = $this->orderService->addBulkCustomerDevicesByOrder($request->validated());

            return $this->successResponse(
                new OrderDetailResource($order),
                __('order.devices_attached_to_order_successfully')
            );
        } catch (Exception $e) {
            return $this->errorResponse($e->getMessage(), 422);
        }
    }

    public function addDeviceOrder(AddDeviceOrderRequest $request): JsonResponse
    {
        try {
            $order = $this->orderService->addDeviceOrder($request->validated());

            return $this->successResponse(
                new OrderDetailResource($order),
                __('order.add_device_created_successfully'),
                201
            );
        } catch (Exception $e) {
            return $this->errorResponse($e->getMessage(), 422);
        }
    }

    public function stepForward(int $id): JsonResponse
    {
        try {
            $order = $this->orderService->stepForward($id);

            return $this->successResponse(
                OrderDetailResource::make($order),
                __('order.stepped_forward_successfully')
            );
        } catch (Exception $e) {
            return $this->errorResponse($e->getMessage(), 422);
        }
    }

    public function activateDevice(ActivateDeviceRequest $request): JsonResponse
    {
        try {
            $order = $this->orderService->activateCustomerDevice($request->validated());

            return $this->successResponse(
                new OrderDetailResource($order),
                __('order.order_created_successfully')
            );
        } catch (Exception $e) {
            return $this->errorResponse($e->getMessage(), 422);
        }
    }

    public function cancelOrder(CancelOrderRequest $request, int $id): JsonResponse
    {
        try {
            $order = $this->orderService->cancelOrder($id, $request->input('cancel_note'));

            return $this->successResponse(
                new OrderResource($order),
                __('order.cancelled_successfully')
            );
        } catch (Exception $e) {
            return $this->errorResponse($e->getMessage(), 422);
        }
    }

    public function orderStatuses(Request $request): JsonResponse
    {
        $orderTypeId = $request->integer('order_type_id') ?: null;

        $statuses = array_map(
            fn(OrderStatusEnum $status) => new OrderStatusResource($status),
            OrderStatusEnum::casesForOrderType($orderTypeId)
        );

        return $this->successResponse(
            $statuses,
            __('order.statuses_fetched_successfully')
        );
    }

    public function orderTypes()
    {
        $orderTypes = OrderType::all();

        return $this->successResponse(
            OrderTypeResource::collection($orderTypes),
            __('order.types_fetched_successfully')
        );
    }

    public function terminateDevice(TerminateDeviceRequest $request): JsonResponse
    {
        $order = $this->orderService->createTerminationOrder($request->validated());

        return $this->successResponse(
            new OrderDetailResource($order),
            __('order.termination_order_created_successfully'),
            201
        );
    }

    public function createSuspendOrder(SuspendOrderRequest $request): JsonResponse
    {
        try {
            $order = $this->orderService->createSuspendOrder($request->validated());

            return $this->successResponse(
                new OrderDetailResource($order),
                __('order.suspend_order_created_successfully'),
                201
            );
        } catch (Exception $e) {
            return $this->errorResponse($e->getMessage(), 422);
        }
    }

    public function createReactivationOrder(ReactivationOrderRequest $request): JsonResponse
    {
        try {
            $order = $this->orderService->createReactivationOrder($request->validated());

            return $this->successResponse(
                new OrderDetailResource($order),
                __('order.reactivation_order_created_successfully', [], $request->getPreferredLanguage(['ar', 'en'])),
                201
            );
        } catch (Exception $e) {
            return $this->errorResponse($e->getMessage(), 422);
        }
    }

    public function createInstallationOrder(InstallationOrderRequest $request): JsonResponse
    {
        try {
            $order = $this->orderService->createInstallationOrder($request->validated());

            return $this->successResponse(
                new OrderDetailResource($order),
                __('order.installation_order_created_successfully'),
                201
            );
        } catch (Exception $e) {
            return $this->errorResponse($e->getMessage(), 422);
        }
    }

    public function createChangeSubscriptionOrder(ChangeSubscriptionOrderRequest $request): JsonResponse
    {
        try {
            $order = $this->orderService->createChangeSubscriptionOrder($request->validated());

            return $this->successResponse(
                new OrderDetailResource($order),
                __('order.change_subscription_order_created_successfully'),
                201
            );
        } catch (Exception $e) {
            return $this->errorResponse($e->getMessage(), 422);
        }
    }
}
