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
    collapsed = localStorage.getItem('sidebar-collapsed') === '1';
    document.documentElement.classList.toggle('sidebar-collapsed', collapsed);
    $watch('collapsed', value => {
        localStorage.setItem('sidebar-collapsed', value ? '1' : '0');
        document.documentElement.classList.toggle('sidebar-collapsed', value);
    });
" @keydown.escape.window="wide=false" @resize.window="wide=false">
    <div class="fixed inset-0 z-30 bg-navy/25" x-cloak x-show="wide" @click="wide=false"></div>
    <aside class="sidebar" :class="wide && 'expanded'">
        <div class="flex min-h-16 items-center gap-2 px-2">
            <a href="{{ route('dashboard') }}" aria-label="Digital Logbook" class="hidden min-w-0 flex-1 items-center gap-2 text-base font-semibold lg:flex"><x-application-logo class="h-9 w-9 shrink-0"/><span class="rail-label">Digital Logbook</span></a>
            <button class="flex min-h-11 min-w-11 items-center gap-2 lg:hidden" aria-label="Toggle sidebar" :aria-expanded="wide" @click="wide=!wide">
                <x-icon name="menu"/><span x-cloak x-show="wide" class="font-semibold">Digital Logbook</span>
            </button>
            <button type="button" class="hidden min-h-11 min-w-11 shrink-0 items-center justify-center rounded-control hover:bg-gray-50 lg:flex" @click="collapsed=!collapsed" :aria-label="collapsed ? 'Expand sidebar' : 'Collapse sidebar'" :title="collapsed ? 'Expand sidebar' : 'Collapse sidebar'">
                <x-icon name="back" x-cloak x-show="!collapsed"/>
                <x-icon name="next" x-cloak x-show="collapsed"/>
            </button>
        </div>
        <nav aria-label="Main navigation" class="flex-1 space-y-1 overflow-y-auto py-3">
            @foreach(['Main'=>$mainLinks,'Admin'=>$adminLinks] as $group=>$links)
                @if($links)
                    <p class="rail-label px-3 pb-2 pt-4 text-xs font-semibold uppercase tracking-widest text-slate-500">{{ $group }}</p>
                    @foreach($links as [$label,$icon,$route])
                        <x-nav-item :label="$label" :icon="$icon" :route="$route" :active="$current($route)" :count="$icon==='swap'?$pending:0"/>
                    @endforeach
                @endif
            @endforeach
        </nav>
    </aside>
</div>
<div class="workspace sticky top-0 z-20 border-b bg-white">
    <x-page-header :title="$title" class="topline">
        <x-application-logo class="order-first h-8 w-8 shrink-0 sm:hidden"/>
        <x-account-menu/>
    </x-page-header>
</div>
<div x-data class="sm:hidden">
    <nav aria-label="Mobile navigation" class="tabs {{ $admin ? 'grid-cols-5' : 'grid-cols-4' }}">
        @foreach($tabs as [$label,$icon,$route])
            <x-nav-item :label="$label" :icon="$icon" :route="$route" :active="$current($route)" />
        @endforeach
        @if($admin)
            <x-nav-item label="More" icon="more" :active="request()->routeIs('period.*','admin.audit','workday-requests.admin','profile.edit')" @click="$refs.more.showModal()" aria-haspopup="dialog"/>
        @endif
    </nav>
    @if($admin)
        <x-modal x-ref="more" aria-label="More options">
            <div class="flex items-center justify-between"><h2>More</h2><button class="grid w-11 place-items-center" aria-label="Close" @click="$refs.more.close()"><x-icon name="close"/></button></div>
            @foreach(array_slice($adminLinks,1) as [$label,$icon,$route])
                <x-nav-item :label="$label" :icon="$icon" :route="$route" :active="$current($route)" :count="$icon==='swap'?$pending:0"/>
            @endforeach
            <div class="mt-2 border-t pt-2">@include('layouts.account-links')</div>
        </x-modal>
    @endif
</div>
