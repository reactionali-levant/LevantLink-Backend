<?php

namespace App\Services\DashBoard;

use App\Enums\CustomerTypeEnum;
use App\Enums\OrderStatusEnum;
use App\Enums\StaticOrderTypeEnum;
use App\Enums\TicketStatusEnum;
use App\Models\Device\Device;
use App\Models\Order\Order;
use App\Models\Order\OrderLog;
use App\Models\Service\Service;
use App\Models\Ticket\Ticket;
use App\Models\User\Customer;
use App\Models\User\User;
use App\Models\Warehouse\Warehouse;
use App\Services\BaseService;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class DashBoardService extends BaseService
{
    public function getOperationalStats(): array
    {
        return [
            'cards'                 => $this->getCardsStats(),
            'customer_distribution' => $this->getCustomerDistribution(),
            'warehouses_breakdown'  => $this->getWarehousesBreakdown(),
            'device_sales'          => $this->getDeviceSalesStats(),
        ];
    }

    private function getCardsStats(): array
    {
        return [
            'total_devices'             => Device::count(),
            'total_orders'              => Order::count(),
            'total_services'            => Service::count(),
            'total_customers'           => Customer::count(),
            'total_government_agencies' => Customer::where('type', CustomerTypeEnum::GOVERNMENT_AGENCY->value)->count(),
            'total_warehouses'          => Warehouse::count(),
            'total_users'               => User::count(),
            'total_open_tickets' => Ticket::where('status_id', TicketStatusEnum::OPEN->value)->count(),
        ];
    }

    private function getCustomerDistribution(): array
    {
        $totalCustomers = Customer::count();
        $grouped = Customer::query()
            ->selectRaw('type, count(*) as count')
            ->groupBy('type')
            ->pluck('count', 'type');

        return [
            'individuals' => $grouped[CustomerTypeEnum::PERSON->value] ?? 0,
            'companies'   => $grouped[CustomerTypeEnum::COMPANY->value] ?? 0,
            'government'  => $grouped[CustomerTypeEnum::GOVERNMENT_AGENCY->value] ?? 0,
            'total'       => $totalCustomers,
        ];
    }

    private function getWarehousesBreakdown(): Collection
    {
        return Warehouse::withCount('devices')
            ->get()
            ->map(fn(Warehouse $warehouse) => [
                'warehouse_id'   => $warehouse->id,
                'warehouse_name' => $warehouse->name,
                'count'          => $warehouse->devices_count,
            ]);
    }

    private function getDeviceSalesStats(): array
    {
        $today = Carbon::today();
        $currentStart = $today->copy()->subDays(6);
        $previousStart = $currentStart->copy()->subDays(7);
        $tomorrow = $today->copy()->addDay();
        $completedStatus = OrderStatusEnum::COMPLETED->value;
        $completions = OrderLog::query()
            ->where('new_status_id', $completedStatus)
            ->selectRaw('order_id, MAX(created_at) as completed_at')
            ->groupBy('order_id');

        // Older completed orders may predate the status log.
        $completedAt = 'COALESCE(completions.completed_at, orders.updated_at)';
        $sales = Order::query()
            ->leftJoinSub($completions, 'completions', 'completions.order_id', '=', 'orders.id')
            ->join('order_purchases', 'order_purchases.order_id', '=', 'orders.id')
            ->join('customers', 'customers.id', '=', 'orders.customer_id')
            ->where('orders.order_type_id', StaticOrderTypeEnum::PURCHASE->value)
            ->where('orders.status_id', $completedStatus)
            ->whereIn('customers.type', CustomerTypeEnum::values())
            ->whereRaw("{$completedAt} >= ? AND {$completedAt} < ?", [$previousStart, $tomorrow])
            ->selectRaw("DATE({$completedAt}) as sale_day, customers.type as customer_type, SUM(order_purchases.quantity) as quantity")
            ->groupByRaw("DATE({$completedAt}), customers.type")
            ->get()
            ->groupBy('sale_day');

        $seriesTypes = [
            'individuals' => CustomerTypeEnum::PERSON->value,
            'companies'   => CustomerTypeEnum::COMPANY->value,
            'government'  => CustomerTypeEnum::GOVERNMENT_AGENCY->value,
        ];
        $chartLabels = [];
        $series = array_fill_keys(array_keys($seriesTypes), []);
        for ($date = $currentStart->copy(); $date->lt($tomorrow); $date->addDay()) {
            $chartLabels[] = $date->format('m/d');
            $dayTotals = $sales->get($date->toDateString(), collect())->pluck('quantity', 'customer_type');
            foreach ($seriesTypes as $key => $type) {
                $series[$key][] = (int) ($dayTotals[$type] ?? 0);
            }
        }

        $currentWeekTotal = array_sum(array_map('array_sum', $series));
        $previousWeekTotal = (int) $sales
            ->filter(fn (Collection $rows, string $day) => $day < $currentStart->toDateString())
            ->sum(fn (Collection $rows) => $rows->sum('quantity'));

        return [
            'total_weekly_sales' => $currentWeekTotal,
            'growth_percentage'  => $previousWeekTotal > 0
                ? round((($currentWeekTotal - $previousWeekTotal) / $previousWeekTotal) * 100, 1)
                : null,
            'chart' => [
                'labels' => $chartLabels,
                'series' => $series,
            ],
        ];
    }

    public function getDevicesCountPerWarehouse(array $filters = []): Collection
    {
        return Warehouse::query()
            ->when(!empty($filters['area_id']), function ($query) use ($filters) {
                $query->where('area_id', $filters['area_id']);
            })
            ->withCount('devices')
            ->get();
    }
}
