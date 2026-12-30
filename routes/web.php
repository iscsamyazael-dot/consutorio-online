<?php

use App\Http\Controllers\ConsultaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MedicamentoController;
use App\Http\Controllers\PacienteController;
use App\Http\Controllers\RecetaController;
use App\Http\Controllers\RecetaDetalleController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\MovimientoInventarioController;
use App\Http\Controllers\TriageController;
use App\Http\Controllers\ArchivosClinicosController;
use App\Http\Controllers\ConsultaIAController; // IA
use App\Http\Controllers\MedicoController;
use App\Http\Controllers\SpecialtyController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\DerivacionController;
use App\Http\Controllers\UserRegisterController;
use App\Http\Controllers\ListaEsperaController;
use App\Models\Paciente;
use App\Http\Controllers\CitaController;//agenda
use App\Http\Controllers\UbicacionController;//agenda
use App\Http\Controllers\Api_Ionic\AuthController; //Login APP-IONIC
use App\Http\Controllers\NotificacionController;
use App\Http\Controllers\CimaMedicamentoController;
use App\Http\Controllers\EvaluacionesIAController;
use App\Http\Controllers\DispositivoController;
use App\Http\Controllers\ConfiguracionEmpresaController;
use App\Services\WhatsAppService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\ConfiguracionImpresoraController;
use App\Http\Controllers\ImpresionTicketController;
use App\Http\Controllers\ConfiguracionCorreoController;
use App\Http\Controllers\WahaController;
use App\Http\Controllers\Icd11Controller;
use App\Http\Controllers\ExpedienteClinicoController;
use App\Http\Controllers\ClinicaTrabajo\FichaOcupacionalController;
use App\Http\Controllers\ClinicaTrabajo\ValoracionPsicologicaController;
use App\Http\Controllers\ClinicaTrabajo\ValoracionNutricionController;
use App\Http\Controllers\ClinicaTrabajo\ValoracionAudiologiaController;
use App\Http\Controllers\ClinicaTrabajo\ValoracionErgonomicaController;
use App\Http\Controllers\ClinicaTrabajo\ValoracionMedicinaController;
use App\Http\Controllers\ClinicaTrabajo\ValoracionEspirometriaController;
use App\Http\Controllers\ClinicaTrabajo\CatalogoController;
use App\Http\Controllers\ClinicaTrabajo\AudiologiaDELLIController;
use App\Http\Controllers\ClinicaTrabajo\AudiologiaTRController;
use App\Http\Controllers\ClinicaTrabajo\EmpresaClienteController;
use App\Http\Controllers\ClinicaTrabajo\PacientesClinicaTrabajoController;
use App\Http\Controllers\ClinicaTrabajo\DatosLaboralClinicaTrabajoController;
use App\Http\Controllers\ClinicaTrabajo\TriageClinicaTrabajoController;
use App\Http\Controllers\ClinicaTrabajo\BuscadorPacientesController;
use App\Http\Controllers\ClinicaTrabajo\EspirometriaBorradorController;
use App\Http\Controllers\ClinicaTrabajo\IdentidadVisualController;
use App\Http\Controllers\ClinicaTrabajo\IdentidadManualController;
use App\Http\Controllers\ClinicaTrabajo\FirmaMedicoController;
use App\Models\ClinicaTrabajo\IdentidadVisual;


Route::get('/', function () {
    return response()->file(public_path('institucional/index.html'));
});
// Route::get('/', function () { return view('auth.login'); });

Route::middleware('auth')->group(function () {

        Route::get('/clinica/medicina/nueva', function () {
            return view('clinica-trabajo.Medicina');
        })->name('clinica.medicina.create');
        
        // ========== PSICOLOGÍA OCUPACIONAL ==========
        Route::get('/clinica/psicologia', function () {
            return view('clinica-trabajo.Psicologia');
        })->name('clinica.psicologia.index');
        
        
        
        Route::get('/clinica/psicologia/{id}', function () {
            return view('clinica-trabajo.Psicologia');
        })->name('clinica.psicologia.show');

        // API PARA PSICOLOGÍA (JSON)
        Route::prefix('api/clinica/psicologia')->name('api.psicologia.')->group(function () {
            Route::get('/', [ValoracionPsicologicaController::class, 'index'])->name('index');
            Route::get('{id}', [ValoracionPsicologicaController::class, 'show'])->name('show');
            Route::post('/', [ValoracionPsicologicaController::class, 'store'])->name('store');
            Route::put('{id}', [ValoracionPsicologicaController::class, 'update'])->name('update');
            Route::delete('{id}', [ValoracionPsicologicaController::class, 'destroy'])->name('destroy');
            Route::get('{id}/imprimir', [ValoracionPsicologicaController::class, 'imprimir'])->name('imprimir');
        });

        // ========== NUTRICIÓN OCUPACIONAL ==========
        Route::get('/clinica/nutricion', function () {
            return view('clinica-trabajo.Nutricion');
        })->name('clinica.nutricion.index');
        
       
        
        Route::get('/clinica/nutricion/{id}', function () {
            return view('clinica-trabajo.Nutricion');
        })->name('clinica.nutricion.show');

        // API PARA NUTRICIÓN (JSON)
        Route::prefix('api/clinica/nutricion')->name('api.nutricion.')->group(function () {
            Route::get('/', [ValoracionNutricionController::class, 'index'])->name('index');
            Route::get('{id}', [ValoracionNutricionController::class, 'show'])->name('show');
            Route::post('/', [ValoracionNutricionController::class, 'store'])->name('store');
            Route::put('{id}', [ValoracionNutricionController::class, 'update'])->name('update');
            Route::delete('{id}', [ValoracionNutricionController::class, 'destroy'])->name('destroy');
            Route::get('{id}/imprimir', [ValoracionNutricionController::class, 'imprimir'])->name('imprimir');
        });

        // ========== ERGONOMÍA OCUPACIONAL ==========
        Route::get('/clinica/ergonomia', function () {
            return view('clinica-trabajo.Ergonomia');
        })->name('clinica.ergonomia.index');
        
        
        
        Route::get('/clinica/ergonomia/{id}', function () {
            return view('clinica-trabajo.Ergonomia');
        })->name('clinica.ergonomia.show');

        // PSICOLOGÍA
        Route::prefix('clinica/psicologia')->name('psicologia.')->group(function () {
            Route::get('/', [ValoracionPsicologicaController::class, 'index'])->name('index');
            Route::get('{id}', [ValoracionPsicologicaController::class, 'show'])->name('show');
            Route::post('/', [ValoracionPsicologicaController::class, 'store'])->name('store');
            Route::put('{id}', [ValoracionPsicologicaController::class, 'update'])->name('update');
            Route::delete('{id}', [ValoracionPsicologicaController::class, 'destroy'])->name('destroy');
            Route::get('{id}/imprimir', [ValoracionPsicologicaController::class, 'imprimir'])->name('imprimir');
        });
        
        // NUTRICIÓN
        Route::prefix('clinica/nutricion')->name('nutricion.')->group(function () {
            Route::get('/', [ValoracionNutricionController::class, 'index'])->name('index');
            Route::get('{id}', [ValoracionNutricionController::class, 'show'])->name('show');
            Route::post('/', [ValoracionNutricionController::class, 'store'])->name('store');
            Route::put('{id}', [ValoracionNutricionController::class, 'update'])->name('update');
            Route::delete('{id}', [ValoracionNutricionController::class, 'destroy'])->name('destroy');
            Route::get('{id}/imprimir', [ValoracionNutricionController::class, 'imprimir'])->name('imprimir');
        });
        

        // ========== AUDIOLOGÍA - VISTAS WEB (Blade) ==========
         
        
        Route::prefix('clinica/audiologia')->name('clinica.audiologia.')->group(function () {

            // ===== DELLI 2026 =====
            Route::prefix('delli')->name('delli.')->group(function () {
                Route::get('crear', [AudiologiaDELLIController::class, 'crear'])->name('crear');
                Route::get('{id}/editar', [AudiologiaDELLIController::class, 'editar'])->name('editar');
                Route::get('{id}', [AudiologiaDELLIController::class, 'mostrar'])->name('mostrar');
                Route::get('', [AudiologiaDELLIController::class, 'listado'])->name('listado');
            });

            // ===== EXAMEN_TR =====
            Route::prefix('tr')->name('tr.')->group(function () {
                Route::get('crear', [AudiologiaTRController::class, 'crear'])->name('crear');
                Route::get('{id}/editar', [AudiologiaTRController::class, 'editar'])->name('editar');
                Route::get('{id}', [AudiologiaTRController::class, 'mostrar'])->name('mostrar');
                Route::get('', [AudiologiaTRController::class, 'listado'])->name('listado');
            });
        });

        // ========== AUDIOLOGÍA - API ENDPOINTS (AJAX/JSON) ==========
        Route::prefix('api/clinica/audiologia')->name('api.audiologia.')->group(function () {

            // ===== DELLI 2026 =====
            Route::prefix('delli')->name('delli.')->group(function () {
                Route::get('/', [AudiologiaDELLIController::class, 'listar'])->name('listar');
                Route::post('guardar', [AudiologiaDELLIController::class, 'guardar'])->name('guardar');
                Route::get('{id}', [AudiologiaDELLIController::class, 'obtener'])->name('obtener');
                Route::put('{id}', [AudiologiaDELLIController::class, 'actualizar'])->name('actualizar');
                Route::delete('{id}', [AudiologiaDELLIController::class, 'eliminar'])->name('eliminar');
                Route::get('generar-folio', [AudiologiaDELLIController::class, 'generarFolio'])->name('generarfolio');
                Route::get('{id}/pdf', [AudiologiaDELLIController::class, 'exportarPDF'])->name('pdf');
            });

            // ===== EXAMEN_TR =====
            Route::prefix('tr')->name('tr.')->group(function () {
                Route::get('/', [AudiologiaTRController::class, 'listar'])->name('listar');
                Route::post('guardar', [AudiologiaTRController::class, 'guardar'])->name('guardar');
                Route::get('{id}', [AudiologiaTRController::class, 'obtener'])->name('obtener');
                Route::put('{id}', [AudiologiaTRController::class, 'actualizar'])->name('actualizar');
                Route::delete('{id}', [AudiologiaTRController::class, 'eliminar'])->name('eliminar');
                Route::get('{id}/pdf', [AudiologiaTRController::class, 'exportarPDF'])->name('pdf');
            });

            // ===== BÚSQUEDAS COMPARTIDAS =====
            Route::prefix('buscar')->name('buscar.')->group(function () {
                Route::post('paciente', [AudiologiaDELLIController::class, 'buscarPaciente'])->name('paciente');
                Route::get('historial/{cedula}', [AudiologiaDELLIController::class, 'historialPaciente'])->name('historial');
                Route::post('comparar-audiometrias', [AudiologiaDELLIController::class, 'compararAudiometrias'])->name('comparar');
            });
        });
        
        // MEDICINA / ENFERMERÍA (NUEVO)
        // RUTA PARA VER LA VISTA BLADE (Medicina.blade.php)
        Route::get('/clinica/medicina', [ValoracionMedicinaController::class, 'vista'])->name('clinica.medicina.index');

        // API PARA GUARDAR/ACTUALIZAR DATOS (JSON)
        Route::prefix('api/clinica/medicina')->name('medicina.')->group(function () {
            Route::get('/', [ValoracionMedicinaController::class, 'index'])->name('index');
            Route::get('{id}', [ValoracionMedicinaController::class, 'show'])->name('show');
            Route::post('/', [ValoracionMedicinaController::class, 'store'])->name('store');
            Route::put('{id}', [ValoracionMedicinaController::class, 'update'])->name('update');
            Route::delete('{id}', [ValoracionMedicinaController::class, 'destroy'])->name('destroy');
            Route::get('{id}/imprimir', [ValoracionMedicinaController::class, 'imprimir'])->name('imprimir');

            // NUEVAS RUTAS PARA MASTER FICHA OCUPACIONAL
            Route::get('pacientes/buscar', [ValoracionMedicinaController::class, 'buscarPacientes'])->name('buscar-pacientes');
            Route::post('ficha-completa', [ValoracionMedicinaController::class, 'guardarFichaCompleta'])->name('ficha-completa');
            Route::post('consultar-ia', [ValoracionMedicinaController::class, 'consultarIA'])->name('consultar-ia');
        });

        // CATÁLOGOS (dinámicos)
        Route::prefix('catalogo')->name('catalogo.')->group(function () {
            Route::get('factores-psicosociales', [CatalogoController::class, 'factoresPsicosociales'])->name('factores');
            Route::get('alimentos', [CatalogoController::class, 'alimentos'])->name('alimentos');
            Route::get('riesgos-ergonomicos', [CatalogoController::class, 'riesgosErgonomicos'])->name('riesgos');
        });

        // Vista para el catálogo de empresas cliente
        Route::view('/clinica/empresas', 'clinica-trabajo.EmpresasCliente')->name('clinica.empresas.index');

        // ========== TRIAGE CLINICA TRABAJO ==========
        Route::prefix('clinica/triage')->name('clinica.triage.')->group(function () {
            Route::get('/', [TriageClinicaTrabajoController::class, 'index'])->name('index');
            Route::get('{id}', [TriageClinicaTrabajoController::class, 'show'])->name('show');
            Route::post('/', [TriageClinicaTrabajoController::class, 'store'])->name('store');
            Route::put('{id}', [TriageClinicaTrabajoController::class, 'update'])->name('update');
            Route::delete('{id}', [TriageClinicaTrabajoController::class, 'destroy'])->name('destroy');
            Route::get('{id}/restaurar', [TriageClinicaTrabajoController::class, 'restore'])->name('restore');
            Route::delete('{id}/forzar-eliminacion', [TriageClinicaTrabajoController::class, 'forceDelete'])->name('forceDelete');
        });

        // ═════════════════════════════════════════════════════════════
        // BLOQUE 1: RUTAS GENERALES (sin datos clínicos sensibles)
        // Accesibles por cualquier usuario autenticado del tenant.
        // ═════════════════════════════════════════════════════════════

        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
        Route::post('/triage', [TriageController::class, 'store'])->name('triage.store');
        //Código para hacer el filtro de un paciente mediante un input //
        //Route::get('buscarPaciente',[PacienteController::class,'filtrar_paciente']);
        Route::get('/perfil-usuario', [ProfileController::class, 'obtenerPerfil']);
        //ACTUALIZA DATOS DEL PERFIL
        Route::post('/cambiar-password', [ProfileController::class, 'updatePassword']);
        Route::post('/usuarios/registro', UserRegisterController::class);
        Route::get('/usuarios', [UserController::class, 'index']);
        Route::delete('usuarios/{id}', [UserController::class, 'destroy']);
        Route::get('/dashboard', function () { return view('dashboard'); })->name('dashboard');
        //Código para hacer el filtro de un paciente mediante un input //
        //Route::get('buscarPaciente',[PacienteController::class,'filtrar_paciente']);
        //ACTUALIZA DATOS DEL PERFIL
        Route::put('/perfil-usuario', [ProfileController::class, 'actualizarPerfil']);
        //Actualizacion Medico Especialidad//
        Route::put('/medicos/{id}/especialidad', [MedicoController::class, 'actualizarEspecialidad']);
        // Ruta para procesar el formulario y guardar el registro en las tablas
        Route::get('/api/specialties', [SpecialtyController::class, 'list']);// Agenda: filtro por especialidad
        Route::get('pacientes/buscar', [PacienteController::class, 'filtrar_paciente'])->name('pacientes.filtrar_paciente');

        //para traer actualizar y eliminar medicos
        // Route::get('buscarMedico/{id}', [MedicoController::class, 'show']);
        // Route::put('actualizarMedico/{id}', [MedicoController::class, 'update']);
        // Route::delete('eliminarMedico/{id}', [MedicoController::class, 'destroy']);

        ///*** RUTAS PARA LAS APIS Y CONSUMO DE DATOS */
        // Vista principal (Blade)

            // Endpoints consumidos por el API Service
        Route::prefix('api')->group(function () {
            Route::get('/evaluaciones-ia', [EvaluacionesIAController::class, 'api'])->name('api.evaluaciones-ia.index');
            Route::get('/evaluaciones-ia-opciones', [EvaluacionesIAController::class, 'opcionesFiltros']);
            Route::get('/evaluaciones-ia/indicadores', [EvaluacionesIAController::class, 'indicadores'])->name('api.evaluaciones-ia.indicadores');
            Route::get('/evaluaciones-ia/{folio}', [EvaluacionesIAController::class, 'show'])->name('api.evaluaciones-ia.show');
        });

        //RUTA PARA ACTUALIZAR EL ESTADO DE CONSULTA
        Route::patch('/pacientes/{paciente}/estado-consulta', [ConsultaController::class, 'actualizarEstadoConsulta']);
        //RUTA PARA ACTUALIZAR EL ESTADO DE DERIVACION
        Route::put('/derivaciones/{id}/estado', [DerivacionController::class, 'actualizarEstado']);
        //Ruta para obtener estadisticas de las cartas de derivacion
        Route::get('/derivaciones/estadisticas', [DerivacionController::class, 'obtenerEstadisticas']);
        //RUTA QUE OBTIENE TODAS LAS DERIVACIONES
        Route::get('/derivaciones', [DerivacionController::class, 'index']);
        Route::get('medicoEstadistica', [MedicoController::class, 'obtenerEstadisticas']);
        Route::get('listaUbicaciones', [UbicacionController::class, 'listar']);// Agenda: filtro por ubicación/sucursal
        Route::post('/medicos', [MedicoController::class, 'store'])->name('medicos.store');
        Route::get('/medicos-horarios', [MedicoController::class, 'index']);
        //ruta que filtra los medicos locales de la tabla
        Route::get('buscarMedico', [MedicoController::class, 'filtrar_medico']);// Agenda: filtro por médico
        //metodo de buscara medicamento
        Route::prefix('cima')->group(function () {
            Route::get('/buscar', [CimaMedicamentoController::class, 'buscar']);
            Route::get('/{nregistro}', [CimaMedicamentoController::class, 'detalle']);
        });
        Route::resource('especialidades', SpecialtyController::class);
        // NOTA DE SEGURIDAD: se excluye 'show' del resource de pacientes porque
        // ese endpoint expone el expediente/datos clínicos del paciente. Se
        // redefine más abajo, dentro del bloque protegido con
        // can:acceso-medico-admin, para que 'asistente' no pueda consultarlo
        // directamente por URL/ID aunque no tenga el link en su menú.
        Route::resource('pacientes', PacienteController::class)->except(['show']);
        Route::get('medicamentos/resumen', [MedicamentoController::class, 'resumen']);
        // rutas nuevas de medicamentoa
        Route::resource('medicamentos', MedicamentoController::class);
        Route::resource('usuarios', UserController::class);

        //Ruta para ver el total de las consultas finalizadas el día de hoy
        Route::get('total-consultas-finalizadas', [TriageController::class, 'totalFinalizadasHoy']);

        // IMPORTANTE: estas rutas deben ir ANTES de Route::resource('consultaIA', ...)
        // y deben coincidir EXACTAMENTE con la URL que llama el frontend
        // (urlArchivoIA = route + '/consultaIA/archivo' en TranscripcionLive.vue).
        // Antes decía 'consulta-ia/archivo' (con guión), por eso el POST no
        // coincidía con esa ruta y caía en la ruta GET /consultaIA/{consultaIA}
        Route::post('consultaIA/archivo', [ConsultaIAController::class, 'subirArchivo'])->name('consultaIA.subirArchivo'); // IA: sube archivo de audio/documento a la consulta con IA
        Route::get('medicamentos/prediccion', [MedicamentoController::class, 'prediccion']);// chat de medicamento con IA
        Route::post('derivacionInteligente', [ConsultaIAController::class, 'derivacionInteligente'])->name('derivacionInteligente'); // IA: genera derivación con apoyo de IA
        Route::post('consultaIA/{consultaId}/derivar', [ConsultaIAController::class, 'guardarDerivacion'])
        ->name('consultaIA.guardarDerivacion'); // IA: guarda la derivación generada en Derivacion.vue

        Route::resource('medicos', MedicoController::class);
        Route::resource('ubicaciones', UbicacionController::class);// Agenda: CRUD de ubicaciones/sucursales
        Route::resource('movimientos',MovimientoInventarioController::class);
        Route::resource('triage', TriageController::class);
        // Route::get('dashboard/api/citas', [CitaController::class, 'getEventos']);//COMNTDAAAAA
        //Route::resource('dashboard/citas', CitaController::class);
        Route::get('dashboard/api/citas', [CitaController::class, 'getEventos']);// Agenda: eventos del calendario (usada por el calendario del dashboard, distinta de /api/citas)
        //Route::resource('consultas', ConsultaController::class)->except(['index']);
        Route::resource('citas', CitaController::class);// Agenda: CRUD de citas
        Route::post('/api/citas', [CitaController::class, 'store']);// Agenda: crear cita desde el calendario / lista de espera

        // Ruta para cambiar el estado de una consulta (ej. En proceso -> Finalizada)
        Route::patch('ActualizarEstadoConsulta/{id}', [ConsultaController::class, 'actualizarEstado']);
        Route::patch('/api/consultas/{id}/estado', [ConsultaController::class, 'actualizarEstado'])->name('consultas.estado.api');// Historial: cambiar estado de consulta tradicional

        //Rutas para la lista de espera ///
        // Dentro del grupo protegido por auth (mismo patrón que ya usas para 'citas')
        Route::resource('lista-espera', ListaEsperaController::class)
             ->parameters(['lista-espera' => 'listaEspera']);

        Route::patch('lista-espera/{listaEspera}/estado', [ListaEsperaController::class, 'actualizarEstado'])
            ->name('lista-espera.estado');

        //Ruta para mostrar el resumen de las tarjetas
        Route::get('Resumen-listaEspera-consultaFinalizadas', [ListaEsperaController::class, 'resumen']);

        //RUTAS PARA GENERAR EL TOKENS PARA LA VINCULACIÓN DE LOS DISPOSITIVOS //
         Route::get('dispositivos', [DispositivoController::class, 'index']);
        //Ruta para generar codigo de emparejamiento//
        Route::post('dispositivos/generar-codigo', [DispositivoController::class, 'generarCodigoEmparejamiento']);
        Route::delete('dispositivos/{id}', [DispositivoController::class, 'destroy']);
        Route::post('dispositivos/{id}/regenerar-token', [DispositivoController::class, 'regenerarToken']);
        Route::get('/dispositivos/verificar-codigo/{codigo}', [DispositivoController::class, 'verificarCodigo']);
        //AQUI TERMINAN LAS RUTAS PARA LA VINCULACION DE DISPOSITIVOS ///

        //RUTAS PARA CONFIGURAR LA IMPRESORA DEL KIOSCO//
        Route::get('/configuracion-impresora', [ConfiguracionImpresoraController::class, 'show']);
        Route::post('/configuracion-impresora', [ConfiguracionImpresoraController::class, 'update']);
        //AQUI TERMINA LAS RUTAS PARA LA CONFIGURACION DE LA IMPRESORA DEL KIOSCO//

        // Onboarding: marca el onboarding como completado (POST /onboarding/completar)
        Route::post('/onboarding/completar', [OnboardingController::class, 'completar'])->name('onboarding.completar');
       // Onboarding: vista del wizard de bienvenida (GET /onboarding)
       Route::get('conf-admin', function () { return view('Onboarding.index'); })->name('configuracion-sistema.conf-admin');
       // Onboarding: vista del wizard de bienvenida (GET /onboarding)
       Route::get('/onboarding', function () { return view('Onboarding.index'); })->name('onboarding.index');
       // Onboarding: Actualizar datos del correo electronico para envio de correos //
       Route::patch('actualizar-correo', [ConfiguracionEmpresaController::class, 'actualizarCorreo']);

       //Rutas para usar los servicios del AUTH de google o Microsoft
       // Verificar si ya hay una cuenta vinculada y el email
        Route::get('estatus-correo', [ConfiguracionCorreoController::class, 'estatus']);

        // Redirigir al usuario al proveedor de OAuth (ej. Google)
        Route::get('/auth/google/redirect', [ConfiguracionCorreoController::class, 'redirectToGoogle']);

        // Callback que responde Google tras la autorización exitosa
        Route::get('/auth/google/callback', [ConfiguracionCorreoController::class, 'handleGoogleCallback']);

        // Desconectar / limpiar los datos de correo de la fila existente
        Route::post('desconectar-correo', [ConfiguracionCorreoController::class, 'desconectar']);

        //Ruta para el consumo de las APIS ICD 11 International Classification of Diseasses 11th Revision//
        Route::get('/icd11/buscar', [Icd11Controller::class, 'buscar']);
        ////////////////////////////////////////////////////////////////////////////////////////////////////////

        //Ruta para cuando el triage se guarda directamente de la lista de espera //
        Route::post('/triage/vincular-consulta', [TriageController::class, 'vincularConsulta']);
        ///////////////////////////////////////////////////////////////////////////////////////

        // ─────────────────────────────────────────────────────────────
        // ÚNICA definición de GET /api/citas. Antes existían DOS rutas
        // GET /api/citas apuntando a controladores distintos
        // (getEventos y getCitas); Laravel resolvía la ambigüedad usando
        // la última definida, lo cual es frágil (cualquier reordenamiento
        // futuro del archivo puede cambiar en silencio qué método
        // responde). getCitas() es el que trae la estructura completa
        // (paciente, medico, especialidad anidados) que consumen
        // ConsultaClinica.vue y ConsultaInteligente.vue, así que es el
        // que se conserva aquí.
        // ─────────────────────────────────────────────────────────────
        Route::get('/api/citas', [CitaController::class, 'getCitas']);// Agenda: lista de citas con paciente/medico/especialidad (ConsultaClinica.vue, ConsultaInteligente.vue)
        Route::get('/api/dashboard/consultas-hoy', [DashboardController::class, 'consultasHoy']); // Dashboard SPA: consultas usadas y finalizadas hoy (Home.vue)
        //Resumen del dia Consultas finalizadas, Lista de espera, Consultas realizadas del día de hoy
        Route::get('resumen-consultas-finalizadas-pendientes', [DashboardController::class, 'resumenHoy']);
        // Agenda: actualizar datos del paciente
        // Cambias 'SubirArchivosControlador' por el que ya tengas
        Route::post('archivoClinico', [ArchivosClinicosController::class, 'archivoclinico']);
        //Código para hacer el filtro de un paciente mediante un input //
        Route::get('buscarPaciente',[PacienteController::class,'filtrar_paciente']);
        //Codigo para las vistas y que son usadas en el menú de adminlte"

        // ─────────────────────────────────────────────────────────────
        // ÚNICA definición de PATCH .../citas/{cita}/estado. Antes había
        // dos rutas casi idénticas (con y sin prefijo /api) apuntando al
        // mismo método actualizarEstado. Se deja solo la que realmente
        // usa el frontend: axios.patch('/api/citas/{id}/estado', ...)
        // en ConsultaInteligente.vue.
        // ─────────────────────────────────────────────────────────────
        Route::patch('/api/citas/{cita}/estado', [CitaController::class, 'actualizarEstado'])->name('citas.estado.api');// Agenda: cambiar estado de cita (usada por ConsultaInteligente.vue)

        Route::get('/triage', [TriageController::class, 'index']);
        // ← NUEVA, debe ir ANTES de /{id}
        Route::get('/triage/{pacienteId}/analizar-ia', [TriageController::class, 'analizarIA']);
        Route::get('/triage/{id}', [TriageController::class, 'show']);
        ///*** AQUI TERMINA LAS RUTAS DE LAS LAS APIS Y CONSUMO DE DATOS */
        // Ruta explícita para manejar la petición POST desde panelatencion.vue
        Route::post('/triage/guardar/{id?}', [TriageController::class, 'guardarTriageRapido'])->name('triage.guardarRapido');
        Route::put('/pacientes/{id}', [PacienteController::class, 'update'])->name('pacientes.update');


        // ═════════════════════════════════════════════════════════════
        // BLOQUE 2: DATOS CLÍNICOS SENSIBLES (protegido)
        // Expediente, historia clínica (NOM-004), notas PSOAPP, recetas,
        // archivos clínicos, diagnósticos y consultas.
        // Gate::acceso-medico-admin => solo 'medico' y 'admin'.
        // El rol 'asistente' NUNCA debe tener acceso a este bloque, ni
        // por vista ni por llamada directa a la API/URL.
        //
        // ANTES: estas rutas vivían sueltas dentro del grupo 'auth'
        // general (BLOQUE 1), sin ningún Gate — cualquier usuario
        // autenticado del tenant podía pedirlas directamente por
        // URL/ID sin pasar por el menú, aunque su rol no tuviera el
        // link visible. Esto se corrige agrupándolas aquí.
        // ═════════════════════════════════════════════════════════════
        Route::middleware(['can:acceso-medico-admin'])->group(function () {

            // Detalle / expediente del paciente (antes era pacientes.show,
            // parte del Route::resource('pacientes', ...) sin protección)
            Route::get('pacientes/{paciente}', [PacienteController::class, 'show'])->name('pacientes.show');
            //Ruta parametrizada para ver el detalle de un paciente en el expediente médico//
            Route::get('ExpedienteDetalle/{id}', [PacienteController::class, 'show'])
                ->name('ExpedienteDetalle');
            //Ruta para descargar o imprimir el pdf expediente del paciente//
            Route::get('Descargar-Expediente-pdf/{paciente}', [PacienteController::class, 'descargarExpedientePdf'])
                    ->name('pacientes.descargarExpedientePdf');

            //Ruta para el uso del Expediente Clinico ó Historia Clinica //
            Route::get('/expedienteClinico/{pacienteId}', [ExpedienteClinicoController::class, 'obtener']);
            Route::post('/expedienteClinico/{pacienteId}', [ExpedienteClinicoController::class, 'guardar']);

            Route::resource('consultas', ConsultaController::class);
            //Ruta para ver el historial de una consulta de una determinada fecha //
            Route::get('VerHistorialConsultas', [ConsultaController::class, 'historial']);
            Route::post('/consultaIA/{consultaId}/diagnostico', [ConsultaIAController::class, 'guardarDiagnostico']);

            // Listado y descarga de archivos clínicos para ArchivosClinicos.vue.
            // Deben ir antes del resource para no caer en la ruta GET
            // /consultaIA/{consultaIA} del resource.
            Route::get('consultaIA/archivos/{consultaId}', [ConsultaIAController::class, 'listarArchivos'])->name('consultaIA.listarArchivos'); // IA: lista archivos asociados a una consulta con IA
            Route::get('consultaIA/archivo/{id}/descargar', [ConsultaIAController::class, 'descargarArchivo'])->name('consultaIA.descargarArchivo'); // IA: descarga un archivo de la consulta con IA
            // Guarda la nota PSOAPP (borrador o final) y genera el PDF de
            // diagnóstico/receta. Igual que las de arriba, deben ir antes del
            // resource para que no las intercepte la ruta GET /consultaIA/{consultaIA}.
            Route::post('consultaIA/{consultaId}/psoapp', [ConsultaIAController::class, 'guardarPsoapp'])->name('consultaIA.guardarPsoapp'); // NUEVO // IA: guarda la nota PSOAPP generada/editada
            Route::get('consultaIA/{consultaId}/pdf/{tipo}', [ConsultaIAController::class, 'generarPdf'])->name('consultaIA.generarPdf'); // NUEVO // IA: genera PDF de diagnóstico/receta de la consulta con IA
            Route::get('consultaIA/{consultaId}/pdf/{tipo}/ver', [ConsultaIAController::class, 'verPdf'])->name('consultaIA.verPdf'); // IA: previsualiza el PDF (inline) en el modal de ExpedienteTabs.vue
            Route::post('consultaIA/{consultaId}/evaluacion', [ConsultaIAController::class, 'guardarEvaluacion'])->name('consultaIA.guardarEvaluacion'); // IA: edita diagnóstico/recomendación de la evaluación IA desde el historial (ExpedienteTabs.vue)
            // Historial clínico completo de un paciente (todas sus consultas +
            // transcripciones), usado por HistorialClinico.vue.
            Route::get('historialClinico', [ConsultaIAController::class, 'historialClinico'])->name('consultaIA.historialClinico'); // IA: historial clínico completo generado por el módulo de IA
            Route::post('consultaIA/{consultaId}/finalizar', [ConsultaIAController::class, 'finalizarConsulta'])->name('consultaIA.finalizarConsulta'); // IA: cierra la consulta y bloquea más mensajes
            Route::get('consultaIA/paciente/{pacienteId}/psoapp', [ConsultaIAController::class, 'notasPsoapp'])->name('consultaIA.notasPsoapp'); // IA: lista todas las notas PSOAPP de un paciente, para ExpedienteTabs.vue
            Route::resource('consultaIA', ConsultaIAController::class); // IA: CRUD principal del módulo de Consulta Inteligente (IA)

            Route::post('recetaInteligente', [ConsultaIAController::class, 'recetaInteligente']); // IA: genera receta con apoyo de IA
            Route::resource('recetas', RecetaController::class);
            Route::resource('receta-detalles', RecetaDetalleController::class);
            Route::post('consultaIA/{consultaId}/receta', [ConsultaIAController::class, 'guardarReceta']); // ← NUEVA: guarda la receta de RecetaInteligente.vu

            //RUTA PARA ACTUALIZAR TIPO Y ESTADO DE ARCHIVO
            Route::put('/archivos-clinicos/{id}', [ArchivosClinicosController::class, 'update']);
            Route::resource('archivoclinico', ArchivosClinicosController::class);
            //RUTA PARA REAUNUDAR LA CONSULTA CONSERVANDO LOS DIAGNOSTICOS DETECTADOS//
            Route::get('consultaIA/{consultaId}/sesion', [ConsultaIAController::class, 'obtenerHistorialSesion'])->name('consultaIA.obtenerHistorialSesion');

            //RUTAS RESOURCES O APIS PARA LOS CONTROLADORES CLINICA DEL TRABAJO//
            Route::resource('empresa-cliente', EmpresaClienteController::class);
            Route::resource('clinica-trabajo-pacientes', PacientesClinicaTrabajoController::class);
            Route::resource('clinica-trabajo-DatosLaborales', DatosLaboralClinicaTrabajoController::class);
            Route::get('clinica-trabajo-pacientes/{id}/restaurar', [PacientesClinicaTrabajoController::class, 'restore'])->name('clinica-trabajo-pacientes.restore');
            Route::delete('clinica-trabajo-pacientes/{id}/forzar-eliminacion', [PacientesClinicaTrabajoController::class, 'forceDelete'])->name('clinica-trabajo-pacientes.forceDelete');
            Route::get('clinica-trabajo-TotalPacientesyPendientes', [PacientesClinicaTrabajoController::class, 'TotalPacientesyPendientes'])->name('clinica-trabajo-TotalPacientesyPendientes');
            Route::get('ActualizarPaciente/{id?}', [PacientesClinicaTrabajoController::class, 'create'])->name('clinica-trabajo.RegistroPaciente');
            Route::get('ExpedienteDetalleClinicaTrabajo/{id}', [PacientesClinicaTrabajoController::class, 'show'])->name('ExpedienteDetalleClinicaTrabajo');
            Route::get('PacientesDetalleClinicaTrabajo/{id}', [PacientesClinicaTrabajoController::class, 'show'])->name('PacientesDetalleClinicaTrabajo');
            Route::resource('espirometria', ValoracionEspirometriaController::class)->parameters(['espirometria' => 'valoracion'])->except(['create', 'edit']);
            Route::post('espirometria-importar', [ValoracionEspirometriaController::class, 'importarArchivo'])->name('espirometria.importar');
            Route::get('espirometria-imprimir/{id}', [ValoracionEspirometriaController::class, 'imprimir'])->name('espirometria.imprimir');
            Route::post('espirometria-consultarIA', [ValoracionEspirometriaController::class, 'consultarIA'])->name('espirometria.consultarIA');
            Route::get('espirometria-borradores/lotes-pendientes', [EspirometriaBorradorController::class, 'lotesPendientes']);
            Route::resource('espirometria-borradores', EspirometriaBorradorController::class)->parameters(['espirometria-borradores' => 'borrador'])->except(['create', 'edit']);
            Route::post('espirometria-borradores/{borrador}/confirmar-expediente', [EspirometriaBorradorController::class, 'confirmarExpediente'])
                 ->name('espirometria-borradores.confirmar-expediente');
            Route::post('espirometria-borradores/{id}/dictamen', [EspirometriaBorradorController::class, 'dictamen']);
            Route::post('espirometria-borradores/{id}/confirmar-ia', [EspirometriaBorradorController::class, 'confirmarIA']);
            Route::resource('DelliAudiologia', AudiologiaDELLIController::class);
            Route::get('DelliAudiologia-imprimir/{id}', [AudiologiaDELLIController::class, 'imprimir'])->name('DelliAudiologia.imprimir');
            Route::post('DelliAudiologia-consultarIA', [AudiologiaDELLIController::class, 'consultarIA'])->name('DelliAudiologia.consultarIA');
            Route::resource('AudiologiaTrabajoAltoRiesgo', AudiologiaTRController::class);
            Route::get('AudiologiaTrabajoAltoRiesgo-imprimir/{id}', [AudiologiaTRController::class, 'imprimir'])->name('clinica.audiologia.tr.imprimir');
            Route::post('AudiologiaTrabajoAltoRiesgo-consultarIA', [AudiologiaTRController::class, 'consultarIA'])->name('clinica.audiologia.tr.consultarIA');
            Route::resource('ergonomia', ValoracionErgonomicaController::class)->except(['edit']);
            Route::get('ergonomia-imprimir/{id}', [ValoracionErgonomicaController::class, 'imprimir']);
            Route::post('ergonomia-consultarIA', [ValoracionErgonomicaController::class, 'consultarIA']);
            Route::resource('FichaMedicinaOcupacional', FichaOcupacionalController::class)->parameters(['FichaMedicinaOcupacional' => 'ficha'])->except(['destroy']);
            Route::get('FichaMedicinaOcupacional-imprimir/{id}', [FichaOcupacionalController::class, 'imprimir'])->name('FichaMedicinaOcupacional.imprimir');
            Route::post('FichaMedicinaOcupacional-consultarIA', [FichaOcupacionalController::class, 'consultarIA'])->name('FichaMedicinaOcupacional.consultarIA');
            Route::post('FichaMedicinaOcupacional-proponer', [FichaOcupacionalController::class, 'proponer']);
            Route::resource('Identidad-Visual', IdentidadVisualController::class)->except(['create']);
            Route::resource('Identidad-Manual', IdentidadManualController::class)->except(['create']);
            Route::resource('Firma-Medico', FirmaMedicoController::class)->except(['create']);
            Route::get('Identidad-Manual/{id}/logos/{archivo}', function ($id, $archivo) {
                $manual = \Illuminate\Support\Facades\DB::table('identidad_manuales')->where('id', $id)->first();
                abort_unless($manual, 404);

                $permitidos = json_decode($manual->logos_candidatos ?? '[]', true);
                abort_unless(in_array(basename($archivo), $permitidos, true), 404);

                $ruta = pathinfo($manual->ruta, PATHINFO_DIRNAME) . DIRECTORY_SEPARATOR
                    . pathinfo($manual->ruta, PATHINFO_FILENAME) . DIRECTORY_SEPARATOR . basename($archivo);
                abort_unless(is_file($ruta), 404);

                return response()->file($ruta);
            })->name('identidad-manual.logo-candidato');

            // =========================================================================
            // RUTAS PARA EL BUSCADOR INTELIGENTE DE PACIENTES (CLÍNICA DE TRABAJO)
            // =========================================================================
            Route::get('clinica-trabajo-buscador/pacientes', [BuscadorPacientesController::class, 'buscar'])->name('clinica-trabajo-buscador.pacientes');
            Route::get('clinica-trabajo-buscador/empresas', [BuscadorPacientesController::class, 'empresas'])->name('clinica-trabajo-buscador.empresas');
            Route::get('clinica-trabajo-buscador/paciente/{id}', [BuscadorPacientesController::class, 'pacienteDetalle'])->name('clinica-trabajo-buscador.paciente-detalle');
            Route::get('clinica-trabajo-buscador/paciente/{id}/evaluaciones', [BuscadorPacientesController::class, 'evaluacionesPaciente'])->name('clinica-trabajo-buscador.evaluaciones');
            Route::get('clinica-trabajo-buscador/evaluaciones-pendientes', [BuscadorPacientesController::class, 'evaluacionesPendientes'])->name('clinica-trabajo-buscador.pendientes');
            Route::get('clinica-trabajo-buscador/estadisticas', [BuscadorPacientesController::class, 'estadisticas'])->name('clinica-trabajo-buscador.estadisticas');

            //RUTAS PARA IMPORTAR DESDE UN ARCHIVO EXCEL LOS DATOS DE LOS PACIENTES Y EMPRESAS ASI COMO SUS PUESTOS//
            Route::post('ImportarExcelInformacionPacientes', [PacientesClinicaTrabajoController::class, 'importar']);
            Route::post('ImportarExcelInformacionEmpresas', [EmpresaClienteController::class, 'importar']);
            Route::post('ImportarExcelInformacionPuestoTrabajo', [EmpresaClienteController::class, 'importarPuestos']);
        });


        //**INICIA LAS RUTAS PARA LAS VISTAS DE ACUERDO AL ACESSO DE CADA USUARIO *//

        ///SECCION DE ACCESO A LAS VISTAS PARA ADMINISTRADOR - MEDICO - ASISTENTE ///
        // Route::middleware(['auth', 'can:acceso-general'])->group(function() {
        Route::middleware(['auth', 'can:acceso-general', 'onboarding.check'])->group(function() {// Se agrega el middleware onboarding.check para verificar si el onboarding está completado
            // Antes: closure que solo hacía "return view('pacientes.index')" sin datos.
            // Ahora: pasa por el controlador para inyectar totalPacientes / totalPendientes / pacientesPendientes.
            Route::get('ListaPacientes', [PacienteController::class, 'lista'])->name('pacientes.index');
             Route::get('PacienteNuevo/{id?}', [PacienteController::class, 'create'])
           ->name('pacientes.create');
            // NOTA DE SEGURIDAD: aquí existía una segunda ruta 'ExpedientePacientes'
            // (->name('pacientes.create')) que duplicaba, con otro nombre, la
            // ruta de vista de expediente definida abajo en el bloque
            // acceso-medico-admin. Al estar dentro de acceso-general, le daba
            // a 'asistente' acceso a la vista de expediente completo. Se
            // eliminó de aquí; la única definición válida vive en el bloque
            // médico-admin, más abajo.
        });

        ///SECCION DE ACCESO A LAS VISTAS PARA ADMINISTRADOR - MEDICO///
            // Route::middleware(['auth', 'can:acceso-medico-admin'])->group(function() {
            Route::middleware(['auth', 'can:acceso-medico-admin', 'onboarding.check'])->group(function() {//
            Route::get('/dashboard', function() { return view('dashboard'); })->name('dashboard');
            Route::get('Medicamentos', function() { return view('medicamentos.index'); })->name('medicamentos.index');
            Route::get('agregar-usuario',function(){ return view('configuracion-sistema.agregar-usuario');});
            Route::get('ExpedientePacientes', function() { return view('pacientes.expediente'); })->name('pacientes.expediente');
            // Ahora acepta un {id?} opcional: si viene, es el id de la consulta
            // a mostrar (usado por ExpedienteTabs.vue -> "Ver consulta completa").
            // Se dejó opcional para no romper otros lugares que ya enlazan a
            // esta ruta sin id.
            Route::get('HistorialConsulta/{id?}', function($id = null) { return view('consultas.consultaIndividual', compact('id')); })->name('consultas.consultaIndividual');
            Route::get('HistorialConsultas', function () {
                return view('historialconsultas.index');
            });
            Route::get('NuevaConsulta', [ConsultaController::class, 'create'])->name('consultas.create');
            //Route::get('NuevaConsulta', function () { return view('consultas.create'); })->name('consultas.create');
            Route::get('ConsultaInteligenteNueva', function() {
                return view('consultas.consulta_inteligente', ['paciente' => null]);
            })->name('consultas.consulta_inteligente.nueva'); // IA: vista de Consulta Inteligente sin paciente asociado (nueva)
            Route::get('MedicosAlta',function(){return view('medicos.altamedicos'); })->name('medicos.altamedicos');
            Route::get('HistorialRecetas',function(){ return view('recetas.historial-recetas');})->name('recetas.historial-recetas');
            Route::get('TRIAGES', function() { return view('atencion-medica.triage'); })->name('atencion-medica.triage');
            Route::get('EvaluacionIa', [EvaluacionesIAController::class, 'index'])->name('atencion-medica.evaluacion-ia');
            Route::get('ArchivosClinicos', function() { return view('atencion-medica.archivos-clinicos'); })->name('atencion-medica.archivos-clinicos');
            Route::get('Derivaciones', function() { return view('atencion-medica.derivaciones'); })->name('atencion-medica.derivaciones');
            Route::get('ListaConsultas', function () { return view('consultas.index'); })->name('consultas.index');
            Route::get('ConsultarEspecialidades',function(){ return view('specialties.index'); })->name('specialties.index');
            Route::get('RegistroMedico', function (){ return view('medicos.medicocreate'); })->name('medicos.medicocreate');
            Route::get('perfil',function(){ return view('configuracion-sistema.perfil'); })->name('configuracion-sistema.perfil');
            Route::get('identidad', function () { return view('configuracion-sistema.identidad'); })->name('configuracion-sistema.identidad');
            Route::get('cambiar-contraseña', function () { return view('configuracion-sistema.cambiar-contraseña'); })->name('configuracion-sistema.cambiar-contraseña');
            //NUEVAS RUTAS DE CONFIGURACION EMPRESA
            Route::get('/configuracion-empresa', [ConfiguracionEmpresaController::class, 'show']);
            Route::put('/configuracion-empresa/config-correo', [ConfiguracionEmpresaController::class, 'guardarConfigCorreo']);

            //RUTAS PARA LAS SESSIONES DE WAHA //
            Route::prefix('waha')->group(function () {
                Route::post('/iniciar', [WahaController::class, 'iniciarSesion']);
                Route::get('/qr', [WahaController::class, 'obtenerQr']);
                Route::get('/estatus', [WahaController::class, 'estatus']);
            });

            Route::get('Sucursales',function(){ return view('Ubicaciones.index'); })->name('Ubicaciones.index');
            Route::get('Agenda',function(){ return view('Citas.index'); })->name('Citas.index');
            Route::get('AgendarCitas',function(){ $datos = (new CitaController())->create(); return view('Citas.create',$datos); });
            Route::get('ExpedientePacientes/{id}', function ($id) {
                return view('pacientes.expediente');
            })->name('pacientes.expediente.detalle');
           Route::get('consultaNormal/{id}', [ConsultaController::class, 'create']);
            Route::get('ConsultaInteligente/{id}', function ($id) {
                $paciente = Paciente::findOrFail($id);
                return view('consultas.consulta_inteligente', compact('paciente'));
            })->name('consultas.consulta_inteligente'); // IA: vista de Consulta Inteligente para un paciente específico
            //Vista para agregar un dispositivo al kiosco//
              Route::get('agrega-dispositivo', function () { return view('Kiosco.dispositivo');})->name('agrega-dispositivo');
            //Vista para agregar la impresora que imprimira el Ticket//
            Route::get('agregar-impresora', function () { return view('Kiosco.impresora');})->name('agregar-impresora');
            //Vista para vincular correo electronico como parte de la configuracion Omboarding//
            Route::get('vincular-correo', function () { return view('configuracion-sistema.vincularCorreo');})->name('vincular-correo');
            Route::get('vinculacion-whatsapp', function () { return view('configuracion-sistema.VincularWhatsaap');})->name('vinculacion-whatsapp');
            
            //RUTA PARA LAS VISTAS DE CLINICA DEL TRABAJO//
            Route::get('FichaDelliAudiologia', function() { return view('clinica-trabajo.delli-index'); })->name('clinica-trabajo.delli-index');
            Route::get('FichaTrabajoAltoRiesgo', function() { return view('clinica-trabajo.tr-index'); })->name('clinica-trabajo.tr-index');
            Route::get('ficha-ocupacional', function() { return view('clinica-trabajo.Medicina'); })->name('clinica-trabajo.Medicina');
            Route::get('ficha-espirometria', function() { return view('clinica-trabajo.Espirometria'); })->name('clinica-trabajo.Espirometria');
            Route::get('espirometria-lote/{lote}', function ($lote) { return view('clinica-trabajo.EspirometriaLote', ['loteId' => $lote]);})->name('clinica-trabajo.EspirometriaLote');
            Route::get('ficha-espirometria/nueva', function() { return view('clinica-trabajo.Espirometria'); })->name('clinica-trabajo.Espirometria.create');
            Route::get('ficha-espirometria/{id}', function() { return view('clinica-trabajo.Espirometria'); })->name('clinica-trabajo.Espirometria.show');
            Route::get('RegistroEmpresas', function() { return view('clinica-trabajo.EmpresasCliente'); })->name('clinica-trabajo.EmpresasCliente');
            Route::get('RegistroPacientesClinicaTrabajo', function() { return view('clinica-trabajo.RegistroPaciente'); })->name('clinica-trabajo.RegistroPaciente');
            Route::get('ListaPacientesClinicaTrabajo', function() { return view('clinica-trabajo.ListaPaciente'); })->name('clinica-trabajo.ListaPaciente');
            Route::get('/clinica/psicologia/nueva', function () { return view('clinica-trabajo.Psicologia'); })->name('clinica.psicologia.create');
            Route::get('ExpedientePacientesClinicaTrabajo/{id}', function($id) { return view('clinica-trabajo.ExpedientePacientes'); })->name('clinica-trabajo.ExpedientePacientes');
            Route::get('ficha-ergonomia', function () { return view('clinica-trabajo.Ergonomia'); })->name('clinica.ergonomia.create');
            Route::get('ficha-nutricion', function () { return view('clinica-trabajo.Nutricion'); })->name('clinica.Nutricion');
            Route::get('ficha-psicologia', function () { return view('clinica-trabajo.Psicologia'); })->name('clinica.Psicologia');
            Route::get('buscador-pacientes-clinicaTrabajo', function () { return view('clinica-trabajo.BuscadorPacientes'); })->name('clinica-trabajo.BuscadorPacientes');

            //RUTA PARA ABRIR LAS VISTAS DESDE EL EXPEDIENTE MEDICO LABORAL//
            Route::get('FichaDelliAudiologia/{id}', function($id) { return view('clinica-trabajo.delli-index'); })->name('clinica-trabajo.delli-index');
            Route::get('FichaTrabajoAltoRiesgo/{id}', function($id) { return view('clinica-trabajo.tr-index'); })->name('clinica-trabajo.tr-index-id');
            Route::get('ficha-espirometria/{id}', function($id) { return view('clinica-trabajo.Espirometria'); })->name('clinica-trabajo.Espirometria');
            Route::get('ficha-ergonomia/{id}', function($id) { return view('clinica-trabajo.Ergonomia'); })->name('clinica-trabajo.Ergonomia');
            Route::get('ficha-nutricion/{id}', function($id) { return view('clinica-trabajo.Nutricion'); })->name('clinica-trabajo.Nutricion');
            Route::get('ficha-ocupacional/{id}', function($id) { return view('clinica-trabajo.Medicina'); })->name('clinica-trabajo.Medicina');
            Route::get('ficha-psicologia/{id}', function($id) { return view('clinica-trabajo.Psicologia'); })->name('clinica.Psicologia');
        });

});


Route::view('inicio', 'dashboard');

//Pruebas para las APIS DE IONIC///
Route::get('MedicoPerfil/{userId}', [MedicoController::class, 'getPerfilMedico']);

// Login: sin autenticación
Route::prefix('api/ionic')->group(function () {

    Route::post('/login', [AuthController::class, 'login']);

});



// Rutas protegidas: requieren token Sanctum
Route::prefix('api/ionic')
    ->middleware('auth:sanctum')
    ->group(function () {

        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/user', [AuthController::class, 'user']);
        Route::get('MedicoPerfil', [MedicoController::class, 'getPerfilMedico']);
        Route::get('MedicoConfiguracion', [MedicoController::class, 'getMedicoConfiguracion']);
        Route::get('ResumenCitasHoy', [CitaController::class, 'getDashboardStats']);
        Route::get('CitasDelDia', [CitaController::class, 'getCitasDelDia']);
        Route::get('ResumenCitas', [CitaController::class, 'getResumenCitas']);
        Route::get('ListaCitasHoyMañanaSemana', [CitaController::class, 'getListaCitas']);
        Route::get('CitasPorFecha', [CitaController::class, 'getCitasPorFecha']);
        Route::get('DetalleCita', [CitaController::class, 'getDetalleCita']);
        Route::get('HistorialCitas', [CitaController::class, 'getHistorialCitas']);
        Route::get('TotalCitasPorDiayMes', [CitaController::class, 'citasPorMes']);
        Route::get('notificacionesRecientes', [NotificacionController::class, 'index']);
        Route::post('notificaciones/{id}/leer', [NotificacionController::class, 'marcarLeida']);
        Route::post('actualizarCita/{id}/estado', [CitaController::class, 'actualizarEstadoCita']);
        Route::put('ActualizarContrasenia', [AuthController::class, 'updatePassword']);
    });


// Rutas protegidas del kiosco/TV: requieren token Sanctum del dispositivo
Route::prefix('api/kiosco')
    ->middleware('auth:sanctum')
    ->group(function () {
        Route::post('lista-espera/buscar-paciente', [ListaEsperaController::class, 'buscarParaKiosco'])
            ->middleware('throttle:30,1')
            ->name('lista-espera.buscar-kiosco');

        Route::post('lista-espera/registrar-desde-kiosco', [ListaEsperaController::class, 'registrarDesdeKiosco'])
            ->middleware('throttle:30,1')
            ->name('lista-espera.registrar-kiosco');

        Route::get('lista-espera-pantalla', [ListaEsperaController::class, 'pantalla'])
            ->middleware('throttle:30,1')
            ->name('lista-espera.pantalla');

        Route::post('/api/kiosco/imprimir-ticket', [ImpresionTicketController::class, 'imprimirTicket']);

        //RUTA TEMPORAL PARA VER COMO QUEDA EL DISEÑO DEL TICKET//
        Route::post('previsualizar-ticket', [ImpresionTicketController::class, 'previewTextoPlano']);


    });

//Ruta para la vista del Kiosco
Route::get('kiosco', function () { return view('Kiosco.Index'); })->name('Kiosco.index');
//Ruta para la TV del Kiosco//
Route::get('TVKiosco', function () { return view('Kiosco.kioscoTV'); })->name('Kiosco.kioscoTV');

// Pública, sin auth — la tablet/TV solo la usa una vez para emparejarse:
Route::post('api/kiosco/dispositivos/emparejar', [DispositivoController::class, 'emparejar'])
    ->middleware('throttle:5,1');

// Logo de la identidad visual. Público, porque también aparece en el inicio de sesión.
// ?icono=1 sirve el icono redondo del sistema. ?reporte=1 sirve el logo para reportes.
Route::get('identidad/logo', function () {
    $identidad = IdentidadVisual::actual();
    $ruta = request()->boolean('reporte') ? $identidad->logo_reporte : $identidad->logo_ruta;
    if (request()->boolean('icono') && $ruta) {
        $icono = preg_replace('/\.[a-z]+$/i', '.png', str_replace('logo_', 'icono_', $ruta));
        if (file_exists($icono)) $ruta = $icono;
    }
    abort_unless($ruta && file_exists($ruta), 404);
    return response()->file($ruta);
})->name('identidad.logo');

require __DIR__.'/auth.php';