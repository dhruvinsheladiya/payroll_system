<?php

namespace App\Http\Controllers;

use App\Models\SalarySlip;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SalarySlipController extends Controller
{
    /** Employee: own salary-slip history (downloadable). */
    public function index(Request $request): View
    {
        $employee = $request->user()->employee;

        abort_if($employee === null, 403);

        $slips = $employee->salarySlips()
            ->with('payroll')
            ->where('is_current', true)
            ->orderByDesc('generated_at')
            ->paginate(10);

        return view('salary-slips.index', ['slips' => $slips]);
    }

    /** Stream a slip PDF from the private disk (never a public URL). */
    public function download(SalarySlip $slip): StreamedResponse
    {
        $this->authorize('download', $slip);

        abort_if(
            $slip->file_path === null || ! Storage::disk($slip->file_disk)->exists($slip->file_path),
            404,
            'Salary slip file is not available yet.',
        );

        return Storage::disk($slip->file_disk)->download($slip->file_path, $slip->slip_number.'.pdf');
    }
}
