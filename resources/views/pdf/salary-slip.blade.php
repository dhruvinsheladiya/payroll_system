<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        * { font-family: DejaVu Sans, sans-serif; }
        body { font-size: 12px; color: #222; }
        h1 { font-size: 18px; margin: 0; }
        .muted { color: #777; }
        table { width: 100%; border-collapse: collapse; }
        .meta td { padding: 2px 0; vertical-align: top; }
        .section-title { background: #f0f0f0; padding: 6px 8px; font-weight: bold; margin-top: 14px; }
        .lines td { padding: 4px 8px; border-bottom: 1px solid #eee; }
        .amount { text-align: right; }
        .net { font-size: 14px; font-weight: bold; background: #eef7ee; }
        .header { border-bottom: 2px solid #333; padding-bottom: 8px; margin-bottom: 10px; }
    </style>
</head>
<body>
    @php($c = ($snapshot['currency'] ?? '₹').' ')
    <div class="header">
        <table>
            <tr>
                <td><h1>Salary Slip</h1><div class="muted">{{ $snapshot['period']['label'] }}</div></td>
                <td class="amount muted">Slip No: {{ $slipNumber }}</td>
            </tr>
        </table>
    </div>

    <div class="section-title">Employee Information</div>
    <table class="meta">
        <tr>
            <td><strong>Code:</strong> {{ $snapshot['employee']['code'] }}</td>
            <td><strong>Name:</strong> {{ $snapshot['employee']['name'] }}</td>
        </tr>
        <tr>
            <td><strong>Department:</strong> {{ $snapshot['employee']['department'] }}</td>
            <td><strong>Designation:</strong> {{ $snapshot['employee']['designation'] }}</td>
        </tr>
        <tr>
            <td><strong>Email:</strong> {{ $snapshot['employee']['email'] }}</td>
            <td><strong>Joined:</strong> {{ $snapshot['employee']['date_of_joining'] }}</td>
        </tr>
    </table>

    <div class="section-title">Attendance Summary</div>
    <table class="meta">
        <tr>
            <td>Payable Days: {{ $snapshot['attendance']['payable_days'] }}</td>
            <td>Present: {{ $snapshot['attendance']['present_days'] }}</td>
            <td>Half Days: {{ $snapshot['attendance']['half_days'] }}</td>
        </tr>
        <tr>
            <td>Absent: {{ $snapshot['attendance']['absent_days'] }}</td>
            <td>Leave: {{ $snapshot['attendance']['leave_days'] }} (Unpaid: {{ $snapshot['attendance']['unpaid_leave_days'] }})</td>
            <td>Overtime Hrs: {{ $snapshot['attendance']['overtime_hours'] }}</td>
        </tr>
    </table>

    <div class="section-title">Salary Breakdown</div>
    <table class="lines">
        <tr><td>Basic Salary</td><td class="amount">{{ $c }}{{ $snapshot['earnings']['basic'] }}</td></tr>
        <tr><td>House Allowance</td><td class="amount">{{ $c }}{{ $snapshot['earnings']['house_allowance'] }}</td></tr>
        <tr><td>Travel Allowance</td><td class="amount">{{ $c }}{{ $snapshot['earnings']['travel_allowance'] }}</td></tr>
        <tr><td>Overtime Amount</td><td class="amount">{{ $c }}{{ $snapshot['earnings']['overtime_amount'] }}</td></tr>
        <tr><td>Leave Deduction</td><td class="amount">- {{ $c }}{{ $snapshot['deductions']['leave_deduction'] }}</td></tr>
        <tr><td>Tax</td><td class="amount">- {{ $c }}{{ $snapshot['deductions']['tax_amount'] }}</td></tr>
        <tr><td>Other Deductions</td><td class="amount">- {{ $c }}{{ $snapshot['deductions']['other_deductions'] }}</td></tr>
        <tr class="net"><td>Net Salary</td><td class="amount">{{ $c }}{{ $snapshot['net_salary'] }}</td></tr>
    </table>

    <p class="muted" style="margin-top: 20px;">This is a system-generated salary slip and does not require a signature.</p>
</body>
</html>
