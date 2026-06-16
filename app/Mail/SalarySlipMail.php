<?php

namespace App\Mail;

use App\Models\Payroll;
use App\Models\SalarySlip;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SalarySlipMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Payroll $payroll,
        public SalarySlip $slip,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your Salary Slip — '.$this->payroll->snapshot['period']['label'],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.salary-slip',
            with: ['snapshot' => $this->payroll->snapshot, 'slipNumber' => $this->slip->slip_number],
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [
            Attachment::fromStorageDisk($this->slip->file_disk, $this->slip->file_path)
                ->as($this->slip->slip_number.'.pdf')
                ->withMime('application/pdf'),
        ];
    }
}
