<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Uptoware Campus') — Uptoware Campus by Uptoware Technologies</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    @vite(['resources/css/app.css'])
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; }
            .print-full { width: 100% !important; margin: 0 !important; padding: 0 !important; box-shadow: none !important; }
        }

        /* ===== Sidebar & Layout Fixes (guaranteed, no Tailwind dependency) ===== */

        /* Desktop: sidebar fixed, main content offset */
        @media (min-width: 1024px) {
            #app-sidebar {
                position: fixed !important;
                top: 0 !important;
                left: 0 !important;
                width: 260px !important;
                height: 100vh !important;
                max-height: 100vh !important;
                transform: translateX(0) !important;
                z-index: 100 !important;
                display: flex !important;
                flex-direction: column !important;
            }
            #main-content-wrapper {
                margin-left: 260px !important;
                width: calc(100% - 260px) !important;
            }
            #sidebar-open-btn,
            #sidebar-close-btn {
                display: none !important;
            }
            #sidebar-backdrop {
                display: none !important;
            }
        }

        /* Mobile: sidebar off-canvas, main content full width */
        @media (max-width: 1023px) {
            #app-sidebar {
                position: fixed !important;
                top: 0 !important;
                left: 0 !important;
                width: 260px !important;
                height: 100vh !important;
                max-height: 100vh !important;
                z-index: 1000 !important;
                transform: translateX(-100%) !important;
                transition: transform 0.2s ease !important;
                display: flex !important;
                flex-direction: column !important;
            }
            #app-sidebar.sidebar-open {
                transform: translateX(0) !important;
            }
            #main-content-wrapper {
                margin-left: 0 !important;
                width: 100% !important;
            }
            #sidebar-backdrop {
                display: none !important;
                position: fixed !important;
                inset: 0 !important;
                background: rgba(0,0,0,0.5) !important;
                z-index: 999 !important;
            }
            #sidebar-backdrop.active {
                display: block !important;
            }
        }

        /* Sidebar internal scrolling - works both desktop & mobile */
        #app-sidebar {
            overflow: hidden !important;
        }
        #sidebar-nav {
            flex: 1 !important;
            overflow-y: auto !important;
            min-height: 0 !important;
            overscroll-behavior: contain !important;
        }
        #sidebar-header {
            flex-shrink: 0 !important;
        }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 antialiased overflow-x-hidden">
<div class="min-h-screen flex relative">
    <!-- Backdrop for mobile drawer -->
    <div id="sidebar-backdrop" class="lg:hidden"></div>

    <!-- Sidebar -->
    <aside id="app-sidebar" class="no-print bg-slate-900 text-slate-200 flex-shrink-0">
        <div id="sidebar-header" class="px-5 py-4 border-b border-slate-800 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <img src="{{ asset('images/uptoware-icon.png') }}" alt="Uptoware" class="h-8 w-8 rounded-lg flex-shrink-0">
                <div>
                    <div class="text-lg font-bold tracking-tight text-white leading-tight">Uptoware <span class="text-amber-400">Campus</span></div>
                    <div class="text-[11px] text-slate-400">{{ $currentCollege?->name ?? 'by Uptoware Technologies' }}</div>
                </div>
            </div>
            <button id="sidebar-close-btn" onclick="closeSidebar()" class="lg:hidden text-slate-400 hover:text-white p-1 rounded-md hover:bg-slate-800" aria-label="Close navigation">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>

        @php($roleSlug = auth()->user()->role?->slug)
        @php($isAdmin = in_array($roleSlug, ['super_admin', 'institution_admin'], true))
        @php($isSchool = $terms['is_school'] ?? false)
        <nav id="sidebar-nav" class="flex-1 overflow-y-auto px-3 py-4 space-y-5 text-sm">
            @if($isAdmin)
            <div>
                <div class="px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1.5">Overview</div>
                <a href="{{ route('dashboard') }}" class="flex items-center px-3 py-2 rounded-lg {{ request()->routeIs('dashboard') ? 'bg-indigo-600 text-white font-medium' : 'hover:bg-slate-800' }}">Dashboard &amp; Analytics</a>
            </div>

            <div>
                <div class="px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1.5">Admissions &amp; SIS</div>
                <a href="{{ route('admissions.index') }}" class="block px-3 py-1.5 rounded-lg {{ request()->routeIs('admissions.*') ? 'bg-indigo-600 text-white' : 'hover:bg-slate-800' }}">Online Admissions</a>
                <a href="{{ route('enquiries.index') }}" class="block px-3 py-1.5 rounded-lg {{ request()->routeIs('enquiries.*') ? 'bg-indigo-600 text-white' : 'hover:bg-slate-800' }}">Enquiry &amp; CRM</a>
                <a href="{{ route('students.index') }}" class="block px-3 py-1.5 rounded-lg {{ request()->routeIs('students.*') ? 'bg-indigo-600 text-white' : 'hover:bg-slate-800' }}">Student Info (SIS)</a>
            </div>
            @endif

            @if($isAdmin || $roleSlug === 'faculty')
            <div>
                <div class="px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1.5">Academics &amp; Exams</div>
                @if($isAdmin)
                <a href="{{ route('academics.index') }}" class="block px-3 py-1.5 rounded-lg {{ request()->routeIs('academics.*') ? 'bg-indigo-600 text-white' : 'hover:bg-slate-800' }}">{{ $terms['courses'] }} &amp; Curriculum</a>
                @endif
                <a href="{{ route('timetable.index') }}" class="block px-3 py-1.5 rounded-lg {{ request()->routeIs('timetable.*') ? 'bg-indigo-600 text-white' : 'hover:bg-slate-800' }}">Class &amp; Timetable</a>
                <a href="{{ route('attendance.index') }}" class="block px-3 py-1.5 rounded-lg {{ request()->routeIs('attendance.*') ? 'bg-indigo-600 text-white' : 'hover:bg-slate-800' }}">Attendance</a>
                <a href="{{ route('exams.index') }}" class="block px-3 py-1.5 rounded-lg {{ request()->routeIs('exams.*') ? 'bg-indigo-600 text-white' : 'hover:bg-slate-800' }}">Examinations &amp; {{ $terms['marksheet'] }}</a>
                @if(! $currentCollege || $currentCollege->isModuleEnabled('homework'))
                <a href="{{ route('school.homework') }}" class="block px-3 py-1.5 rounded-lg {{ request()->routeIs('school.homework*') ? 'bg-indigo-600 text-white' : 'hover:bg-slate-800' }}">Daily Homework / Diary</a>
                @endif
                @if(! $currentCollege || $currentCollege->isModuleEnabled('ptm'))
                <a href="{{ route('school.ptm') }}" class="block px-3 py-1.5 rounded-lg {{ request()->routeIs('school.ptm*') ? 'bg-indigo-600 text-white' : 'hover:bg-slate-800' }}">PTM Scheduler</a>
                @endif
                @if($isAdmin && (! $currentCollege || $currentCollege->isModuleEnabled('promotion')))
                <a href="{{ route('school.promotion') }}" class="block px-3 py-1.5 rounded-lg {{ request()->routeIs('school.promotion*') ? 'bg-indigo-600 text-white' : 'hover:bg-slate-800' }}">Bulk Class Promotion</a>
                @endif
            </div>
            @endif

            @if($isAdmin || in_array($roleSlug, ['accountant', 'librarian', 'faculty'], true))
            <div>
                <div class="px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1.5">Finance, HR &amp; Assets</div>
                @if($isAdmin || in_array($roleSlug, ['librarian', 'faculty'], true))
                <a href="{{ route('library.index') }}" class="block px-3 py-1.5 rounded-lg {{ request()->routeIs('library.*') ? 'bg-indigo-600 text-white' : 'hover:bg-slate-800' }}">Library</a>
                @endif
                @if($isAdmin || $roleSlug === 'accountant')
                <a href="{{ route('fees.index') }}" class="block px-3 py-1.5 rounded-lg {{ request()->routeIs('fees.*') ? 'bg-indigo-600 text-white' : 'hover:bg-slate-800' }}">Student Fees</a>
                <a href="{{ route('finance.index') }}" class="block px-3 py-1.5 rounded-lg {{ request()->routeIs('finance.*') ? 'bg-indigo-600 text-white' : 'hover:bg-slate-800' }}">Institution Finance</a>
                @endif
                @if($isAdmin)
                <a href="{{ route('hr.index') }}" class="block px-3 py-1.5 rounded-lg {{ request()->routeIs('hr.*') ? 'bg-indigo-600 text-white' : 'hover:bg-slate-800' }}">Faculty &amp; Staff HR</a>
                @endif
                @if($isAdmin || $roleSlug === 'accountant')
                <a href="{{ route('payroll.index') }}" class="block px-3 py-1.5 rounded-lg {{ request()->routeIs('payroll.*') ? 'bg-indigo-600 text-white' : 'hover:bg-slate-800' }}">Payroll (PF/ESI/TDS)</a>
                <a href="{{ route('procurement.index') }}" class="block px-3 py-1.5 rounded-lg {{ request()->routeIs('procurement.*') ? 'bg-indigo-600 text-white' : 'hover:bg-slate-800' }}">Procurement &amp; Stock</a>
                @endif
            </div>
            @endif

            <div>
                <div class="px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1.5">Campus &amp; Portals</div>
                @if($isAdmin)
                <a href="{{ route('hostel.index') }}" class="block px-3 py-1.5 rounded-lg {{ request()->routeIs('hostel.*') ? 'bg-indigo-600 text-white' : 'hover:bg-slate-800' }}">Hostel &amp; Mess</a>
                <a href="{{ route('transport.index') }}" class="block px-3 py-1.5 rounded-lg {{ request()->routeIs('transport.*') ? 'bg-indigo-600 text-white' : 'hover:bg-slate-800' }}">Transport &amp; GPS</a>
                @endif
                @if($isAdmin || $roleSlug === 'student')
                <a href="{{ route('portal.student') }}" class="block px-3 py-1.5 rounded-lg {{ request()->routeIs('portal.student') ? 'bg-indigo-600 text-white' : 'hover:bg-slate-800' }}">Student Portal</a>
                @endif
                @if($isAdmin || $roleSlug === 'faculty')
                <a href="{{ route('portal.faculty') }}" class="block px-3 py-1.5 rounded-lg {{ request()->routeIs('portal.faculty') ? 'bg-indigo-600 text-white' : 'hover:bg-slate-800' }}">Faculty Portal</a>
                @endif
                @if($isAdmin || $roleSlug === 'parent')
                <a href="{{ route('portal.parent') }}" class="block px-3 py-1.5 rounded-lg {{ request()->routeIs('portal.parent') ? 'bg-indigo-600 text-white' : 'hover:bg-slate-800' }}">Parent Portal</a>
                @endif
                @if($isAdmin || $roleSlug === 'faculty')
                <a href="{{ route('lms.index') }}" class="block px-3 py-1.5 rounded-lg {{ request()->routeIs('lms.*') ? 'bg-indigo-600 text-white' : 'hover:bg-slate-800' }}">LMS &amp; E-Learning</a>
                @endif
            </div>

            @if($isAdmin)
            <div>
                <div class="px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1.5">Career, Compliance &amp; Admin</div>
                @if(! $currentCollege || $currentCollege->isModuleEnabled('placements'))
                <a href="{{ route('placements.index') }}" class="block px-3 py-1.5 rounded-lg {{ request()->routeIs('placements.*') ? 'bg-indigo-600 text-white' : 'hover:bg-slate-800' }}">Placement &amp; Career</a>
                @endif
                <a href="{{ route('scholarships.index') }}" class="block px-3 py-1.5 rounded-lg {{ request()->routeIs('scholarships.*') ? 'bg-indigo-600 text-white' : 'hover:bg-slate-800' }}">Scholarships</a>
                <a href="{{ route('certificates.index') }}" class="block px-3 py-1.5 rounded-lg {{ request()->routeIs('certificates.*') ? 'bg-indigo-600 text-white' : 'hover:bg-slate-800' }}">Certificates &amp; QR</a>
                <a href="{{ route('grievances.index') }}" class="block px-3 py-1.5 rounded-lg {{ request()->routeIs('grievances.*') ? 'bg-indigo-600 text-white' : 'hover:bg-slate-800' }}">Grievances &amp; Discipline</a>
                <a href="{{ route('community.events_alumni') }}" class="block px-3 py-1.5 rounded-lg {{ request()->routeIs('community.events_alumni') ? 'bg-indigo-600 text-white' : 'hover:bg-slate-800' }}">Events &amp; Alumni</a>
                @if(! $currentCollege || ($currentCollege->isModuleEnabled('accreditation') && $currentCollege->isModuleEnabled('research')))
                <a href="{{ route('community.accreditation_research') }}" class="block px-3 py-1.5 rounded-lg {{ request()->routeIs('community.accreditation_research') ? 'bg-indigo-600 text-white' : 'hover:bg-slate-800' }}">NAAC/NIRF &amp; Research</a>
                @endif
                <a href="{{ route('community.communication') }}" class="block px-3 py-1.5 rounded-lg {{ request()->routeIs('community.communication') ? 'bg-indigo-600 text-white' : 'hover:bg-slate-800' }}">Communication</a>
                <a href="{{ route('settings.index') }}" class="block px-3 py-1.5 rounded-lg {{ request()->routeIs('settings.*') ? 'bg-indigo-600 text-white' : 'hover:bg-slate-800' }}">System &amp; RBAC</a>
            </div>
            @endif
        </nav>
    </aside>

    <!-- Main Content Wrapper -->
    <div id="main-content-wrapper" class="flex-1 flex flex-col min-w-0">
        <!-- Header -->
        <header class="no-print bg-white border-b border-slate-200 px-6 py-3 flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <button id="sidebar-open-btn" onclick="openSidebar()" class="p-2 rounded-lg hover:bg-slate-100 text-slate-600 lg:hidden" aria-label="Toggle navigation" aria-expanded="false">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path></svg>
                </button>
                @if($currentCollege?->logo_path)
                    <img src="{{ asset($currentCollege->logo_path) }}" alt="{{ $currentCollege->name }}" class="h-8 w-8 rounded object-cover">
                @endif
                <div>
                    <h1 class="text-lg font-semibold text-slate-900">@yield('header', 'Dashboard')</h1>
                    @if($currentCollege)
                        <div class="text-[11px] text-slate-500">{{ $currentCollege->name }} ({{ $currentCollege->code }})</div>
                    @endif
                </div>
            </div>
            <div class="flex items-center gap-3 text-xs">
                @if($roleSlug === 'super_admin' && isset($allPlatformColleges) && $allPlatformColleges->isNotEmpty())
                    <form method="POST" action="{{ route('platform.switch_tenant') }}" class="flex items-center gap-1.5">
                        @csrf
                        <select name="college_id" onchange="this.form.submit()" class="rounded-md border border-slate-300 bg-slate-50 px-2.5 py-1.5 text-xs font-medium text-slate-700">
                            @foreach($allPlatformColleges as $col)
                                <option value="{{ $col->id }}" @selected($currentCollege && $currentCollege->id === $col->id)>
                                    {{ $col->name }} ({{ $col->subscription_status }})
                                </option>
                            @endforeach
                        </select>
                    </form>
                @endif
                @if($isAdmin && $currentCollege?->slug)
                    <a href="{{ route('admission.public.slug', $currentCollege->slug) }}" target="_blank" class="px-3 py-1.5 rounded-md bg-amber-50 text-amber-700 border border-amber-200 hover:bg-amber-100 font-medium">Admission Form ↗</a>
                @endif
                <a href="{{ route('password.change') }}" class="px-2.5 py-1.5 rounded-md border border-slate-200 text-slate-600 hover:bg-slate-50">Security</a>
                <div class="text-right">
                    <div class="font-semibold text-slate-800">{{ auth()->user()->name }}</div>
                    <div class="text-[11px] text-slate-500">{{ auth()->user()->role->name ?? 'User' }}</div>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="px-3 py-1.5 rounded-md bg-slate-800 text-white hover:bg-slate-700">Logout</button>
                </form>
            </div>
        </header>

        <main class="flex-1 p-6 print-full">
            @if($currentCollege && $currentCollege->needsRenewalWarning())
                <div class="no-print mb-4 rounded-lg bg-amber-50 border border-amber-300 text-amber-900 px-4 py-3 text-sm flex items-center justify-between">
                    <span>
                        <strong>Subscription Renewal Notice:</strong>
                        {{ $currentCollege->name }} is currently in <strong>{{ $currentCollege->subscription_status }}</strong> status
                        @if($currentCollege->subscription_expires_at)
                            (expires {{ $currentCollege->subscription_expires_at->format('d M Y') }}).
                        @endif
                        Please renew with Uptoware Technologies to avoid service interruption.
                    </span>
                </div>
            @endif

            @if (session('warning'))
                <div class="no-print mb-4 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 px-4 py-3 text-sm">
                    {{ session('warning') }}
                </div>
            @endif
            @if (session('success'))
                <div class="no-print mb-4 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 text-sm">
                    {{ session('success') }}
                </div>
            @endif
            @if ($errors->any())
                <div class="no-print mb-4 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 text-sm">
                    <ul class="list-disc pl-5 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<script>
    // Vanilla JS only - no Alpine, no Tailwind class toggling
    function openSidebar() {
        var sidebar = document.getElementById('app-sidebar');
        var backdrop = document.getElementById('sidebar-backdrop');
        if (sidebar) sidebar.classList.add('sidebar-open');
        if (backdrop) backdrop.classList.add('active');
        document.body.style.overflow = 'hidden';
    }

    function closeSidebar() {
        var sidebar = document.getElementById('app-sidebar');
        var backdrop = document.getElementById('sidebar-backdrop');
        if (sidebar) sidebar.classList.remove('sidebar-open');
        if (backdrop) backdrop.classList.remove('active');
        document.body.style.overflow = '';
    }

    // Close on Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') closeSidebar();
    });

    // Close on backdrop click
    var backdrop = document.getElementById('sidebar-backdrop');
    if (backdrop) {
        backdrop.addEventListener('click', closeSidebar);
    }
</script>
</body>
</html>