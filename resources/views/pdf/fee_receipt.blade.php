@extends('pdf.layout')
@section('title', 'Fee Receipt ' . $payment->receipt_no)
@section('institution_name', $payment->student->college->name ?? 'Uptoware Campus')
@section('institution_sub', $payment->student->college->university_affiliation ?? 'Official Fee Payment Receipt')

@section('content')
<div class="doc-title">Official Fee Payment Receipt</div>
<table class="meta-table">
    <tr>
        <td><strong>Receipt No:</strong> {{ $payment->receipt_no }}</td>
        <td class="text-right"><strong>Date:</strong> {{ $payment->payment_date }}</td>
    </tr>
    <tr>
        <td><strong>Student Name:</strong> {{ $payment->student->full_name }}</td>
        <td class="text-right"><strong>Student ID:</strong> {{ $payment->student->unique_student_id }}</td>
    </tr>
    <tr>
        <td><strong>Course:</strong> {{ $payment->student->course->name ?? '-' }}</td>
        <td class="text-right"><strong>Payment Mode:</strong> {{ $payment->payment_mode }}</td>
    </tr>
    <tr>
        <td><strong>Transaction Ref:</strong> {{ $payment->transaction_ref }}</td>
        <td class="text-right"><strong>Status:</strong> {{ $payment->status }}</td>
    </tr>
</table>

<table>
    <thead>
        <tr>
            <th>Description</th>
            <th class="text-right">Amount (INR)</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td>Academic / Tuition Fee Payment ({{ $payment->remarks ?? 'Regular Installment' }})</td>
            <td class="text-right">Rs. {{ number_format($payment->amount, 2) }}</td>
        </tr>
        <tr>
            <th>Remaining Account Balance</th>
            <th class="text-right">Rs. {{ number_format($payment->feeAccount->balance_amount ?? 0, 2) }}</th>
        </tr>
    </tbody>
</table>
@endsection
