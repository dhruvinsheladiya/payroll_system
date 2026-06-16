@extends('layouts.app')

@section('content')
<div class="container">
    <h1 class="h3 mb-3">My Salary Slips</h1>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Period</th>
                        <th>Slip No</th>
                        <th class="text-end">Net Salary</th>
                        <th>Generated</th>
                        <th class="text-end">Download</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($slips as $slip)
                        <tr>
                            <td>{{ \Carbon\Carbon::create($slip->payroll->year, $slip->payroll->month, 1)->format('M Y') }}</td>
                            <td><code>{{ $slip->slip_number }}</code></td>
                            <td class="text-end">₹{{ number_format((float) $slip->payroll->net_salary, 2) }}</td>
                            <td class="text-muted small">{{ $slip->generated_at?->format('d M Y H:i') ?? '—' }}</td>
                            <td class="text-end">
                                <a href="{{ route('salary-slips.download', $slip) }}" class="btn btn-sm btn-outline-secondary">Download PDF</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">No salary slips yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $slips->links() }}</div>
</div>
@endsection
