<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ReadingReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request, ReadingReportService $reportService): View
    {
        /** @var User $user */
        $user = $request->user();

        $stats = $reportService->getUserStats($user);

        return view('reports.index', compact('stats'));
    }
}
