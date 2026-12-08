@extends('layouts.app')
@section('title', 'Daily Homework / Diary')
@section('header', 'School Diary & Daily Homework')

@section('content')
<div class="bg-white rounded-xl border border-slate-200 p-5 mb-6">
    <h3 class="text-sm font-semibold text-slate-900 mb-3">Post Daily Homework</h3>
    <form method="POST" action="{{ route('school.homework.store') }}" class="grid md:grid-cols-3 gap-3 text-xs">
        @csrf
        <select name="class_section_id" required class="rounded border border-slate-300 px-3 py-2">
            @foreach($sections as $s)<option value="{{ $s->id }}">{{ $s->course->name ?? '' }} - Sec {{ $s->section_name }}</option>@endforeach
        </select>
        <select name="subject_id" class="rounded border border-slate-300 px-3 py-2">
            <option value="">All / Homeroom</option>
            @foreach($subjects as $sub)<option value="{{ $sub->id }}">{{ $sub->name }}</option>@endforeach
        </select>
        <select name="faculty_id" class="rounded border border-slate-300 px-3 py-2">
            <option value="">{{ $terms['faculty'] }}</option>
            @foreach($faculty as $f)<option value="{{ $f->id }}">{{ $f->full_name }}</option>@endforeach
        </select>
        <input type="text" name="title" placeholder="Homework Title *" required class="rounded border border-slate-300 px-3 py-2 md:col-span-2">
        <input type="date" name="homework_date" value="{{ now()->toDateString() }}" required class="rounded border border-slate-300 px-3 py-2">
        <input type="text" name="description" placeholder="Instructions / Page numbers..." class="rounded border border-slate-300 px-3 py-2 md:col-span-2">
        <input type="date" name="due_date" value="{{ now()->addDay()->toDateString() }}" class="rounded border border-slate-300 px-3 py-2">
        <button class="rounded-lg bg-indigo-600 text-white font-semibold py-2 md:col-span-3">Post Homework</button>
    </form>
</div>

<div class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
    <table class="w-full text-left text-xs">
        <thead class="bg-slate-50 border-b text-slate-600">
            <tr><th class="p-3">Date</th><th class="p-3">Class / Section</th><th class="p-3">Subject</th><th class="p-3">Title &amp; Details</th><th class="p-3">Due Date</th></tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @foreach($homeworks as $hw)
                <tr>
                    <td class="p-3">{{ $hw->homework_date }}</td>
                    <td class="p-3 font-medium">{{ $hw->classSection->course->name ?? '' }} - {{ $hw->classSection->section_name ?? '' }}</td>
                    <td class="p-3">{{ $hw->subject->name ?? 'General' }}</td>
                    <td class="p-3"><div class="font-semibold">{{ $hw->title }}</div><div class="text-slate-500">{{ $hw->description }}</div></td>
                    <td class="p-3">{{ $hw->due_date }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <div class="p-3 border-t">{{ $homeworks->links() }}</div>
</div>
@endsection
