<?php

namespace App\Http\Controllers;

use App\Services\NetworkAnalysisService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NetworkController extends Controller
{
    public function index(Request $request, NetworkAnalysisService $networkService): View
    {
        $statusFilter = $request->get('status', 'active');
        $analysis = $networkService->analyze($statusFilter);

        return view('network.index', compact('analysis', 'statusFilter'));
    }

    public function data(Request $request, NetworkAnalysisService $networkService): JsonResponse
    {
        $statusFilter = $request->get('status', 'active');
        $analysis = $networkService->analyze($statusFilter);

        return response()->json($analysis);
    }
}
