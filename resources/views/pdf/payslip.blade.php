@extends('pdf.layout')
@section('title', 'Payslip ' . $payroll->month . '-' . $payroll->year)
@section('institution_name', $payroll->employee->college->name ?? 'Uptoware Campus')
@section('institution_sub', 'Monthly Salary Slip')

@section('content')
<div class="doc-title">Salary Payslip &mdash; {{ $payroll->month }}/{{ $payroll->year }}</div>
<table class="meta-table">
    <tr>
        <td><strong>Employee:</strong> {{ $payroll->employee->full_name }} ({{ $payroll->employee->staff_id }})</td>
        <td class="text-right"><strong>Designation:</strong> {{ $payroll->employee->designation }}</td>
    </tr>
    <tr>
        <td><strong>Department:</strong> {{ $payroll->employee->department->name ?? 'Admin' }}</td>
        <td class="text-right"><strong>Bank Ref:</strong> {{ $payroll->bank_ref }}</td>
    </tr>
</table>

<table>
    <thead>
        <tr>
            <th>Component</th>
            <th class="text-right">Amount (INR)</th>
        </tr>
    </thead>
    <tbody>
        <tr><td>Gross Salary</td><td class="text-right">Rs. {{ number_format($payroll->gross_salary, 2) }}</td></tr>
        <tr><td>Provident Fund (PF)</td><td class="text-right">- Rs. {{ number_format($payroll->pf_amount, 2) }}</td></tr>
        <tr><td>ESI</td><td class="text-right">- Rs. {{ number_format($payroll->esi_amount, 2) }}</td></tr>
        <tr><td>Professional Tax (PT)</td><td class="text-right">- Rs. {{ number_format($payroll->professional_tax, 2) }}</td></tr>
        <tr><td>TDS</td><td class="text-right">- Rs. {{ number_format($payroll->tds_amount, 2) }}</td></tr>
        <tr><th>Net Pay</th><th class="text-right">Rs. {{ number_format($payroll->net_salary, 2) }}</th></tr>
    </tbody>
</table>
@endsection
