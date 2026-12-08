@extends('pdf.layout')
@section('title', 'ID Card ' . $student->unique_student_id)
@section('institution_name', $student->college->name ?? 'Uptoware Campus')
@section('institution_sub', 'Official Student Identity Card')

@section('content')
<div class="doc-title">Student Identity Card</div>
<table>
    <tr>
        <th style="width: 35%;">Student ID</th>
        <td><strong>{{ $student->unique_student_id }}</strong></td>
    </tr>
    <tr>
        <th>Full Name</th>
        <td>{{ $student->full_name }}</td>
    </tr>
    <tr>
        <th>Programme / Course</th>
        <td>{{ $student->course->name ?? '-' }}</td>
    </tr>
    <tr>
        <th>Department</th>
        <td>{{ $student->department->name ?? '-' }}</td>
    </tr>
    <tr>
        <th>Current Semester</th>
        <td>Semester {{ $student->current_semester }}</td>
    </tr>
    <tr>
        <th>Blood Group</th>
        <td>{{ $student->blood_group ?? 'N/A' }}</td>
    </tr>
    <tr>
        <th>Status</th>
        <td>{{ $student->status }}</td>
    </tr>
</table>
@endsection
