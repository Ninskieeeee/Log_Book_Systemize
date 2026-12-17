<x-nav-item label="Account Settings" icon="profile" route="profile.edit" :active="request()->routeIs('profile.edit')" />
<div class="mt-2 border-t px-2 pt-2 sm:hidden">
    <p class="mb-1 px-1 text-xs font-semibold uppercase tracking-widest text-slate-500">Appearance</p>
    <x-theme-switcher />
</div>
<form action="{{ route('logout') }}" method="post">
    @csrf
    <button class="nav-item"><x-icon name="logout" />Log Out</button>
</form>
