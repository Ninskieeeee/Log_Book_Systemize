<x-nav-item label="Account Settings" icon="profile" route="profile.edit" :active="request()->routeIs('profile.edit')" />
<form action="{{ route('logout') }}" method="post">
    @csrf
    <button class="nav-item"><x-icon name="logout" />Log Out</button>
</form>
