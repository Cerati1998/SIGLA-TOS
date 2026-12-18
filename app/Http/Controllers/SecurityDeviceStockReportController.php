<?php

namespace App\Http\Controllers;

use App\Exports\SecurityDeviceStockExport;
use App\Models\Branch;
use App\Models\User;
use App\Services\Reports\SecurityDeviceStockReport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SecurityDeviceStockReportController extends Controller
{
    /**
     * Download the stock of the branch of the session as a PDF: the count by shipping line and type, with the signature
     * of who is responsible (T143).
     */
    public function pdf(Request $request, SecurityDeviceStockReport $report): Response
    {
        /** @var User $user */
        $user = $request->user();
        $branchId = Branch::currentId();
        $header = $report->header($branchId);
        $rows = $report->summary($branchId);

        return Pdf::loadView('pdf.security-devices.stock', [
            'header' => $header,
            'rows' => $rows,
            'totals' => $report->totals($rows),
            'generatedBy' => $user->name,
        ])
            ->setPaper('a4')
            ->download($report->fileName('existencias', $header, 'pdf'));
    }

    /**
     * Download the stock of the branch of the session as an Excel file: the summary and each device (T143).
     */
    public function excel(SecurityDeviceStockReport $report): BinaryFileResponse
    {
        $branchId = Branch::currentId();
        $header = $report->header($branchId);

        return Excel::download(new SecurityDeviceStockExport($branchId, $header), $report->fileName('stock', $header, 'xlsx'));
    }
}
