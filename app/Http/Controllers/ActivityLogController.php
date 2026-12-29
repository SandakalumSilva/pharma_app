<?php

namespace App\Http\Controllers;

use App\Interfaces\ActivityLogInterface;
use App\Interfaces\ActivityLogServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function __construct(
        protected ActivityLogServiceInterface $activityLogService,
        protected ActivityLogInterface $activityLogRepository,
    ) {}

    public function index(): View
    {
        $canFilterByBranch = Auth::user()?->hasGlobalBranchAccess() ?? false;

        return view('webapps.activitylog.app', [
            'canFilterByBranch' => $canFilterByBranch,
            'branches' => $canFilterByBranch ? $this->activityLogRepository->getAllBranches() : collect(),
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        return $this->activityLogService->getDataTable($request);
    }
}
