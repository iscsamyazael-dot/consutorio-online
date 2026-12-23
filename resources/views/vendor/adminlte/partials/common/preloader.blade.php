@inject('preloaderHelper', 'JeroenNoten\LaravelAdminLte\Helpers\PreloaderHelper')

<div class="{{ $preloaderHelper->makePreloaderClasses() }}" style="{{ $preloaderHelper->makePreloaderStyle() }}">

    <img src="{{ asset(config('adminlte.preloader.img.path', 'img/logo-simedis.png')) }}"
         class="simedis-preloader-logo"
         alt="{{ config('adminlte.preloader.img.alt', 'SIMEDIS') }}"
         width="{{ config('adminlte.preloader.img.width', 120) }}"
         height="{{ config('adminlte.preloader.img.height', 120) }}">

    <div class="simedis-preloader-texto" aria-live="polite">
        Cargando<span class="punto"></span><span class="punto"></span><span class="punto"></span>
    </div>
</div>