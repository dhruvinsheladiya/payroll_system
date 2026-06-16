<?php

namespace App\Jobs;

use App\Enums\PayrollStatus;
use App\Mail\SalarySlipMail;
use App\Models\AuditLog;
use App\Models\Payroll;
use App\Models\SalarySlip;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Throwable;

class GenerateSalarySlip implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 60];

    public function __construct(
        public Payroll $payroll,
        public ?int $actorId = null,
    ) {
    }

    public function handle(): void
    {
        $payroll = $this->payroll->fresh(['employee.user', 'employee.department', 'employee.designation']);

        // Idempotent: if a current slip already has a stored file, do nothing.
        $current = $payroll->currentSlip;
        if ($current && $current->file_path && Storage::disk($current->file_disk)->exists($current->file_path)) {
            return;
        }

        $disk = config('payroll.slip.disk');
        $directory = config('payroll.slip.directory');
        $slipNumber = $this->slipNumber($payroll);
        $path = $directory.'/'.$slipNumber.'.pdf';

        $pdf = Pdf::loadView('pdf.salary-slip', [
            'snapshot' => $payroll->snapshot,
            'slipNumber' => $slipNumber,
        ]);

        Storage::disk($disk)->put($path, $pdf->output());

        // Supersede any prior current slip, then record the new one.
        $payroll->salarySlips()->where('is_current', true)->update(['is_current' => false]);

        $slip = $payroll->salarySlips()->create([
            'employee_id' => $payroll->employee_id,
            'slip_number' => $slipNumber,
            'file_disk' => $disk,
            'file_path' => $path,
            'is_current' => true,
            'generated_at' => now(),
        ]);

        $payroll->update(['status' => PayrollStatus::Completed]);

        Mail::to($payroll->employee->user->email)->send(new SalarySlipMail($payroll, $slip));

        // Activity log entry (audit trail).
        AuditLog::create([
            'auditable_type' => $payroll->getMorphClass(),
            'auditable_id' => $payroll->id,
            'event' => 'payroll_generated',
            'new_values' => [
                'slip_number' => $slipNumber,
                'net_salary' => $payroll->net_salary,
                'status' => PayrollStatus::Completed->value,
            ],
            'user_id' => $this->actorId,
            'description' => "Salary slip {$slipNumber} generated for {$payroll->snapshot['period']['label']}",
        ]);
    }

    public function failed(Throwable $exception): void
    {
        $this->payroll->update(['status' => PayrollStatus::Failed]);
    }

    /** Unique slip number; a regenerated period gets a new sequenced number. */
    private function slipNumber(Payroll $payroll): string
    {
        $base = sprintf(
            'SLIP-%04d-%02d-%s',
            $payroll->year,
            $payroll->month,
            $payroll->employee->employee_code,
        );

        $sequence = $payroll->salarySlips()->count() + 1;

        return $sequence > 1 ? "{$base}-{$sequence}" : $base;
    }
}
