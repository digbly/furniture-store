<?php

namespace Modules\Ecommerce\Http\Controllers;

use Digbly\Core\Admin\Http\Controllers\Admin\Concerns\AuthorizesAdmin;
use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Modules\Ecommerce\Enums\Permission;
use Modules\Ecommerce\Services\DashboardReportService;
use Throwable;

class ReportController extends Controller
{
    use AuthorizesAdmin;

    public function index(Request $request, DashboardReportService $reports): View
    {
        abort_unless($this->allows($request, Permission::ReportsView->value), 403);

        $from = $this->parseDate($request->query('from'));
        $to = $this->parseDate($request->query('to'));

        $summary = $reports->summary($from?->copy()->startOfDay(), $to?->copy()->endOfDay());

        return view('ecommerce::reports.index', [
            'title' => __('ecommerce.reports.title'),
            'summary' => $summary,
            'from' => $from?->format('Y-m-d'),
            'to' => $to?->format('Y-m-d'),
        ]);
    }

    protected function parseDate(mixed $value): ?Carbon
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::parse(trim($value));
        } catch (Throwable) {
            return null;
        }
    }
}
