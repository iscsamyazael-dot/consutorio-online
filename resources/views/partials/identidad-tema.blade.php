@if(isset($identidadTema))
<style>
    :root {
        /* Tokens de marca: los componentes usan solo estas variables, nunca un HEX fijo */
        --marca-accion: {{ $identidadTema['primario_boton'] }};
        --marca-accion-texto: {{ $identidadTema['texto_sobre_primario'] }};
        --marca-sombra: {{ $identidadTema['primario_rgb'] }};
        --marca-acento: {{ $identidadTema['acento_boton'] }};
        --marca-acento-texto: {{ $identidadTema['texto_sobre_acento'] }};
        --marca-secundario: {{ $identidadTema['secundario'] }};
        --marca-texto: {{ $identidadTema['texto'] }};
        --marca-claro: {{ $identidadTema['claro'] }};
        --marca-claro-suave: {{ $identidadTema['claro_suave'] }};
        --marca-degradado: {{ $identidadTema['degradado'] }};

        /* Alias anteriores, para no romper lo que ya usa las variables viejas */
        --teal: {{ $identidadTema['primario'] }};
        --teal-dark: {{ $identidadTema['secundario'] }};
        --teal-light: {{ $identidadTema['claro'] }};
        --ink: {{ $identidadTema['texto'] }};
        --teal-boton: var(--marca-accion);
        --texto-boton: var(--marca-accion-texto);
    }

    /* Bootstrap 5 calcula los tintes (bg-opacity, text-primary) con --bs-primary-rgb: lo igualamos a la marca */
    html:root {
        --bs-primary-rgb: {{ $identidadTema['primario_rgb'] }};
        --bs-primary: var(--marca-accion);
    }

    body, .main-sidebar, .content-wrapper {
        font-family: '{{ $identidadTema['fuente'] }}', 'Source Sans Pro', Helvetica, Arial, sans-serif;
    }

    /* html body sube la especificidad para ganar sobre hojas que Vue o Bootstrap 5 cargan después */
    html body .btn-primary, html body .badge-primary,
    html body .page-item.active .page-link,
    html body .card-primary:not(.card-outline) > .card-header {
        background-color: var(--marca-accion) !important;
        border-color: var(--marca-accion) !important;
        color: var(--marca-accion-texto) !important;
    }

    html body .text-primary { color: var(--marca-accion) !important; }

    /* Menú lateral */
    /* html body .sidebar-dark-primary, html body .main-sidebar {
        background-color: var(--marca-texto) !important;
    } */
   
    /* Utilidades de marca para componentes migrados */
    html body .bg-marca { background-color: var(--marca-accion) !important; color: var(--marca-accion-texto) !important; }
    html body .bg-marca-degradado { background: var(--marca-degradado) !important; color: var(--marca-accion-texto) !important; }
    html body .bg-marca-acento { background-color: var(--marca-acento) !important; color: var(--marca-acento-texto) !important; }
    html body .bg-marca-claro { background-color: var(--marca-claro-suave) !important; }
    html body .text-marca { color: var(--marca-accion) !important; }
    html body .text-marca-texto { color: var(--marca-texto) !important; }
    
    @if($identidadTema['personalizada'])
    :root { --marca-encabezado: var(--marca-accion); }
    html body .main-sidebar .nav-link.active { background-color: var(--marca-accion) !important; }
    html body .main-sidebar .nav-link.active > p { color: var(--marca-accion-texto) !important; }
    html body .main-sidebar .brand-tenant { width: 40px; height: 40px; object-fit: contain; }

    /* Sólido: solo los bg-primary SIN tinte (bg-opacity) se pintan de marca */
    html body .bg-primary:not([class*="bg-opacity"]) {
        background-color: var(--marca-accion) !important;
        border-color: var(--marca-accion) !important;
        color: var(--marca-accion-texto) !important;
    }

    html body .nav-pills .nav-link.active, html body .nav-pills .show > .nav-link { background-color: var(--marca-accion) !important; border-color: var(--marca-accion) !important; color: var(--marca-accion-texto) !important; }

    /* ===== Estudios de Clínica de Trabajo: solo dentro de .marca-estudio ===== */

    /* Encabezados de color (bg-info, bg-success, bg-primary, .ficha-header) pasan al degradado de la identidad */
    html body .marca-estudio .card-header.bg-info,
    html body .marca-estudio .card-header.bg-success,
    html body .marca-estudio .card-header.bg-primary,
    html body .marca-estudio .card-header.bg-gradient-primary,
    html body .marca-estudio .ficha-header {
        background: var(--marca-accion) !important;
        color: var(--marca-accion-texto) !important;
    }

    /* Borde superior de las tarjetas del estudio */
    html body .marca-estudio .card-primary.card-outline {
        border-top-color: var(--marca-accion) !important;
    }

    /* Pestañas */
    html body .marca-estudio .nav-tabs .nav-link:hover,
    html body .marca-estudio .nav-tabs .nav-link.active,
    html body .marca-estudio .card-tabs .nav-link.active {
        color: var(--marca-accion) !important;
        border-bottom-color: var(--marca-accion) !important;
    }
    html body .marca-estudio .card-tabs .nav-link.active {
        border-top-color: var(--marca-accion) !important;
    }

    /* Barra de progreso */
    html body .marca-estudio .progress-bar {
        background-color: var(--marca-accion) !important;
    }

    /* Burbujas del chat de IA y nombres de quien escribe */
    html body .marca-estudio .direct-chat-text.bg-primary,
    html body .marca-estudio .direct-chat-text.bg-info,
    html body .marca-estudio .direct-chat-text.bg-success {
        background-color: var(--marca-accion) !important;
        color: var(--marca-accion-texto) !important;
    }
    html body .marca-estudio .direct-chat-name.text-info,
    html body .marca-estudio .direct-chat-name.text-success {
        color: var(--marca-accion) !important;
    }

    /* Botones de acción (Guardar, Enviar, Imprimir) */
    html body .marca-estudio .btn-info,
    html body .marca-estudio .btn-success {
        background-color: var(--marca-accion) !important;
        border-color: var(--marca-accion) !important;
        color: var(--marca-accion-texto) !important;
    }
    html body .marca-estudio .btn-outline-info,
    html body .marca-estudio .btn-outline-success {
        color: var(--marca-accion) !important;
        border-color: var(--marca-accion) !important;
    }
    html body .marca-estudio .btn-outline-info:hover,
    html body .marca-estudio .btn-outline-success:hover {
        background-color: var(--marca-accion) !important;
        color: var(--marca-accion-texto) !important;
    }

    /* Foco de los campos */
    html body .marca-estudio .form-control:focus {
        border-color: var(--marca-accion) !important;
        box-shadow: 0 0 0 .15rem rgba(var(--marca-sombra), .25) !important;
    }

    /* Cualquier encabezado de tarjeta dentro de un estudio toma el color primario de la identidad,
    incluidos los que traen color fijo en las secciones */
    html body .marca-estudio .card-header {
        background: var(--marca-accion) !important;
        color: var(--marca-accion-texto) !important;
    }

    /* Texto de acento dentro de las secciones (por ejemplo, títulos en azul fijo de Espirometría) */
    html body .marca-estudio .text-primary {
        color: var(--marca-accion) !important;
    }

    /* Pestañas dentro de una barra de encabezado (Ocupacional): inactivas en el color de contraste,
    activa en claro con texto de marca */
    html body .marca-estudio .card-header .nav-tabs .nav-link {
        color: var(--marca-accion-texto) !important;
        background: transparent !important;
    }
    html body .marca-estudio .card-header .nav-tabs .nav-link.active {
        background: var(--marca-claro) !important;
        color: var(--marca-texto) !important;
        border-color: var(--marca-claro) !important;
    }

    /* Pestaña activa de cualquier estudio: fondo de identidad y texto de contraste */
    html body .marca-estudio .nav-tabs .nav-link.active {
        background: var(--marca-accion) !important;
        color: var(--marca-accion-texto) !important;
        border-color: var(--marca-accion) !important;
    }
    @endif
</style>
@endif