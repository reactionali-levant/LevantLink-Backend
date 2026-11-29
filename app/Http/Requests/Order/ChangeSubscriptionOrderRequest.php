<?php

namespace App\Http\Requests\Order;

use App\Enums\DeviceAccountsStatusEnum;
use App\Enums\ServiceTypeEnum;
use App\Http\Requests\BaseRequest;
use App\Models\Device\DeviceAccount;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ChangeSubscriptionOrderRequest extends BaseRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'device_account_id' => ['required', 'integer', 'exists:device_accounts,id,deleted_at,NULL'],
            'subscription_id'   => [
                'required',
                'integer',
                Rule::exists('services', 'id')->where(function ($query) {
                    $query->where('type', ServiceTypeEnum::SUBSCRIPTION->value);
                }),
            ],
            'direct_change'     => ['required', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $account = DeviceAccount::with('baseSubscription')->find($this->integer('device_account_id'));

            if (! $account) {
                return;
            }

            if ($account->status === DeviceAccountsStatusEnum::SUSPENDED) {
                $validator->errors()->add(
                    'device_account_id',
                    __('order.account_cannot_change_subscription_when_suspended')
                );

                return;
            }

            if ($account->status === DeviceAccountsStatusEnum::TERMINATED) {
                $validator->errors()->add(
                    'device_account_id',
                    __('order.account_cannot_change_subscription_when_terminated')
                );

                return;
            }

            if (! $account->baseSubscription) {
                $validator->errors()->add(
                    'device_account_id',
                    __('order.account_has_no_base_subscription')
                );

                return;
            }

            if ((int) $account->baseSubscription->subscription_id === $this->integer('subscription_id')) {
                $validator->errors()->add(
                    'subscription_id',
                    __('order.subscription_must_be_different')
                );
            }
        });
    }
}
