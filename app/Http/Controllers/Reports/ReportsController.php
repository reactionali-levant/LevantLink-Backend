<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Services\Report\ReportService;
use Illuminate\Http\JsonResponse;

class ReportsController extends Controller
{
    public function __construct(protected ReportService $reportService) {}

    public function devicesStats(): JsonResponse
    {
        return $this->successResponse(
            $this->reportService->getDevicesStats(),
            __('report.devices_stats_fetched')
        );
    }

    public function ordersStats(): JsonResponse
    {
        return $this->successResponse(
            $this->reportService->getOrdersStats(),
            __('report.orders_stats_fetched')
        );
    }

    public function servicesStats(): JsonResponse
    {
        return $this->successResponse(
            $this->reportService->getServicesStats(),
            __('report.services_stats_fetched')
        );
    }
}
