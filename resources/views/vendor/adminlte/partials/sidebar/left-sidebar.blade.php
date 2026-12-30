<aside class="main-sidebar {{ config('adminlte.classes_sidebar', 'sidebar-dark-primary elevation-4') }}">

    {{-- Sidebar brand logo --}}
    @if(config('adminlte.logo_img_xl'))
        @include('adminlte::partials.common.brand-logo-xl')
    @else
        @include('adminlte::partials.common.brand-logo-xs')
    @endif

    {{-- Sidebar menu --}}
    <div class="sidebar">
        <nav class="pt-2">
            <ul class="nav nav-pills nav-sidebar flex-column {{ config('adminlte.classes_sidebar_nav', '') }}"
                data-widget="treeview" role="menu"
                @if(config('adminlte.sidebar_nav_animation_speed') != 300)
                    data-animation-speed="{{ config('adminlte.sidebar_nav_animation_speed') }}"
                @endif
                @if(!config('adminlte.sidebar_nav_accordion'))
                    data-accordion="false"
                @endif>
                {{-- Configured sidebar links --}}
                @each('adminlte::partials.sidebar.menu-item', $adminlte->menu('sidebar'), 'item')
            </ul>
        </nav>

        {{-- Pie estático de SIMEDIS (no cambia con la personalización del consultorio) --}}
        <div class="sidebar-footer-simedis">
            <hr class="sidebar-footer-divider">
            <div class="sidebar-footer-brand">
                <img src="{{ asset('institucional/img/logo.png') }}" alt="SIMEDIS">
                <div>
                    <strong>SIMEDIS</strong>
                    <small>Salud y trabajo en equilibrio</small>
                </div>
            </div>
            <div class="sidebar-footer-meta">
                <span>Versión 1.0</span>
                <span>© {{ date('Y') }} SIMEDIS</span>
                <span>Todos los derechos reservados</span>
            </div>
        </div>
    </div>

    <style>
        .sidebar-footer-simedis { padding: 14px 16px 16px; color: #c2c7d0; font-size: .78rem; }
        .sidebar-footer-divider { border: 0; border-top: 2px solid rgba(45, 212, 191, .6); margin: 0 0 14px; }
        .sidebar-footer-brand { display: flex; align-items: center; gap: 10px; }
        .sidebar-footer-brand img { width: 48px; height: 48px; object-fit: contain; flex-shrink: 0; }
        .sidebar-footer-brand strong { display: block; color: #fff; letter-spacing: 1px; font-size: .95rem; line-height: 1.1; }
        .sidebar-footer-brand small { display: block; color: #8b9dc3; font-size: .7rem; line-height: 1.2; margin: 0; }
        .sidebar-footer-meta { display: flex; flex-direction: column; gap: 2px; margin-top: 6px; padding-left: 58px; color: #8b9dc3; font-size: .7rem; line-height: 1.3; }
        .sidebar-footer-meta span:first-child { color: #c2c7d0; font-weight: 600; }
        body.sidebar-collapse .sidebar-footer-simedis { display: none; }
    </style>

</aside>