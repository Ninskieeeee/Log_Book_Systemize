@php
    $admin = auth()->user()->role === 'admin';
    $pending = $admin ? \App\Models\WorkdayChangeRequest::where('status','pending')->count() : 0;
    $mainLinks = [
        ['Dashboard','home','dashboard'], ['Logbook','book','logbook'],
        ['Calendar','calendar',$admin?'calendar.index':'workday-requests.index'],
    ];
    if (!$admin) $mainLinks[] = ['My Hours','clock','hours'];
    $adminLinks = $admin ? [
        ['Users','users','admin.users'], ['Workday requests','swap','workday-requests.admin'],
        ['Work period','clock','period.edit'], ['Audit log','audit','admin.audit'],
    ] : [];
    $tabs = $admin ? [...$mainLinks, $adminLinks[0]] : $mainLinks;
    $current = fn ($route) => request()->routeIs($route)
        || ($route==='dashboard' && request()->routeIs('admin.dashboard'))
        || ($route==='admin.users' && request()->routeIs('admin.summary'));
    $title = match(request()->route()->getName()){
        'profile.edit'=>'Account Settings','admin.summary'=>'User summary','period.edit'=>'Work Period Settings',
        'calendar.index'=>'Calendar Adjustments','workday-requests.admin'=>'Workday change requests',
        'workday-requests.index'=>'Calendar','admin.users'=>'User accounts','admin.audit'=>'Audit log',
        'logbook'=>'Logbook','hours'=>'My Hours',default=>'Dashboard',
    };
@endphp
<div x-data="{wide:false,collapsed:false}" x-init="
    collapsed = document.documentElement.classList.contains('sidebar-collapsed');
    document.documentElement.classList.toggle('sidebar-collapsed', collapsed);
    $watch('collapsed', value => {
        try { localStorage.setItem('sidebar-collapsed', value ? '1' : '0') } catch {}
        document.documentElement.classList.toggle('sidebar-collapsed', value);
    });
" @keydown.escape.window="wide=false" @resize.window="wide=false">
    <div class="fixed inset-0 z-30 bg-navy/25" x-cloak x-show="wide" @click="wide=false"></div>
    <aside class="sidebar" :class="wide && 'expanded'">
        <div class="side-brand">
            <a href="{{ route('dashboard') }}" aria-label="Digital Logbook" class="flex items-center gap-3 text-base font-bold">
                <x-application-logo class="h-9 w-9 shrink-0"/><span class="rail-label">Digital Logbook</span>
            </a>
            <button type="button" class="edge-toggle hidden lg:grid" @click="collapsed=!collapsed"
                aria-controls="side-links" :aria-expanded="!collapsed"
                :aria-label="collapsed ? 'Expand sidebar' : 'Collapse sidebar'"
                :title="collapsed ? 'Expand sidebar' : 'Collapse sidebar'">
                <x-icon name="back" x-bind:class="collapsed && 'rotate-180'"/>
            </button>
            <button type="button" class="edge-toggle grid lg:hidden" @click="wide=!wide"
                aria-controls="side-links" :aria-expanded="wide" :aria-label="wide ? 'Collapse sidebar' : 'Expand sidebar'">
                <x-icon name="next" x-bind:class="wide && 'rotate-180'"/>
            </button>
        </div>
        <nav id="side-links" aria-label="Main navigation" class="flex-1 space-y-1 overflow-y-auto py-3">
            @foreach(['Main'=>$mainLinks,'Admin'=>$adminLinks] as $group=>$links)
                @if($links)
                    <p class="rail-label px-3 pb-2 pt-4 text-xs font-semibold uppercase tracking-widest text-slate-500">{{ $group }}</p>
                    @foreach($links as [$label,$icon,$route])
                        <x-nav-item :label="$label" :icon="$icon" :route="$route" :active="$current($route)" :count="$icon==='swap'?$pending:0"/>
                    @endforeach
                @endif
            @endforeach
        </nav>
        <div class="profile-anchor"><x-account-menu side /></div>
    </aside>
</div>
<div class="workspace sticky top-0 z-20 border-b bg-white">
    <x-page-header :title="$title" class="topline">
        <x-application-logo class="order-first h-8 w-8 shrink-0 sm:hidden"/>
        <div class="hidden sm:block"><x-theme-switcher /></div>
    </x-page-header>
</div>
<div x-data class="sm:hidden">
    <nav aria-label="Mobile navigation" class="tabs {{ $admin ? 'grid-cols-5' : 'grid-cols-4' }}">
        @foreach($tabs as [$label,$icon,$route])
            <x-nav-item :label="$label" :icon="$icon" :route="$route" :active="$current($route)" />
        @endforeach
        @if($admin)
            <x-nav-item label="More" icon="more" :active="request()->routeIs('period.*','admin.audit','workday-requests.admin')" @click="$refs.more.showModal()" aria-haspopup="dialog"/>
        @endif
    </nav>
    @if($admin)
        <x-modal x-ref="more" aria-label="More options">
            <div class="flex items-center justify-between"><h2>More</h2><button class="grid w-11 place-items-center" aria-label="Close" @click="$refs.more.close()"><x-icon name="close"/></button></div>
            @foreach(array_slice($adminLinks,1) as [$label,$icon,$route])
                <x-nav-item :label="$label" :icon="$icon" :route="$route" :active="$current($route)" :count="$icon==='swap'?$pending:0"/>
            @endforeach
        </x-modal>
    @endif
</div>
