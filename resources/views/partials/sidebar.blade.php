<div class="sidebar-wrapper" data-simplebar="true">
    <div class="sidebar-header">
        <div class="d-flex align-items-center">
            <img src="{{ asset('assets/images/logo.png') }}" class="logo-icon" alt="logo icon">
            <h2 class="logo-text">{{ config('app.name') }}</h2>
        </div>
        <div class="toggle-icon ms-auto"><i class='bx bx-arrow-back'></i>
        </div>
    </div>
    <!--navigation-->
    <ul class="metismenu" id="menu">
        <li>
            <a href="{{ route('admin.dashboard') }}">
                <div class="parent-icon">
                    <iconify-icon icon="qlementine-icons:home-16" class="flex-shrink-0" width="20"
                        height="20"></iconify-icon>
                </div>
                <div class="menu-title">Dashboard</div>
            </a>
        </li>

        <li class="menu-label">Applications</li>

        <li>
            <a href="{{ route('vps-servers.all') }}">
                <div class="parent-icon">
                    <iconify-icon icon="qlementine-icons:server-16" class="flex-shrink-0" width="20"
                        height="20"></iconify-icon>
                </div>
                <div class="menu-title">VPS Servers</div>
            </a>
        </li>
        <li>
            <a href="{{ route('vps-load-balancer') }}">
                <div class="parent-icon">
                    <iconify-icon icon="carbon:load-balancer-vpc" class="flex-shrink-0" width="20"
                        height="20"></iconify-icon>
                </div>
                <div class="menu-title">Load Balancer</div>
            </a>
        </li>
        <li>
            <a href="{{ route('vps-groups') }}">
                <div class="parent-icon">
                    <iconify-icon icon="clarity:host-group-line" class="flex-shrink-0" width="20"
                        height="20"></iconify-icon>
                </div>
                <div class="menu-title">VPS Groups</div>
            </a>
        </li>
        <li>
            <a href="{{ route('servers.all') }}">
                <div class="parent-icon">
                    <iconify-icon icon="ic:baseline-vpn-lock" class="flex-shrink-0" width="20"
                        height="20"></iconify-icon>
                </div>
                <div class="menu-title">VPN Servers</div>
            </a>
        </li>
        <li>
            <a href="{{ route('plans.all') }}">
                <div class="parent-icon">
                    <iconify-icon icon="mdi:currency-usd" class="flex-shrink-0" width="20"
                        height="20"></iconify-icon>
                </div>
                <div class="menu-title">Plans</div>
            </a>
        </li>
        <li>
            <a href="{{ route('transactions.all') }}">
                <div class="parent-icon">
                    <iconify-icon icon="hugeicons:transaction" class="flex-shrink-0" width="20"
                        height="20"></iconify-icon>
                </div>
                <div class="menu-title">Transactions</div>
            </a>
        </li>
        <li>
            <a href="{{ route('users.all') }}">
                <div class="parent-icon">
                    <iconify-icon icon="ri:user-line" class="flex-shrink-0" width="20"
                        height="20"></iconify-icon>
                </div>
                <div class="menu-title">Users</div>
            </a>
        </li>

        <li class="menu-label">App</li>

        <li>
            <a href="{{ route('app.versions') }}">
                <div class="parent-icon">
                    <iconify-icon icon="mingcute:version-line" class="flex-shrink-0" width="20"
                        height="20"></iconify-icon>
                </div>
                <div class="menu-title">App Versions</div>
            </a>
        </li>
        <li>
            <a href="{{ route('app.maintenance') }}">
                <div class="parent-icon">
                    <iconify-icon icon="mdi:tools" class="flex-shrink-0" width="20"
                        height="20"></iconify-icon>
                </div>
                <div class="menu-title">Maintenance Mode</div>
            </a>
        </li>

        <li class="menu-label">Panel</li>

        <li>
            <a href="{{ route('admins.all') }}">
                <div class="parent-icon">
                    <iconify-icon icon="ri:admin-line" class="flex-shrink-0" width="20"
                        height="20"></iconify-icon>
                </div>
                <div class="menu-title">Admins</div>
            </a>
        </li>
        <li>
            <a href="{{ route('admin.notifications') }}">
                <div class="parent-icon">
                    <iconify-icon icon="iconamoon:notification" class="flex-shrink-0" width="20"
                        height="20"></iconify-icon>
                </div>
                <div class="menu-title">Notification</div>
            </a>
        </li>
        <li>
            <a href="{{ route('admin.tickets') }}">
                <div class="parent-icon">
                    <iconify-icon icon="bx:support" class="flex-shrink-0" width="20" height="20"></iconify-icon>
                </div>
                <div class="menu-title">Ticket Support</div>
            </a>
        </li>
        <li>
            <a href="{{ route('admin.feedbacks') }}">
                <div class="parent-icon">
                    <iconify-icon icon="material-symbols-light:feedback-outline" class="flex-shrink-0" width="20"
                        height="20"></iconify-icon>
                </div>
                <div class="menu-title">Feedbacks</div>
            </a>
        </li>
        <li>
            <a class="has-arrow" href="javascript:;" aria-expanded="false">
                <div class="parent-icon">
                    <iconify-icon icon="material-symbols-light:settings-outline-rounded" class="flex-shrink-0"
                        width="20" height="20"></iconify-icon>
                </div>
                <div class="menu-title">Settings</div>
            </a>
            <ul class="mm-collapse" style="height: 1.6px;">
                <li>
                    <a href="{{ route('all-config') }}" aria-expanded="false">
                        <iconify-icon icon="mynaui:config-solid" width="16" class="me-2" height="16"></iconify-icon>
                        Configuration
                    </a>
                </li>
            </ul>
        </li>
    </ul>
    <!--end navigation-->
</div>
