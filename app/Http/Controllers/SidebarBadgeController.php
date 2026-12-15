<?php

namespace App\Http\Controllers;

use App\Services\SidebarBadgeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SidebarBadgeController extends Controller
{
    public function __invoke(Request $request, SidebarBadgeService $badges): JsonResponse
    {
        return response()->json($badges->forUser($request->user()));
    }
}
