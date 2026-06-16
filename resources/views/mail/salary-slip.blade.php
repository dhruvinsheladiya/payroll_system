<p>Hello {{ $snapshot['employee']['name'] }},</p>

<p>Your salary slip for <strong>{{ $snapshot['period']['label'] }}</strong> has been generated.</p>

<ul>
    <li>Slip No: {{ $slipNumber }}</li>
    <li>Net Salary: {{ $snapshot['currency'] }}{{ $snapshot['net_salary'] }}</li>
</ul>

<p>The full salary slip is attached to this email as a PDF.</p>

<p>Regards,<br>Payroll Team</p>
