@extends('layouts.guest')
@section('title', 'Two-Factor Verification')

@section('content')
<div class="max-w-md mx-auto mt-8 bg-white rounded-xl shadow-sm border border-slate-200 p-6 md:p-8">
    <div class="mb-6">
        <h2 class="text-xl font-bold text-slate-900">Email Verification Code</h2>
        <p class="text-xs text-slate-500 mt-1">Enter the 6-digit OTP sent to your registered email address.</p>
    </div>

    <form method="POST" action="{{ route('2fa.verify') }}" class="space-y-4">
        @csrf
        <div>
            <label for="code" class="block text-xs font-medium text-slate-700 mb-1">6-Digit OTP Code</label>
            <input id="code" type="text" name="code" maxlength="6" required autofocus placeholder="123456" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm tracking-widest focus:outline-none focus:ring-2 focus:ring-indigo-500">
        </div>
        <button type="submit" class="w-full rounded-lg bg-indigo-600 text-white py-2.5 text-sm font-semibold hover:bg-indigo-700">Verify &amp; Sign In</button>
    </form>
</div>
@endsection
