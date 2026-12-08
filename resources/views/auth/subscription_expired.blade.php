@extends('layouts.guest')
@section('title', 'Subscription Suspended')

@section('content')
<div class="max-w-lg mx-auto mt-10 bg-white rounded-xl shadow-sm border border-rose-200 p-8 text-center">
    <div class="inline-flex items-center justify-center w-12 h-12 rounded-full bg-rose-100 text-rose-700 font-bold text-lg mb-4">!</div>
    <h2 class="text-xl font-bold text-slate-900">Institution Subscription Expired or Suspended</h2>
    <p class="text-sm text-slate-600 mt-2">
        Access to <strong>{{ $currentCollege?->name ?? 'your institution workspace' }}</strong> is temporarily paused because the subscription status is
        <strong>{{ $currentCollege?->subscription_status ?? 'Suspended' }}</strong>.
    </p>
    <p class="text-xs text-slate-500 mt-3">Please contact your Institution Administrator or Uptoware Technologies support to renew your subscription.</p>
    <form method="POST" action="{{ route('logout') }}" class="mt-6">
        @csrf
        <button type="submit" class="px-4 py-2 rounded-lg bg-slate-800 text-white text-xs font-semibold hover:bg-slate-700">Sign Out</button>
    </form>
</div>
@endsection
