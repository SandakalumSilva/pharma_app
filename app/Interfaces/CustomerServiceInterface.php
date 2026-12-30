<?php

namespace App\Interfaces;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

interface CustomerServiceInterface
{
    public function getDataTable(Request $request): JsonResponse;
}
