@extends('pdf.layout')
@section('title', 'Certificate ' . $certificate->certificate_no)
@section('institution_name', $certificate->student->college->name ?? 'Uptoware Campus')
@section('institution_sub', $certificate->student->college->university_affiliation ?? 'Official Institutional Certificate')

@section('content')
<div class="doc-title">{{ strtoupper($certificate->certificate_type) }} CERTIFICATE</div>
<table class="meta-table">
    <tr>
        <td><strong>Certificate No:</strong> {{ $certificate->certificate_no }}</td>
        <td class="text-right"><strong>Issue Date:</strong> {{ $certificate->issue_date }}</td>
    </tr>
</table>

<div style="margin: 20px 0; line-height: 1.7; font-size: 12px;">
    This is to certify that <strong>{{ $certificate->student->full_name }}</strong>
    (Student ID: <strong>{{ $certificate->student->unique_student_id }}</strong>),
    enrolled in <strong>{{ $certificate->student->course->name ?? '-' }}</strong>
    (Department of {{ $certificate->student->department->name ?? '-' }}),
    is a bonafide student of <strong>{{ $certificate->student->college->name ?? 'this institution' }}</strong>.
    @if($certificate->remarks)
        <br><br><em>Remarks: {{ $certificate->remarks }}</em>
    @endif
</div>

<table class="meta-table" style="margin-top: 24px;">
    <tr>
        <td style="width: 140px;">
            <img src="{{ $qrDataUri }}" alt="Verification QR" style="width: 100px; height: 100px;">
            <div style="font-size: 8px; color: #64748b;">Scan to verify online</div>
        </td>
        <td class="text-right" style="vertical-align: bottom;">
            <div style="font-weight: bold;">Authorized Signatory / Registrar</div>
            <div style="font-size: 9px; color: #475569;">{{ $certificate->student->college->name ?? 'Uptoware Campus' }}</div>
        </td>
    </tr>
</table>
@endsection
