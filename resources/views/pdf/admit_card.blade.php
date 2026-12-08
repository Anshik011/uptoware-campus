@extends('pdf.layout')
@section('title', 'Admit Card ' . $registration->admit_card_number)
@section('institution_name', $student->college->name ?? 'Uptoware Campus')
@section('institution_sub', 'Examination Hall Ticket / Admit Card')

@section('content')
<div class="doc-title">Examination Admit Card &mdash; {{ $exam->name }}</div>
<table class="meta-table">
    <tr>
        <td><strong>Student Name:</strong> {{ $student->full_name }}</td>
        <td class="text-right"><strong>Admit Card No:</strong> {{ $registration->admit_card_number }}</td>
    </tr>
    <tr>
        <td><strong>Student ID:</strong> {{ $student->unique_student_id }}</td>
        <td class="text-right"><strong>Seat No:</strong> {{ $registration->seat_no }}</td>
    </tr>
    <tr>
        <td><strong>Course:</strong> {{ $exam->course->name ?? '-' }}</td>
        <td class="text-right"><strong>Semester:</strong> {{ $exam->semester }}</td>
    </tr>
</table>

<table>
    <thead>
        <tr>
            <th>Date</th>
            <th>Time</th>
            <th>Subject</th>
            <th>Room</th>
        </tr>
    </thead>
    <tbody>
        @foreach($exam->schedules as $sch)
        <tr>
            <td>{{ $sch->exam_date }}</td>
            <td>{{ substr($sch->start_time, 0, 5) }} - {{ substr($sch->end_time, 0, 5) }}</td>
            <td>{{ $sch->subject->code ?? '' }} {{ $sch->subject->name ?? '' }}</td>
            <td>{{ $sch->room_no }}</td>
        </tr>
        @endforeach
    </tbody>
</table>
@endsection
