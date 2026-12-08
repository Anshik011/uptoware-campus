@extends('layouts.guest')
@section('title', 'Reset Password')

@section('content')
<div class="max-w-md mx-auto mt-8 bg-white rounded-xl shadow-sm border border-slate-200 p-6 md:p-8">
    <div class="mb-6">
        <h2 class="text-xl font-bold text-slate-900">Set New Password</h2>
        <p class="text-xs text-slate-500 mt-1">Choose a strong new password for your Uptoware Campus account.</p>
    </div>

    <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Email Address</label>
            <input type="email" name="email" value="{{ old('email', $email) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">New Password</label>
            <input type="password" name="password" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Confirm Password</label>
            <input type="password" name="password_confirmation" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <button type="submit" class="w-full rounded-lg bg-indigo-600 text-white py-2.5 text-sm font-semibold hover:bg-indigo-700">Reset Password</button>
    </form>
</div>
@endsection
