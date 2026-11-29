<?php

namespace App\Http\Controllers\Subscripe;

use App\Http\Controllers\Controller;
use App\Http\Requests\Service\ChangeServiceRequest;
use App\Http\Requests\Subscribe\SubscribeRequest;
use App\Http\Requests\Subscribe\UnsubscribeRequest;
use App\Http\Resources\Subscribe\SubscriptionResource;
use App\Services\Service\SubscriptionService;
use Exception;
use Illuminate\Http\JsonResponse;

class SubscriptionController extends Controller
{
    public function __construct(protected SubscriptionService $subscriptionService) {}

    public function subscribe(SubscribeRequest $request): JsonResponse
    {
        try {
            $validated = $request->validated();

            $customer = $this->subscriptionService->subscribe(
                $validated['customer_id'],
                $validated['service_id']
            );

            return $this->successResponse(
                SubscriptionResource::make($customer),
                __('subscription.subscribed_successfully'),
                200
            );
        } catch (Exception $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }

    public function changeService(ChangeServiceRequest $request): JsonResponse
    {
        try {
            $validated = $request->validated();

            $customer = $this->subscriptionService->changeService(
                $validated['customer_id'],
                $validated['new_service_id']
            );

            return $this->successResponse(
                SubscriptionResource::make($customer),
                __('subscription.service_changed_successfully'),
                200
            );
        } catch (Exception $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }

    public function unsubscribe(UnsubscribeRequest $request): JsonResponse
    {
        try {
            $validated = $request->validated();

            $customer = $this->subscriptionService->unsubscribe(
                $validated['customer_id'],
                $validated['service_id']
            );

            return $this->successResponse(
                SubscriptionResource::make($customer),
                __('subscription.unsubscribed_successfully'),
                200
            );
        } catch (Exception $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }
}