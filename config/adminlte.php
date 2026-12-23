<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Title
    |--------------------------------------------------------------------------
    |
    | Here you can change the default title of your admin panel.
    |
    | For detailed instructions you can look the title section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Basic-Configuration
    |
    */

    'title' => 'AdminLTE',
    'title_prefix' => '',
    'title_postfix' => '',

    /*
    |--------------------------------------------------------------------------
    | Favicon
    |--------------------------------------------------------------------------
    |
    | Here you can activate the favicon.
    |
    | For detailed instructions you can look the favicon section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Basic-Configuration
    |
    */

    'use_ico_only' => false,
    'use_full_favicon' => false,

    /*
    |--------------------------------------------------------------------------
    | Google Fonts
    |--------------------------------------------------------------------------
    |
    | Here you can allow or not the use of external google fonts. Disabling the
    | google fonts may be useful if your admin panel internet access is
    | restricted somehow.
    |
    | For detailed instructions you can look the google fonts section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Basic-Configuration
    |
    */

    'google_fonts' => [
        'allowed' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Admin Panel Logo
    |--------------------------------------------------------------------------
    |
    | Here you can change the logo of your admin panel.
    |
    | For detailed instructions you can look the logo section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Basic-Configuration
    |
    */

    'logo' => '<span class="simedis-brand-text"><b>SIMEDIS</b><small>Salud y trabajo en equilibrio</small></span>',
    'logo_img' => 'img/logo-simedis.png',
    'logo_img_alt' => 'SIMEDIS',
    'logo_img_class' => 'brand-image simedis-logo-img',
    'logo_img_xl' => null,
    'logo_img_xl_class' => 'brand-image-xs',
    'url' => '/dashboard',

    /*
    |--------------------------------------------------------------------------
    | Authentication Logo
    |--------------------------------------------------------------------------
    |
    | Here you can setup an alternative logo to use on your login and register
    | screens. When disabled, the admin panel logo will be used instead.
    |
    | For detailed instructions you can look the auth logo section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Basic-Configuration
    |
    */

    'auth_logo' => [
        'enabled' => false,
        'img' => [
            'path' => 'vendor/adminlte/dist/img/logo-simedis.png',
            'alt' => 'Auth Logo',
            'class' => '',
            'width' => 50,
            'height' => 50,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Preloader Animation
    |--------------------------------------------------------------------------
    |
    | Here you can change the preloader animation configuration. Currently, two
    | modes are supported: 'fullscreen' for a fullscreen preloader animation
    | and 'cwrapper' to attach the preloader animation into the content-wrapper
    | element and avoid overlapping it with the sidebars and the top navbar.
    |
    | For detailed instructions you can look the preloader section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Basic-Configuration
    |
    */

     'preloader' => [
        'enabled' => true,
        'mode' => 'fullscreen',
        'img' => [
            'path' => 'img/logo-simedis.png',
            'alt' => 'SIMEDIS',
            'effect' => 'animation__shake',
            'width' => 120,
            'height' => 120,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | User Menu
    |--------------------------------------------------------------------------
    |
    | Here you can activate and change the user menu.
    |
    | For detailed instructions you can look the user menu section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Basic-Configuration
    |
    */

    'usermenu_enabled' => true,
    'usermenu_header' => false,
    'usermenu_header_class' => 'bg-primary',
    'usermenu_image' => false,
    'usermenu_desc' => false,
    'usermenu_profile_url' => false,

    /*
    |--------------------------------------------------------------------------
    | Layout
    |--------------------------------------------------------------------------
    |
    | Here we change the layout of your admin panel.
    |
    | For detailed instructions you can look the layout section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Layout-and-Styling-Configuration
    |
    */

    'layout_topnav' => null,
    'layout_boxed' => null,
    'layout_fixed_sidebar' => true,
    'layout_fixed_navbar' => true,
    'layout_fixed_footer' => null,
    'layout_dark_mode' => null,
    

    /*
    |--------------------------------------------------------------------------
    | Authentication Views Classes
    |--------------------------------------------------------------------------
    |
    | Here you can change the look and behavior of the authentication views.
    |
    | For detailed instructions you can look the auth classes section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Layout-and-Styling-Configuration
    |
    */

    'classes_auth_card' => 'card-outline card-primary',
    'classes_auth_header' => '',
    'classes_auth_body' => '',
    'classes_auth_footer' => '',
    'classes_auth_icon' => '',
    'classes_auth_btn' => 'btn-flat btn-primary',

    /*
    |--------------------------------------------------------------------------
    | Admin Panel Classes
    |--------------------------------------------------------------------------
    |
    | Here you can change the look and behavior of the admin panel.
    |
    | For detailed instructions you can look the admin panel classes here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Layout-and-Styling-Configuration
    |
    */

    'classes_body' => '',
    'classes_brand' => '',
    'classes_brand_text' => '',
    'classes_content_wrapper' => '',
    'classes_content_header' => '',
    'classes_content' => '',
    'classes_sidebar' => 'sidebar-dark-primary elevation-4',
    'classes_sidebar_nav' => '',
    'classes_topnav' => 'navbar-white navbar-light',
    'classes_topnav_nav' => 'navbar-expand',
    'classes_topnav_container' => 'container',

    /*
    |--------------------------------------------------------------------------
    | Sidebar
    |--------------------------------------------------------------------------
    |
    | Here we can modify the sidebar of the admin panel.
    |
    | For detailed instructions you can look the sidebar section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Layout-and-Styling-Configuration
    |
    */

    'sidebar_mini' => 'lg',
    'sidebar_collapse' => false,
    'sidebar_collapse_auto_size' => false,
    'sidebar_collapse_remember' => false,
    'sidebar_collapse_remember_no_transition' => true,
    'sidebar_scrollbar_theme' => 'os-theme-light',
    'sidebar_scrollbar_auto_hide' => 'l',
    'sidebar_nav_accordion' => true,
    'sidebar_nav_animation_speed' => 300,

    /*
    |--------------------------------------------------------------------------
    | Control Sidebar (Right Sidebar)
    |--------------------------------------------------------------------------
    |
    | Here we can modify the right sidebar aka control sidebar of the admin panel.
    |
    | For detailed instructions you can look the right sidebar section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Layout-and-Styling-Configuration
    |
    */

    'right_sidebar' => false,
    'right_sidebar_icon' => 'fas fa-cogs',
    'right_sidebar_theme' => 'dark',
    'right_sidebar_slide' => true,
    'right_sidebar_push' => true,
    'right_sidebar_scrollbar_theme' => 'os-theme-light',
    'right_sidebar_scrollbar_auto_hide' => 'l',

    /*
    |--------------------------------------------------------------------------
    | URLs
    |--------------------------------------------------------------------------
    |
    | Here we can modify the url settings of the admin panel.
    |
    | For detailed instructions you can look the urls section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Basic-Configuration
    |
    */

    'use_route_url' => false,
    'dashboard_url' => '/dashboard',
    'logout_url' => 'logout',
    'login_url' => 'login',
    'register_url' => 'register',
    'password_reset_url' => 'password/reset',
    'password_email_url' => 'password/email',
    'profile_url' => false,
    'disable_darkmode_routes' => false,

    /*
    |--------------------------------------------------------------------------
    | Laravel Asset Bundling
    |--------------------------------------------------------------------------
    |
    | Here we can enable the Laravel Asset Bundling option for the admin panel.
    | Currently, the next modes are supported: 'mix', 'vite' and 'vite_js_only'.
    | When using 'vite_js_only', it's expected that your CSS is imported using
    | JavaScript. Typically, in your application's 'resources/js/app.js' file.
    | If you are not using any of these, leave it as 'false'.
    |
    | For detailed instructions you can look the asset bundling section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Other-Configuration
    |
    */

    'laravel_asset_bundling' => false,
    'laravel_css_path' => 'resources/css/app.css',
    'laravel_js_path' => 'resources/js/app.js',

    /*
    |--------------------------------------------------------------------------
    | Menu Items
    |--------------------------------------------------------------------------
    |
    | Here we can modify the sidebar/top navigation of the admin panel.
    |
    | For detailed instructions you can look here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Menu-Configuration
    |
    */

    'menu' => [
        // Navbar items:
        [
            'type' => 'navbar-search',
            'text' => 'search',
            'topnav_right' => true,
        ],
        [
            'type' => 'fullscreen-widget',
            'topnav_right' => true,
        ],

        // Sidebar items:
        [
            'type' => 'sidebar-menu-search',
            'text' => 'Buscar',
        ],
        
        
        // ==========================================
        // 📋 EXPEDIENTE CLÍNICO (MENÚ DESPLEGABLE PRINCIPAL)
        // ==========================================
        [
            'text'    => 'EXPEDIENTE CLÍNICO',
            'icon'    => 'fas fa-fw fa-file-medical', // Icono representativo para el menú principal
            'can'     => 'modulo-expediente-clinico',
            'submenu' => [
                // ------------------------------------------
                // 👤 PACIENTES
                // ------------------------------------------
                [
                    'text'    => 'Pacientes',
                    'icon'    => 'fas fa-fw fa-user',
                    'can'     => 'acceso-general',
                    'submenu' => [
                        [
                            'text' => 'Lista de pacientes',
                            'icon' => 'fas fa-fw fa-list',
                            'url'  => 'ListaPacientes',
                        ],
                        [
                            'text' => 'Registrar paciente',
                            'icon' => 'fas fa-fw fa-user-plus',
                            'url'  => 'PacienteNuevo',
                        ],
                    ],
                ],
                
                // ------------------------------------------
                // 🩺 CONSULTAS
                // ------------------------------------------
                [
                    'text'    => 'Consultas',
                    'icon'    => 'fas fa-fw fa-stethoscope',
                    'can'     => 'acceso-general',
                    'submenu' => [
                        [
                            'text' => 'Lista de consulta', 
                            'url'  => 'ListaConsultas',
                            'icon' => 'fas fa-fw fa-notes-medical',
                        ],
                        [
                            'text' => 'Nueva consulta',
                            'url'  => 'NuevaConsulta',
                            'icon' => 'fas fa-plus-circle', 
                            'can'  => 'acceso-medico-admin', // 🔒 Oculto para asistente
                        ],
                        [
                            'text' => 'Consulta Inteligente',
                            'icon' => 'fas fa-network-wired',
                            'url'  => 'ConsultaInteligenteNueva',
                            'can'  => 'acceso-medico-admin', // 🔒 Oculto para asistente
                        ],
                        [
                            'text' => 'Historial de consulta',
                            'url'  => 'HistorialConsultas',
                            'icon' => 'fas fa-fw fa-history',
                            'can'  => 'acceso-general',
                        ],
                    ],
                ],
                
                // ------------------------------------------
                // 🏥 ATENCIÓN MÉDICA
                // ------------------------------------------
                [
                    'text'    => 'Atención Médica',
                    'icon'    => 'fas fa-fw fa-hospital',
                    'can'     => 'acceso-medico-admin', // 🔒 Oculto para asistente
                    'submenu' => [
                        [
                            'text' => 'Triage',
                            'icon' => 'fas fa-fw fa-exclamation',
                            'url'  => 'TRIAGES',
                        ],
                        [
                            'text' => 'Evaluación IA',
                            'icon' => 'fas fa-fw fa-robot',
                            'url'  => 'EvaluacionIa',
                        ],
                        [
                            'text' => 'Archivos Clínicos',
                            'icon' => 'fas fa-fw fa-folder-open',
                            'url'  => 'ArchivosClinicos',
                        ],
                        [
                            'text' => 'Derivaciones',
                            'icon' => 'fas fa-fw fa-eye',
                            'url'  => 'Derivaciones',
                        ],
                    ],
                ],
                
                // ------------------------------------------
                // 📅 AGENDA
                // ------------------------------------------
                [
                    'text'    => 'Agenda',
                    'icon'    => 'fas fa-fw fa-calendar',
                    'can'     => 'acceso-medico-admin', 
                    'submenu' => [
                        [
                            'text' => 'Citas',
                            'icon' => 'fas fa-fw fa-list',
                            'url'  => 'Agenda',
                        ],
                        [
                            'text' => 'Programar cita',
                            'icon' => 'fas fa-fw fa-user-clock',
                            'url'  => 'AgendarCitas',
                        ],
                    ],
                ],
                
                // ------------------------------------------
                // 💊 RECETAS
                // ------------------------------------------
                [
                    'text'    => 'Recetas',
                    'icon'    => 'fas fa-fw fa-prescription',
                    'can'     => 'acceso-medico-admin', // 🔒 Oculto para asistente
                    'submenu' => [
                        [
                            'text' => 'Historial de recetas',
                            'icon' => 'fas fa-fw fa-book-medical',
                            'url'  => 'HistorialRecetas',
                        ],
                    ],
                ],
                
                // ------------------------------------------
                // 💊 MEDICAMENTOS
                // ------------------------------------------
                [
                    'text'    => 'Medicamentos',
                    'icon'    => 'fas fa-fw fa-capsules',
                    'can'     => 'acceso-medico-admin', // 🔒 Oculto para asistente
                    'submenu' => [
                        [
                            'text' => 'Inventario',
                            'icon' => 'fas fa-fw fa-pump-medical',
                            'url'  => 'Medicamentos',
                        ],
                    ],
                ],
            ],
        ],
        // ==========================================
        // 🦺 MEDICINA DEL TRABAJO (MENÚ DESPLEGABLE PRINCIPAL)
        // ==========================================
        [
            'text'    => 'MEDICINA LABORAL', // También podrías usar 'SALUD OCUPACIONAL'
            'icon'    => 'fas fa-fw fa-briefcase-medical', // Icono representativo para el menú principal
            'can'     => 'modulo-medicina-trabajo',
            'submenu' => [
                // ------------------------------------------
                // 👤 PACIENTES
                // ------------------------------------------
                [
                    'text'    => 'Pacientes',
                    'icon'    => 'fas fa-fw fa-user',
                    'can'     => 'acceso-general',
                    'submenu' => [
                        [
                            'text' => 'Lista de pacientes',
                            'icon' => 'fas fa-fw fa-list',
                            'url'  => 'ListaPacientesClinicaTrabajo',
                        ],
                        [
                            'text' => 'Registrar paciente',
                            'icon' => 'fas fa-fw fa-user-plus',
                            'url'  => 'RegistroPacientesClinicaTrabajo',
                        ],
                    ],
                ],
                // ------------------------------------------
                // 🩺 CONSULTAS
                // ------------------------------------------
                [
                    'text'    => 'Consultas',
                    'icon'    => 'fas fa-fw fa-stethoscope',
                    'can'     => 'acceso-general',
                    'submenu' => [
                        [
                            'text' => 'Lista de consulta', 
                            'url'  => '#',
                            'icon' => 'fas fa-fw fa-notes-medical',
                        ],
                        [
                            'text' => 'Nueva Valoración',
                            'icon' => 'fas fa-fw fa-briefcase-medical',
                            'url'  => 'buscador-pacientes-clinicaTrabajo', 
                        ],
                        // [
                        //     'text' => 'Valoración Ocupacional',
                        //     'icon' => 'fas fa-fw fa-briefcase-medical',
                        //     'url'  => 'buscador-pacientes-clinicaTrabajo?tipo=ocupacional', 
                        // ],
                        // [
                        //     'text' => 'Valoración Psicológica',
                        //     'icon' => 'fas fa-fw fa-brain',
                        //     'url'  => 'buscador-pacientes-clinicaTrabajo?tipo=psicologia',
                        // ],
                        // [
                        //     'text' => 'Valoración Nutricional',
                        //     'icon' => 'fas fa-fw fa-apple-alt',
                        //     'url'  => 'buscador-pacientes-clinicaTrabajo?tipo=nutricion',
                        // ],
                        // [
                        //     'text' => 'Valoración Audiológia - Historia Clinica',
                        //     'icon' => 'fas fa-fw fa-assistive-listening-systems',
                        //     'url'  => 'buscador-pacientes-clinicaTrabajo?tipo=audiologia_hc',
                        // ],
                        // [
                        //     'text' => 'Valoración Audiológia - Trabajo Alto Riesgo',
                        //     'icon' => 'fas fa-fw fa-hard-hat',
                        //     'url'  => 'buscador-pacientes-clinicaTrabajo?tipo=audiologia_ar',
                        // ],
                        // [
                        //     'text' => 'Valoración Ergonómica',
                        //     'icon' => 'fas fa-fw fa-chair',
                        //     'url'  => 'buscador-pacientes-clinicaTrabajo?tipo=ergonomia',
                        // ],
                        // [
                        //     'text' => 'Valoración Espirometría',
                        //     'icon' => 'fas fa-fw fa-lungs',
                        //     'url'  => 'buscador-pacientes-clinicaTrabajo?tipo=espirometria',
                        // ],
                    ],
                ],
                // ------------------------------------------
                // 🩺 VALORACIONES OCUPACIONALES
                // ------------------------------------------
                // [
                //     'text'    => 'Valoraciones ocupacionales',
                //     'icon'    => 'fas fa-fw fa-stethoscope',
                //     'can'     => 'modulo-medicina-trabajo',
                //     'submenu' => [
                //         [
                //             'text' => 'Lista de valoraciones',
                //             'icon' => 'fas fa-fw fa-list',
                //             'url'  => '/clinica/medicina',
                //         ],
                //         [
                //             'text' => 'Nueva valoración',
                //             'icon' => 'fas fa-fw fa-plus-circle',
                //             'url'  => '/ficha-ocupacional',
                //         ],
                //     ],
                // ],

                // ------------------------------------------
                // 🧠 PSICOLOGÍA OCUPACIONAL
                // ------------------------------------------
                // [
                //     'text'    => 'Valoraciones psicológicas',
                //     'icon'    => 'fas fa-fw fa-brain',
                //     'can'     => 'modulo-medicina-trabajo',
                //     'submenu' => [
                //         [
                //             'text' => 'Lista de valoraciones',
                //             'icon' => 'fas fa-fw fa-list',
                //             'url'  => '/clinica/psicologia',
                //         ],
                //         [
                //             'text' => 'Nueva valoración',
                //             'icon' => 'fas fa-fw fa-plus-circle',
                //             'url'  => '/clinica/psicologia/nueva',
                //         ],
                //     ],
                // ],

                // ------------------------------------------
                // 🥗 NUTRICIÓN OCUPACIONAL
                // ------------------------------------------
                // [
                //     'text'    => 'Valoraciones nutricionales',
                //     'icon'    => 'fas fa-fw fa-apple-alt',
                //     'can'     => 'modulo-medicina-trabajo',
                //     'submenu' => [
                //         [
                //             'text' => 'Lista de valoraciones',
                //             'icon' => 'fas fa-fw fa-list',
                //             'url'  => '/clinica/nutricion',
                //         ],
                //         [
                //             'text' => 'Nueva valoración',
                //             'icon' => 'fas fa-fw fa-plus-circle',
                //             'url'  => '/clinica/nutricion/nueva',
                //         ],
                //     ],
                // ],

                // ------------------------------------------
                // 👂 AUDIOLOGÍA OCUPACIONAL
                // ------------------------------------------
                // [
                //     'text'    => 'Valoraciones audiológicas',
                //     'icon'    => 'fas fa-fw fa-deaf',
                //     'can'     => 'modulo-medicina-trabajo',
                //     'submenu' => [
                //         [
                //             'text' => 'Lista de valoraciones',
                //             'icon' => 'fas fa-fw fa-list',
                //             'url'  => '/clinica/audiologia',
                //         ],
                //         [
                //             'text' => 'Ficha Historia Clínica',
                //             'icon' => 'fas fa-fw fa-plus-circle',
                //             'url'  => 'FichaDelliAudiologia',
                //         ],
                //         [
                //             'text' => 'Ficha Trabajo Alto Riesgo',
                //             'icon' => 'fas fa-fw fa-plus-circle',
                //             'url'  => 'FichaTrabajoAltoRiesgo',
                //         ],
                //     ],
                // ],

                // ------------------------------------------
                // 🪑 ERGONOMÍA OCUPACIONAL
                // ------------------------------------------
                // [
                //     'text'    => 'Valoraciones ergonómicas',
                //     'icon'    => 'fas fa-fw fa-chair',
                //     'can'     => 'modulo-medicina-trabajo',
                //     'submenu' => [
                //         [
                //             'text' => 'Lista de valoraciones',
                //             'icon' => 'fas fa-fw fa-list',
                //             'url'  => '/clinica/ergonomia',
                //         ],
                //         [
                //             'text' => 'Nueva valoración',
                //             'icon' => 'fas fa-fw fa-plus-circle',
                //             'url'  => '/clinica/ergonomia/nueva',
                //         ],
                //     ],
                // ],

                // ------------------------------------------
                // 🫁 ESPIROMETRÍA
                // ------------------------------------------
                // [
                //     'text'    => 'Valoraciones espirometría',
                //     'icon'    => 'fas fa-fw fa-lungs',
                //     'can'     => 'modulo-medicina-trabajo', // Ajusta este permiso si tienes uno específico como 'modulo-espirometria'
                //     'submenu' => [
                //         [
                //             'text' => 'Lista de espirometrías',
                //             'icon' => 'fas fa-fw fa-list',
                //             'url'  => '/clinica/espirometria',
                //         ],
                //         [
                //             'text' => 'Nueva espirometría',
                //             'icon' => 'fas fa-fw fa-plus-circle',
                //             'url'  => 'ficha-espirometria',
                //         ],
                //     ],
                // ],

                // ------------------------------------------
                // ⚠️ ACCIDENTES DE TRABAJO
                // ------------------------------------------
                [
                    'text'    => 'Accidentes de trabajo',
                    'icon'    => 'fas fa-fw fa-exclamation-triangle',
                    'can'     => 'modulo-medicina-trabajo',
                    'submenu' => [
                        [
                            'text' => 'Lista de accidentes',
                            'icon' => 'fas fa-fw fa-list',
                            'url'  => 'AccidentesTrabajo',
                        ],
                        [
                            'text' => 'Registrar accidente',
                            'icon' => 'fas fa-fw fa-plus-circle',
                            'url'  => 'AccidenteTrabajoNuevo',
                        ],
                    ],
                ],

                // ------------------------------------------
                // 🏢 EMPRESAS CLIENTES
                // ------------------------------------------
                [
                    'text'    => 'Empresas clientes',
                    'icon'    => 'fas fa-fw fa-building',
                    'can'     => 'modulo-medicina-trabajo',
                    'submenu' => [
                        [
                            'text' => 'Registrar empresa',
                            'icon' => 'fas fa-fw fa-plus-circle',
                            'url'  => 'RegistroEmpresas',
                        ],
                    ],
                ],

                // ------------------------------------------
                // 👷 PUESTOS DE TRABAJO
                // ------------------------------------------
                [
                    'text'    => 'Puestos de trabajo',
                    'icon'    => 'fas fa-fw fa-hard-hat',
                    'can'     => 'modulo-medicina-trabajo',
                    'submenu' => [
                        [
                            'text' => 'Lista de puestos',
                            'icon' => 'fas fa-fw fa-list',
                            'url'  => 'PuestosTrabajo',
                        ],
                        [
                            'text' => 'Registrar puesto',
                            'icon' => 'fas fa-fw fa-plus-circle',
                            'url'  => 'PuestoTrabajoNuevo',
                        ],
                    ],
                ],

                // ------------------------------------------
                // 📜 NORMAS OFICIALES
                // ------------------------------------------
                [
                    'text' => 'Normas oficiales',
                    'icon' => 'fas fa-fw fa-file-contract',
                    'url'  => 'NormasOficiales',
                    'can'  => 'modulo-medicina-trabajo',
                ],
            ],
        ],
        // ==========================================
        // 🩺 CONFIGURACIÓN EXCLUSIVA MÉDICA
        // ==========================================
        [   'header' => 'CONFIGURACIÓN MÉDICA',
            'can' => 'acceso-medico-admin',
        ],
        [
            'text' => 'Especialidades',
            'url' => 'ConsultarEspecialidades',
            'icon' => 'fas fa-fw fa-user',
            'can' => 'acceso-medico-admin', // 🔒 Oculto para asistente
            
            
        ],
       
        [
            'text' => 'Médicos',
            'url'  => 'MedicosAlta', 
            'icon' => 'fas fa-fw fa-user-md',
            'can' => 'acceso-medico-admin',
            
            
            
        ],

        [
            'text' => 'Sucursales',
            'icon' => 'fas fa-fw fa-map-marker-alt',
            'url' => 'Sucursales',
            'can'  => 'acceso-medico-admin',
            
        ],


        // ==========================================
        // ⚙️ CONFIGURACIÓN DEL SISTEMA (TODOS)
        // ==========================================
        // ==========================================
        // 🛡️ SECCIÓN EXCLUSIVA: ADMINISTRADOR (CONFIGURACIÓN)
        // ==========================================
        
        ['header' => 'CONFIGURACIÓN DEL SISTEMA',
         'can'    => 'acceso-medico-admin', // 🔒 Oculta el encabezado para Asistente y Médico
        ],
        

        [
            'url'  => 'ConsultarEspecialidades', // O 'admin/specialties' si tu ruta tiene prefijo
            'icon' => 'fas fa-fw fa-user',  
        ],

        
        ['text' => 'Perfil',
            'icon' => 'fas fa-fw fa-user',
            'can'  => 'acceso-medico-admin',
            'submenu' => [
                [
                    'text' => 'Ver Perfil',
                    'url'  => 'perfil',
                    'icon' => 'fas fa-fw fa-user',
                    'can'  => 'acceso-medico-admin', // 🔒 Oculta el botón
                ],
                [
                    'text' => 'Crear consultorio', // texto que quieras mostrar
                    'url'  => 'conf-admin',    // la ruta hacia tu vista conf.admin
                    'icon' => 'fas fa-fw fa-cog',
                    'can'  => 'acceso-medico-admin', // 🔒 Oculta el botón
                ],
                [
                    'text' => 'Vincular correo', // texto que quieras mostrar
                    'url'  => 'vincular-correo',    // la ruta hacia tu vista conf.admin
                    'icon' => 'fas fa-fw fa-envelope',
                    'can'  => 'acceso-medico-admin', // 🔒 Oculta el botón
                ],
                [
                    'text' => 'Vincular Whatsapp', // texto que quieras mostrar
                    'url'  => 'vinculacion-whatsapp',    // la ruta hacia tu vista conf.admin
                    'icon' => 'fab fa-fw fa-whatsapp',
                    'can'  => 'acceso-medico-admin', // 🔒 Oculta el botón
                ],
                [
                    'text' => 'Cambiar contraseña',
                    'url'  => 'cambiar-contraseña',
                    'icon' => 'fas fa-fw fa-lock',
                    'can'  => 'acceso-medico-admin',
                ],
                [
                    'text' => 'Agregar Usuario',
                    'url'  => 'agregar-usuario',
                    'icon' => 'fas fa-fw fa-user',
                    'can'  => 'acceso-medico-admin', // 🔒 Oculta el botón
                ],
                [
                    'text' => 'Identidad visual',
                    'url'  => 'identidad',
                    'icon' => 'fas fa-fw fa-palette',
                    'can'  => 'acceso-medico-admin',
                ],
            ],
        ],
        [
            'text' => 'Agregar Dispositivos',
            'url'  => 'agrega-dispositivo',
            'icon' => 'fas fa-fw fa-tablet-alt',
            'can'  => 'acceso-medico-admin', // 🔒 Oculta el botón
        ],
        [
            'text' => 'Agregar Impresora',
            'url'  => 'agregar-impresora',
            'icon' => 'fas fa-fw fa-print',
            'can'  => 'acceso-medico-admin', // 🔒 Oculta el botón
        ],
        [
            'text' => 'Cambiar contraseña',
            'url'  => 'cambiar-contraseña',
            'icon' => 'fas fa-fw fa-lock',
            'can'  => 'acceso-medico-admin', // 🔒 Oculta el botón
        ],
        [
            'text' => 'Cerrar sesión',
            'url'  => 'logout',
            'icon' => 'fas fa-sign-out-alt',
            'can'  => 'acceso-medico-admin', // 🔒 Oculta el botón
        ],
    ],                   
    
    /*
    |--------------------------------------------------------------------------
    | Menu Filters
    |--------------------------------------------------------------------------
    |
    | Here we can modify the menu filters of the admin panel.
    |
    | For detailed instructions you can look the menu filters section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Menu-Configuration
    |
    */

    'filters' => [
        JeroenNoten\LaravelAdminLte\Menu\Filters\GateFilter::class,
        JeroenNoten\LaravelAdminLte\Menu\Filters\HrefFilter::class,
        JeroenNoten\LaravelAdminLte\Menu\Filters\SearchFilter::class,
        JeroenNoten\LaravelAdminLte\Menu\Filters\ActiveFilter::class,
        JeroenNoten\LaravelAdminLte\Menu\Filters\ClassesFilter::class,
        JeroenNoten\LaravelAdminLte\Menu\Filters\LangFilter::class,
        JeroenNoten\LaravelAdminLte\Menu\Filters\DataFilter::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Plugins Initialization
    |--------------------------------------------------------------------------
    |
    | Here we can modify the plugins used inside the admin panel.
    |
    | For detailed instructions you can look the plugins section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Plugins-Configuration
    |
    */

    'plugins' => [
        'Datatables' => [
            'active' => false,
            'files' => [
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdn.datatables.net/1.10.19/js/jquery.dataTables.min.js',
                ],
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdn.datatables.net/1.10.19/js/dataTables.bootstrap4.min.js',
                ],
                [
                    'type' => 'css',
                    'asset' => false,
                    'location' => '//cdn.datatables.net/1.10.19/css/dataTables.bootstrap4.min.css',
                ],
            ],
        ],
        'Select2' => [
            'active' => false,
            'files' => [
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdnjs.cloudflare.com/ajax/libs/select2/4.0.3/js/select2.min.js',
                ],
                [
                    'type' => 'css',
                    'asset' => false,
                    'location' => '//cdnjs.cloudflare.com/ajax/libs/select2/4.0.3/css/select2.css',
                ],
            ],
        ],
        'Chartjs' => [
            'active' => false,
            'files' => [
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdnjs.cloudflare.com/ajax/libs/Chart.js/2.7.0/Chart.bundle.min.js',
                ],
            ],
        ],
        'Sweetalert2' => [
            'active' => false,
            'files' => [
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdn.jsdelivr.net/npm/sweetalert2@8',
                ],
            ],
        ],
        'Pace' => [
            'active' => false,
            'files' => [
                [
                    'type' => 'css',
                    'asset' => false,
                    'location' => '//cdnjs.cloudflare.com/ajax/libs/pace/1.0.2/themes/blue/pace-theme-center-radar.min.css',
                ],
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdnjs.cloudflare.com/ajax/libs/pace/1.0.2/pace.min.js',
                ],
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | IFrame
    |--------------------------------------------------------------------------
    |
    | Here we change the IFrame mode configuration. Note these changes will
    | only apply to the view that extends and enable the IFrame mode.
    |
    | For detailed instructions you can look the iframe mode section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/IFrame-Mode-Configuration
    |
    */

    'iframe' => [
        'default_tab' => [
            'url' => null,
            'title' => null,
        ],
        'buttons' => [
            'close' => true,
            'close_all' => true,
            'close_all_other' => true,
            'scroll_left' => true,
            'scroll_right' => true,
            'fullscreen' => true,
        ],
        'options' => [
            'loading_screen' => 1000,
            'auto_show_new_tab' => true,
            'use_navbar_items' => true,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Livewire
    |--------------------------------------------------------------------------
    |
    | Here we can enable the Livewire support.
    |
    | For detailed instructions you can look the livewire here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Other-Configuration
    |
    */

    'livewire' => false,
];