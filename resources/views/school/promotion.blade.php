@extends('layouts.app')
@section('title', 'Bulk Class Promotion')
@section('header', 'Bulk Annual Class Promotion & Graduation')

@section('content')
<div class="bg-white rounded-xl border border-slate-200 p-5 mb-6">
    <form method="GET" class="flex flex-wrap items-end gap-3 text-xs">
        <div>
            <label class="block text-slate-600 mb-1 font-medium">Source {{ $terms['course'] }}</label>
            <select name="source_course_id" class="rounded border border-slate-300 px-3 py-2">
                @foreach($courses as $c)
                    <option value="{{ $c->id }}" @selected($sourceCourseId == $c->id)>{{ $c->name }}</option>
                @endforeach
            </select>
        </div>
        <button class="px-4 py-2 rounded bg-slate-800 text-white font-semibold">Load Students</button>
    </form>
</div>

<form method="POST" action="{{ route('school.promotion.store') }}" class="bg-white rounded-xl border border-slate-200 p-5 space-y-4">
    @csrf
    <div class="grid md:grid-cols-3 gap-3 text-xs bg-slate-50 p-4 rounded-lg border border-slate-200">
        <div>
            <label class="block text-slate-600 mb-1 font-medium">Action</label>
            <select name="action_type" class="w-full rounded border border-slate-300 px-3 py-2">
                <option value="promote">Promote to Next {{ $terms['course'] }}</option>
                <option value="graduate">Mark Graduated / Passed Out (Alumni)</option>
            </select>
        </div>
        <div>
            <label class="block text-slate-600 mb-1 font-medium">Target {{ $terms['course'] }}</label>
            <select name="target_course_id" class="w-full rounded border border-slate-300 px-3 py-2">
                @foreach($courses as $c)
                    <option value="{{ $c->id }}">{{ $c->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-slate-600 mb-1 font-medium">Target Section (Optional)</label>
            <select name="target_section_id" class="w-full rounded border border-slate-300 px-3 py-2">
                <option value="">Keep / Unassigned</option>
                @foreach($sections as $s)
                    <option value="{{ $s->id }}">{{ $s->course->code ?? '' }} - {{ $s->section_name }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <table class="w-full text-left text-xs">
        <thead class="bg-slate-50 border-b text-slate-600">
            <tr>
                <th class="p-3">Select</th>
                <th class="p-3">Student ID</th>
                <th class="p-3">Name</th>
                <th class="p-3">Current {{ $terms['course'] }}</th>
                <th class="p-3">Status</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @foreach($students as $stu)
                <tr>
                    <td class="p-3"><input type="checkbox" name="student_ids[]" value="{{ $stu->id }}" checked></td>
                    <td class="p-3 font-semibold text-indigo-700">{{ $stu->unique_student_id }}</td>
                    <td class="p-3">{{ $stu->full_name }}</td>
                    <td class="p-3">{{ $stu->course->name ?? '-' }}</td>
                    <td class="p-3">{{ $stu->status }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <button type="submit" class="px-5 py-2 rounded-lg bg-indigo-600 text-white text-xs font-semibold hover:bg-indigo-700">Execute Promotion / Graduation</button>
</form>
@endsection
