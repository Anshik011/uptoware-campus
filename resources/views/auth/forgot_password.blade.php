@extends('layouts.guest')
@section('title', 'Forgot Password')

@section('content')
<div class="max-w-md mx-auto mt-8 bg-white rounded-xl shadow-sm border border-slate-200 p-6 md:p-8">
    <div class="mb-6">
        <h2 class="text-xl font-bold text-slate-900">Reset Your Password</h2>
        <p class="text-xs text-slate-500 mt-1">Enter your institutional email address to receive a password reset link.</p>
    </div>

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf
        <div>
            <label for="email" class="block text-xs font-medium text-slate-700 mb-1">Email Address</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <button type="submit" class="w-full rounded-lg bg-indigo-600 text-white py-2.5 text-sm font-semibold hover:bg-indigo-700">Send Reset Link</button>
    </form>
    <div class="mt-4 text-center text-xs">
        <a href="{{ route('login') }}" class="text-indigo-600 hover:underline">Back to Sign In</a>
    </div>
</div>
@endsection
