@extends('layouts.guest')
@section('title', 'Sign In')

@section('content')
<div class="max-w-md mx-auto mt-8 bg-white rounded-xl shadow-sm border border-slate-200 p-6 md:p-8">
    <div class="mb-6">
        <img src="{{ asset('images/uptoware-logo.png') }}" alt="Uptoware Technologies" class="h-10 w-auto mb-4">
        <h2 class="text-xl font-bold text-slate-900">
            Sign in to {{ $currentCollege?->name ?? 'Uptoware Campus' }}
        </h2>
        <p class="text-xs text-slate-500 mt-1">Uptoware Campus by Uptoware Technologies &mdash; Unified Institutional Workspace.</p>
    </div>

    <form method="POST" action="{{ route('login.post') }}" class="space-y-4">
        @csrf
        <div>
            <label for="email" class="block text-xs font-medium text-slate-700 mb-1">Email Address</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email" placeholder="you@institution.edu.in" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
        </div>
        <div>
            <label for="password" class="block text-xs font-medium text-slate-700 mb-1">Password</label>
            <input id="password" type="password" name="password" required autocomplete="current-password" placeholder="••••••••" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
        </div>
        <div class="flex items-center justify-between text-xs">
            <label class="flex items-center gap-2 text-slate-600">
                <input type="checkbox" name="remember" value="1" class="rounded border-slate-300">
                Keep me signed in
            </label>
            <a href="{{ route('password.request') }}" class="text-indigo-600 hover:underline font-medium">Forgot password?</a>
        </div>
        <button id="sign-in-btn" type="submit" class="w-full rounded-lg bg-indigo-600 text-white py-2.5 text-sm font-semibold hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transition">Sign In</button>
    </form>
</div>

@if(config('app.demo_mode'))
@php
    $demoGroups = [
        'platform' => [
            'label' => 'Platform Admin',
            'accounts' => [
                ['role' => 'Super Admin', 'badge' => 'bg-purple-100 text-purple-800', 'email' => 'superadmin@uptoware.com', 'password' => 'password'],
            ],
        ],
        'college' => [
            'label' => 'Demo College',
            'accounts' => [
                ['role' => 'College Admin', 'badge' => 'bg-indigo-100 text-indigo-800', 'email' => 'admin@campus.uptoware.com', 'password' => 'password'],
                ['role' => 'Faculty', 'badge' => 'bg-sky-100 text-sky-800', 'email' => 'faculty@campus.uptoware.com', 'password' => 'password'],
                ['role' => 'Student', 'badge' => 'bg-emerald-100 text-emerald-800', 'email' => 'student@campus.uptoware.com', 'password' => 'password'],
                ['role' => 'Parent', 'badge' => 'bg-amber-100 text-amber-800', 'email' => 'parent@campus.uptoware.com', 'password' => 'password'],
                ['role' => 'Accountant', 'badge' => 'bg-teal-100 text-teal-800', 'email' => 'accountant@campus.uptoware.com', 'password' => 'password'],
                ['role' => 'Librarian', 'badge' => 'bg-slate-200 text-slate-800', 'email' => 'librarian@campus.uptoware.com', 'password' => 'password'],
            ],
        ],
        'school' => [
            'label' => 'Demo School (K-12)',
            'accounts' => [
                ['role' => 'School Admin', 'badge' => 'bg-indigo-100 text-indigo-800', 'email' => 'school.admin@campus.uptoware.com', 'password' => 'password'],
                ['role' => 'Teacher', 'badge' => 'bg-sky-100 text-sky-800', 'email' => 'school.teacher@campus.uptoware.com', 'password' => 'password'],
                ['role' => 'Student', 'badge' => 'bg-emerald-100 text-emerald-800', 'email' => 'school.student@campus.uptoware.com', 'password' => 'password'],
                ['role' => 'Parent', 'badge' => 'bg-amber-100 text-amber-800', 'email' => 'school.parent@campus.uptoware.com', 'password' => 'password'],
            ],
        ],
    ];
@endphp
<div class="max-w-md mx-auto mt-4 bg-white rounded-xl shadow-sm border border-slate-200 p-4 md:p-5" id="demo-accounts-panel">
    <div class="flex items-center justify-between mb-3">
        <div>
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800">Demo Accounts</h3>
            <p class="text-[11px] text-slate-500">1-Click Fill or Copy credentials to test any role.</p>
        </div>
        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-100 text-amber-800">DEMO MODE</span>
    </div>

    <div class="flex gap-1.5 border-b border-slate-200 pb-2 mb-3 overflow-x-auto">
        @foreach($demoGroups as $key => $group)
            <button type="button"
                onclick="switchDemoTab('{{ $key }}')"
                id="demo-tab-{{ $key }}"
                class="demo-tab px-2.5 py-1 rounded-md text-[11px] font-semibold whitespace-nowrap {{ $key === 'college' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                {{ $group['label'] }}
            </button>
        @endforeach
    </div>

    @foreach($demoGroups as $key => $group)
        <div id="demo-pane-{{ $key }}" class="demo-pane space-y-2 {{ $key === 'college' ? '' : 'hidden' }}">
            @foreach($group['accounts'] as $acc)
                <div class="flex items-center justify-between gap-2 p-2 rounded-lg bg-slate-50 border border-slate-200">
                    <div class="min-w-0">
                        <span class="inline-block px-1.5 py-0.5 rounded text-[10px] font-semibold {{ $acc['badge'] }}">{{ $acc['role'] }}</span>
                        <div class="text-xs font-medium text-slate-700 truncate mt-0.5">{{ $acc['email'] }}</div>
                    </div>
                    <div class="flex items-center gap-1.5 flex-shrink-0">
                        <button type="button"
                            onclick="fillDemoAccount('{{ $acc['email'] }}', '{{ $acc['password'] }}')"
                            class="px-2.5 py-1 rounded bg-indigo-600 text-white text-[11px] font-semibold hover:bg-indigo-700">
                            Fill
                        </button>
                        <button type="button"
                            onclick="copyDemoAccount(this, '{{ $acc['email'] }}', '{{ $acc['password'] }}')"
                            class="px-2 py-1 rounded border border-slate-300 bg-white text-slate-700 text-[11px] font-medium hover:bg-slate-100">
                            Copy
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    @endforeach
</div>

<script>
    function switchDemoTab(key) {
        document.querySelectorAll('.demo-pane').forEach(el => el.classList.add('hidden'));
        document.querySelectorAll('.demo-tab').forEach(el => {
            el.classList.remove('bg-indigo-600', 'text-white');
            el.classList.add('bg-slate-100', 'text-slate-600');
        });
        document.getElementById('demo-pane-' + key).classList.remove('hidden');
        const activeBtn = document.getElementById('demo-tab-' + key);
        activeBtn.classList.remove('bg-slate-100', 'text-slate-600');
        activeBtn.classList.add('bg-indigo-600', 'text-white');
    }

    function fillDemoAccount(email, password) {
        const emailInput = document.getElementById('email');
        const passInput = document.getElementById('password');
        const signInBtn = document.getElementById('sign-in-btn');
        if (emailInput) emailInput.value = email;
        if (passInput) passInput.value = password;
        if (signInBtn) {
            signInBtn.focus();
            signInBtn.classList.add('ring-2', 'ring-offset-2', 'ring-amber-400');
            setTimeout(() => signInBtn.classList.remove('ring-2', 'ring-offset-2', 'ring-amber-400'), 1200);
        }
    }

    function copyDemoAccount(btn, email, password) {
        const text = email + ' / ' + password;
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(() => {
                const orig = btn.textContent;
                btn.textContent = 'Copied!';
                btn.classList.add('bg-emerald-50', 'text-emerald-700', 'border-emerald-300');
                setTimeout(() => {
                    btn.textContent = orig;
                    btn.classList.remove('bg-emerald-50', 'text-emerald-700', 'border-emerald-300');
                }, 1500);
            });
        }
    }
</script>
@endif
@endsection
