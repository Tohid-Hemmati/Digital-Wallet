<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\BaseApiController;
use App\Services\Statistics\StatisticsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StatisticsController extends BaseApiController
{
    public function __construct(
        private StatisticsService $statisticsService
    ) {
        $this->middleware(function ($request, $next) {
            if (!$request->user()->isAdmin()) {
                abort(403, 'Unauthorized');
            }
            return $next($request);
        });
    }

    public function index(Request $request): JsonResponse
    {
        $period = $request->input('period', 'daily');

        $statistics = $this->statisticsService->getStatistics($period);

        return $this->successResponse($statistics, 'Statistics retrieved successfully');
    }
}
