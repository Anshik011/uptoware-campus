@extends('pdf.layout')
@section('title', ($terms['marksheet'] ?? 'Marksheet') . ' ' . $student->unique_student_id)
@section('institution_name', $student->college->name ?? 'Uptoware Campus')
@section('institution_sub', ($student->college->board_or_affiliation ?? $student->college->university_affiliation) ?? 'Official Academic Record')

@section('content')
@if($terms['is_school'] ?? false)
    <div class="doc-title">K-12 Student Report Card</div>
    <table class="meta-table">
        <tr>
            <td><strong>Student Name:</strong> {{ $student->full_name }}</td>
            <td class="text-right"><strong>Admission No:</strong> {{ $student->admission_number }}</td>
        </tr>
        <tr>
            <td><strong>Class:</strong> {{ $student->course->name ?? '-' }}</td>
            <td class="text-right"><strong>Attendance:</strong> {{ $attendancePct }}%</td>
        </tr>
    </table>

    <table>
        <thead>
            <tr>
                <th>Subject Code</th>
                <th>Subject</th>
                <th class="text-right">Internal / Periodic</th>
                <th class="text-right">Term / Annual</th>
                <th class="text-right">Total</th>
                <th class="text-center">Grade</th>
                <th class="text-center">Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach($marks as $m)
            <tr>
                <td>{{ $m->subject->code ?? '-' }}</td>
                <td>{{ $m->subject->name ?? '-' }}</td>
                <td class="text-right">{{ $m->internal_marks }}</td>
                <td class="text-right">{{ $m->external_marks }}</td>
                <td class="text-right">{{ $m->total_marks }}</td>
                <td class="text-center">{{ $m->grade }}</td>
                <td class="text-center">{{ $m->result_status }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <p style="margin-top: 10px; font-weight: bold;">
        Overall Percentage: {{ number_format($overallPct, 2) }}% &nbsp;|&nbsp; Division: {{ $division }}
    </p>

    @if($coScholastic)
    <table style="margin-top: 10px;">
        <thead>
            <tr>
                <th colspan="4">Co-Scholastic Areas &amp; Remarks</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><strong>Discipline:</strong> {{ $coScholastic->discipline_grade ?? 'A' }}</td>
                <td><strong>Sports:</strong> {{ $coScholastic->sports_grade ?? 'A' }}</td>
                <td><strong>Art / Activities:</strong> {{ $coScholastic->art_grade ?? 'A' }}</td>
                <td><strong>Remarks:</strong> {{ $coScholastic->teacher_remarks ?? 'Good progress' }}</td>
            </tr>
        </tbody>
    </table>
    @endif

    <table class="meta-table" style="margin-top: 32px;">
        <tr>
            <td>_________________________<br><strong>Class Teacher</strong></td>
            <td class="text-right">_________________________<br><strong>Principal</strong></td>
        </tr>
    </table>
@else
    <div class="doc-title">Official Statement of Marks (Semester Transcript)</div>
    <table class="meta-table">
        <tr>
            <td><strong>Student Name:</strong> {{ $student->full_name }}</td>
            <td class="text-right"><strong>Registration No:</strong> {{ $student->registration_number ?? $student->unique_student_id }}</td>
        </tr>
        <tr>
            <td><strong>Course:</strong> {{ $student->course->name ?? '-' }}</td>
            <td class="text-right"><strong>Semester:</strong> {{ $student->current_semester }}</td>
        </tr>
    </table>

    <table>
        <thead>
            <tr>
                <th>Subject Code</th>
                <th>Subject Name</th>
                <th class="text-right">Credits</th>
                <th class="text-right">Internal</th>
                <th class="text-right">External</th>
                <th class="text-right">Total</th>
                <th class="text-center">Grade</th>
                <th class="text-center">Result</th>
            </tr>
        </thead>
        <tbody>
            @foreach($marks as $m)
            <tr>
                <td>{{ $m->subject->code ?? '-' }}</td>
                <td>{{ $m->subject->name ?? '-' }}</td>
                <td class="text-right">{{ $m->credits }}</td>
                <td class="text-right">{{ $m->internal_marks }}</td>
                <td class="text-right">{{ $m->external_marks }}</td>
                <td class="text-right">{{ $m->total_marks }}</td>
                <td class="text-center">{{ $m->grade }}</td>
                <td class="text-center">{{ $m->result_status }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <p style="margin-top: 12px; font-weight: bold; text-align: right;">
        Total Credits: {{ $totalCredits }} &nbsp;|&nbsp; SGPA: {{ number_format($sgpa, 2) }}
    </p>
@endif
@endsection
