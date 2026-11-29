<?php

namespace App\Services\Report;

use App\Enums\DeviceAccountsStatusEnum;
use App\Enums\DeviceStatusEnum;
use App\Enums\OrderStatusEnum;
use App\Enums\ServiceTypeEnum;
use App\Enums\StaticOrderTypeEnum;
use App\Models\Device\Device;
use App\Models\Device\DeviceAccount;
use App\Models\Order\Order;
use App\Models\Service\Service;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class ReportService
{
    public function getDevicesStats(): array
    {
        $inventory = Device::query()
            ->selectRaw(
                'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as sold_devices, SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as available_devices',
                [DeviceStatusEnum::SOLD->value, DeviceStatusEnum::AVAILABLE->value]
            )
            ->first();

        $accounts = DeviceAccount::query()
            ->selectRaw(
                'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as activated_devices, SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as expired_devices',
                [DeviceAccountsStatusEnum::ACTIVE->value, DeviceAccountsStatusEnum::EXPIRED->value]
            )
            ->first();

        return [
            ['name' => 'sold_devices', 'value' => (int) ($inventory->sold_devices ?? 0)],
            ['name' => 'available_devices', 'value' => (int) ($inventory->available_devices ?? 0)],
            ['name' => 'activated_devices', 'value' => (int) ($accounts->activated_devices ?? 0)],
            ['name' => 'expired_devices', 'value' => (int) ($accounts->expired_devices ?? 0)],
        ];
    }

    public function getOrdersStats(): array
    {
        $start = Carbon::today()->subDays(6)->startOfDay();

        $rows = Order::query()
            ->selectRaw('order_type_id, DATE(created_at) as order_date, COUNT(*) as aggregate')
            ->whereIn('order_type_id', [
                StaticOrderTypeEnum::ACTIVATION->value,
                StaticOrderTypeEnum::TERMINATION->value,
            ])
            ->where('status_id', '!=', OrderStatusEnum::CANCELLED->value)
            ->where('created_at', '>=', $start)
            ->groupBy('order_type_id')
            ->groupByRaw('DATE(created_at)')
            ->get();

        $activation = [];
        $termination = [];

        foreach ($rows as $row) {
            $date = Carbon::parse($row->order_date);
            $dayKey = $date->day . '/' . $date->month;
            $count = (int) $row->aggregate;

            if ((int) $row->order_type_id === StaticOrderTypeEnum::ACTIVATION->value) {
                $activation[$dayKey] = $count;
            } else {
                $termination[$dayKey] = $count;
            }
        }

        return [
            'activation_orders' => $this->fillLastSevenDays($activation),
            'termination_orders' => $this->fillLastSevenDays($termination),
        ];
    }

    public function getServicesStats(): array
    {
        $rows = Service::query()
            ->select('services.id', 'services.name')
            ->selectRaw('COUNT(DISTINCT device_accounts.id) as subscriptions_count')
            ->join('device_account_services', function ($join) {
                $join->on('device_account_services.subscription_id', '=', 'services.id')
                    ->where('device_account_services.is_base_service', true);
            })
            ->join('device_accounts', function ($join) {
                $join->on('device_accounts.id', '=', 'device_account_services.device_account_id')
                    ->where('device_accounts.status', DeviceAccountsStatusEnum::ACTIVE->value)
                    ->whereNull('device_accounts.deleted_at');
            })
            ->where('services.type', ServiceTypeEnum::SUBSCRIPTION->value)
            ->groupBy('services.id', 'services.name')
            ->orderByDesc('subscriptions_count')
            ->get();

        return $this->formatServiceDistribution($rows);
    }

    private function formatServiceDistribution(Collection $rows): array
    {
        $total = (int) $rows->sum('subscriptions_count');

        if ($total === 0) {
            return [
                'results' => [],
                'as_list' => [],
                'total' => 0,
            ];
        }

        $results = $rows->map(function (Service $service) use ($total) {
            $count = (int) $service->subscriptions_count;

            return (object) [
                'item_name' => $service->name,
                'count' => $count,
                'percent' => round(($count / $total) * 100, 2),
            ];
        })->values();

        return [
            'results' => $results->all(),
            'as_list' => $results->pluck('count')->all(),
            'total' => $total,
        ];
    }

    private function fillLastSevenDays(array $countsByDay): array
    {
        $series = [];

        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $dayKey = $date->day . '/' . $date->month;

            $series[] = [
                'day' => $dayKey,
                'count' => (int) ($countsByDay[$dayKey] ?? 0),
            ];
        }

        return $series;
    }
}
