@extends('layouts.app')
@section('title', 'PTM Scheduler')
@section('header', 'Parent-Teacher Meeting (PTM) Scheduler')

@section('content')
<div class="bg-white rounded-xl border border-slate-200 p-5 mb-6">
    <h3 class="text-sm font-semibold text-slate-900 mb-3">Schedule New PTM</h3>
    <form method="POST" action="{{ route('school.ptm.store') }}" class="grid md:grid-cols-3 gap-3 text-xs">
        @csrf
        <select name="class_section_id" class="rounded border border-slate-300 px-3 py-2">
            <option value="">All Classes / Whole School</option>
            @foreach($sections as $s)<option value="{{ $s->id }}">{{ $s->course->name ?? '' }} - Sec {{ $s->section_name }}</option>@endforeach
        </select>
        <input type="text" name="title" placeholder="PTM Title (e.g. Term 1 PTM) *" required class="rounded border border-slate-300 px-3 py-2">
        <input type="date" name="meeting_date" value="{{ now()->addDays(5)->toDateString() }}" required class="rounded border border-slate-300 px-3 py-2">
        <input type="text" name="start_time" value="09:30" required class="rounded border border-slate-300 px-3 py-2">
        <input type="text" name="end_time" value="12:30" required class="rounded border border-slate-300 px-3 py-2">
        <input type="text" name="venue" value="Respective Classrooms" required class="rounded border border-slate-300 px-3 py-2">
        <button class="rounded-lg bg-indigo-600 text-white font-semibold py-2 md:col-span-3">Schedule PTM &amp; Notify Parents</button>
    </form>
</div>

<div class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
    <table class="w-full text-left text-xs">
        <thead class="bg-slate-50 border-b text-slate-600">
            <tr><th class="p-3">Date</th><th class="p-3">Title</th><th class="p-3">Class / Section</th><th class="p-3">Time</th><th class="p-3">Venue</th></tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @foreach($ptms as $p)
                <tr>
                    <td class="p-3">{{ $p->meeting_date }}</td>
                    <td class="p-3 font-semibold">{{ $p->title }}</td>
                    <td class="p-3">{{ $p->classSection ? ($p->classSection->course->name . ' - ' . $p->classSection->section_name) : 'All Classes' }}</td>
                    <td class="p-3">{{ $p->start_time }} - {{ $p->end_time }}</td>
                    <td class="p-3">{{ $p->venue }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <div class="p-3 border-t">{{ $ptms->links() }}</div>
</div>
@endsection
