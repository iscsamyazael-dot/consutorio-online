<template>
  <div class="buscador-pacientes-container">
    <!-- HEADER -->
    <div class="card shadow-sm mb-4">
      <div class="card-header bg-primary text-white">
        <h3 class="mb-0">
          <i class="fas fa-search mr-2"></i>
          Buscador Inteligente de Pacientes
        </h3>
        <p class="mb-0 mt-2 small opacity-75">
          Seleccione un paciente y el tipo de evaluación para iniciar la consulta
        </p>
      </div>
      <div class="card-body">
        <!-- FILTROS -->
        <div class="row mb-4">
          <!-- Filtro: Empresa -->
          <div class="col-md-4 mb-3">
            <label class="font-weight-bold d-block mb-1">
              <i class="fas fa-building mr-1"></i> Empresa
            </label>
            <select 
              v-model="filtroEmpresa" 
              class="form-control" 
              @change="buscarPacientes"
              :disabled="cargandoEmpresas"
            >
              <option value="">Todas las empresas</option>
              <option v-for="empresa in empresas" :key="empresa.id" :value="empresa.id">
                {{ empresa.razon_social }}
              </option>
            </select>
          </div>

          <!-- Filtro: Búsqueda libre -->
          <div class="col-md-5 mb-3">
            <label class="font-weight-bold d-block mb-1">
              <i class="fas fa-search mr-1"></i> Buscar por nombre o No. de Empleado
            </label>
            <div class="input-group">
              <div class="input-group-prepend">
                <span class="input-group-text"><i class="fas fa-search"></i></span>
              </div>
              <input 
                type="text" 
                v-model="busqueda" 
                class="form-control" 
                placeholder="Ej: Juan Pérez o EMP-2024-001"
                @input="debounceBuscar"
              />
            </div>
          </div>

          <!-- Botón: Limpiar -->
          <div class="col-md-3 mb-3 d-flex align-items-end">
            <button class="btn btn-secondary w-100" @click="limpiarFiltros" :disabled="cargando">
              <i class="fas fa-eraser mr-1"></i> Limpiar Filtros
            </button>
          </div>
        </div>

        <!-- SELECCIÓN DE TIPO DE EVALUACIÓN -->
        <div class="row mb-3">
          <div class="col-12">
            <label class="font-weight-bold d-block mb-2">
              <i class="fas fa-clipboard-list mr-1"></i> Tipo de Evaluación a Realizar:
            </label>
            <div class="row">
              <div class="col-md-2 col-sm-4 mb-2" v-for="tipo in tiposEvaluacion" :key="tipo.value">
                <button
                  class="btn w-100"
                  :class="tipoEvaluacion === tipo.value ? 'btn-success' : 'btn-outline-success'"
                  @click="tipoEvaluacion = tipo.value"
                  style="min-height: 60px; display: flex; flex-direction: column; align-items: center; justify-content: center;"
                >
                  <i :class="tipo.icono" style="font-size: 1.5rem; margin-bottom: 5px;"></i>
                  <small>{{ tipo.label }}</small>
                </button>
              </div>

              <div class="col-md-2 col-sm-4 mb-2">
                <button
                  type="button"
                  class="btn btn-outline-primary w-100"
                  style="min-height: 60px; display: flex; flex-direction: column; align-items: center; justify-content: center;"
                  :disabled="procesandoLote"
                  title="Sube hasta 50 reportes; cada uno queda como borrador para revisión"
                  @click="$refs.inputLoteEspirometria.click()"
                >
                  <i class="fas fa-layer-group" style="font-size: 1.5rem; margin-bottom: 5px;"></i>
                  <small>Múltiples Estudios Espirometría</small>
                </button>
                <input ref="inputLoteEspirometria" type="file" multiple accept=".pdf,.xls,.xlsx" hidden @change="iniciarLoteEspirometria" />
              </div>

              <div class="col-md-2 col-sm-4 mb-2">
                <button
                  type="button"
                  class="btn w-100"
                  :class="mostrarPendientes ? 'btn-warning' : 'btn-outline-warning'"
                  style="min-height: 60px; display: flex; flex-direction: column; align-items: center; justify-content: center;"
                  @click="abrirPendientes"
                >
                  <i class="fas fa-hourglass-half" style="font-size: 1.5rem; margin-bottom: 5px;"></i>
                  <small>Estudios Pendientes Espirometría ({{ totalPendientes }})</small>
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- LOTES PENDIENTES -->
    <!-- <lotes-pendientes-espirometria
      :lotes="lotesPendientes"
      :cargando="cargandoPendientes"
      class="mb-4"
      @abrir="abrirLote"
    /> -->

    <!-- RESULTADOS -->
    <div class="card shadow-sm">
      <div class="card-header bg-light d-flex justify-content-between align-items-center">
        <h5 class="mb-0">
          <i class="fas fa-users mr-2"></i>
          Pacientes Encontrados ({{ totalPacientes }})
        </h5>
        <div>
          <span v-if="cargando" class="badge badge-info mr-2">
            <i class="fas fa-spinner fa-spin mr-1"></i> Buscando...
          </span>
          <span v-if="totalPacientes > 0" class="badge badge-secondary">
            Página {{ paginaActual }} de {{ totalPaginas }}
          </span>
        </div>
      </div>
      
      <div class="card-body p-0">
        <!-- Estado: Cargando -->
        <div v-if="cargando && pacientes.length === 0" class="text-center p-5">
          <i class="fas fa-spinner fa-spin fa-3x text-primary mb-3"></i>
          <p class="text-muted">Buscando pacientes en la base de datos...</p>
        </div>

        <!-- Estado: Sin resultados -->
        <div v-else-if="!cargando && pacientes.length === 0" class="text-center p-5 text-muted">
          <i class="fas fa-user-slash fa-3x mb-3"></i>
          <p>No se encontraron pacientes con los filtros seleccionados.</p>
          <small>Intenta ampliar la búsqueda o seleccionar "Todas las empresas".</small>
        </div>

        <!-- Estado: Tabla de resultados -->
        <div v-else class="table-responsive">
          <table class="table table-hover mb-0 align-middle">
            <thead class="bg-light">
              <tr>
                <th class="p-3">Paciente</th>
                <th class="p-3">No. Empleado</th>
                <th class="p-3">Empresa</th>
                <th class="p-3">Puesto</th>
                <th class="p-3">Última Evaluación</th>
                <th class="p-3 text-center">Acción</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="paciente in pacientes" :key="paciente.id" class="border-bottom">
                <td class="p-3">
                  <strong class="d-block">{{ paciente.nombre || 'Sin nombre' }}</strong>
                  <small class="text-muted">{{ paciente.folio || 'N/A' }} • {{ paciente.edad || 'N/A' }} años</small>
                </td>
                <td class="p-3">
                  <span class="badge badge-secondary">{{ paciente.numero_empleado || 'N/A' }}</span>
                </td>
                <td class="p-3">
                  {{ paciente.empresa?.razon_social || 'Sin empresa' }}
                </td>
                <td class="p-3">
                  {{ paciente.puesto?.nombre || 'Sin puesto' }}
                </td>
                <td class="p-3">
                  <div v-if="paciente.evaluaciones && paciente.evaluaciones.length">
                    <div v-for="ev in paciente.evaluaciones" :key="ev.tipo + ev.fecha" class="mb-1">
                      <span class="badge" :class="getBadgeClass(ev.tipo)">{{ getEtiqueta(ev.tipo) }}</span>
                      <small class="text-muted ml-1">{{ formatearFecha(ev.fecha) }}</small>
                    </div>
                  </div>
                  <span v-else class="text-muted small">Sin evaluaciones previas</span>
                </td>
                <td class="p-3 text-center">
                  <button
                    class="btn btn-success btn-sm"
                    @click="iniciarEvaluacion(paciente)"
                    :disabled="!tipoEvaluacion"
                    :title="tipoEvaluacion ? 'Iniciar evaluación' : 'Seleccione un tipo de evaluación arriba'"
                  >
                    <i class="fas fa-play mr-1"></i>
                    Iniciar
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- PAGINACIÓN -->
        <div v-if="totalPaginas > 1" class="card-footer bg-light">
          <nav aria-label="Navegación de páginas">
            <ul class="pagination justify-content-center mb-0">
              <li class="page-item" :class="{ disabled: paginaActual === 1 }">
                <button class="page-link" @click="cambiarPagina(paginaActual - 1)">
                  <i class="fas fa-chevron-left"></i> Anterior
                </button>
              </li>
              
              <li 
                v-for="pagina in paginasVisibles" 
                :key="pagina"
                class="page-item"
                :class="{ active: pagina === paginaActual }"
              >
                <button class="page-link" @click="cambiarPagina(pagina)">
                  {{ pagina }}
                </button>
              </li>
              
              <li class="page-item" :class="{ disabled: paginaActual === totalPaginas }">
                <button class="page-link" @click="cambiarPagina(paginaActual + 1)">
                  Siguiente <i class="fas fa-chevron-right"></i>
                </button>
              </li>
            </ul>
          </nav>
          <div class="text-center mt-2">
            <small class="text-muted">
              Mostrando {{ (paginaActual - 1) * porPagina + 1 }} - {{ Math.min(paginaActual * porPagina, totalPacientes) }} de {{ totalPacientes }} pacientes
            </small>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import clinicaTrabajo from '@/services/ApiServiceClinicaTrabajo'
import Swal from 'sweetalert2'
import { abrirSplashAnillo, actualizarSplashAnillo, cerrarSplashAnillo } from '@/utils/splashAnillo'
import LotesPendientesEspirometria from './LotesPendientesEspirometria.vue'

export default {
  name: 'BuscadorPacientes',
  components: {
    LotesPendientesEspirometria,
  },
  data() {
    return {
      busqueda: '',
      filtroEmpresa: '',
      tipoEvaluacion: '',
      pacientes: [],
      empresas: [],
      cargando: false,
      cargandoEmpresas: false,
      procesandoLote: false,
      debounceTimer: null,
      
      // Paginación
      paginaActual: 1,
      porPagina: 20,
      totalPacientes: 0,
      mostrarPendientes: false,
      lotesPendientes: [],
      cargandoPendientes: false,
      
      tiposEvaluacion: [
        { value: 'nutricion', label: 'Nutrición', icono: 'fas fa-apple-alt', ruta: '/ficha-nutricion' },
        { value: 'ergonomia', label: 'Ergonomía', icono: 'fas fa-chair', ruta: '/ficha-ergonomia' },
        { value: 'psicologia', label: 'Psicología', icono: 'fas fa-brain', ruta: '/ficha-psicologia' },
        { value: 'audiologia_hc', label: 'Audio. Historia Clínica', icono: 'fas fa-file-medical', ruta: '/FichaDelliAudiologia' },
        { value: 'audiologia_ar', label: 'Audio. Alto Riesgo', icono: 'fas fa-exclamation-triangle', ruta: '/FichaTrabajoAltoRiesgo' },
        { value: 'espirometria', label: 'Espirometría', icono: 'fas fa-lungs', ruta: '/ficha-espirometria' },
        { value: 'ocupacional', label: 'Ocupacional', icono: 'fas fa-briefcase-medical', ruta: '/ficha-ocupacional' }
      ]
    }
  },
  computed: {
    totalPaginas() {
      return Math.ceil(this.totalPacientes / this.porPagina)
    },
    paginasVisibles() {
      const total = this.totalPaginas
      const actual = this.paginaActual
      const rango = 2
      
      let inicio = Math.max(1, actual - rango)
      let fin = Math.min(total, actual + rango)
      
      if (actual <= rango) {
        fin = Math.min(total, rango * 2 + 1)
      }
      if (actual + rango >= total) {
        inicio = Math.max(1, total - rango * 2)
      }
      
      const paginas = []
      for (let i = inicio; i <= fin; i++) {
        paginas.push(i)
      }
      return paginas
    },

    totalPendientes() {
      return this.lotesPendientes.reduce(
        (suma, lote) => suma + Number(lote.en_revision || 0) + Number(lote.errores || 0),
        0
      )
    },
    
  },
  methods: {
    debounceBuscar() {
      clearTimeout(this.debounceTimer)
      this.debounceTimer = setTimeout(() => {
        this.paginaActual = 1
        this.buscarPacientes()
      }, 500)
    },

    async buscarPacientes() {
      this.cargando = true
      try {
        const params = {
          busqueda: this.busqueda.trim(),
          empresa_id: this.filtroEmpresa || undefined,
          pagina: this.paginaActual,
          por_pagina: this.porPagina
        }

        const response = await clinicaTrabajo.get('/clinica-trabajo-buscador/pacientes', { params })
        
        if (response.data.success) {
          this.pacientes = response.data.data || []
          this.totalPacientes = response.data.total || 0
        }
      } catch (error) {
        console.error('Error buscando pacientes:', error)
        this.$toast?.error('Error al cargar los pacientes')
        this.pacientes = []
        this.totalPacientes = 0
      } finally {
        this.cargando = false
      }
    },

    async cargarEmpresas() {
      this.cargandoEmpresas = true
      try {
        const response = await clinicaTrabajo.get('/clinica-trabajo-buscador/empresas')
        
        if (response.data.success) {
          this.empresas = response.data.data || []
        }
      } catch (error) {
        console.error('Error cargando empresas:', error)
        this.empresas = []
      } finally {
        this.cargandoEmpresas = false
      }
    },

    cambiarPagina(pagina) {
      if (pagina >= 1 && pagina <= this.totalPaginas) {
        this.paginaActual = pagina
        this.buscarPacientes()
        window.scrollTo({ top: 0, behavior: 'smooth' })
      }
    },

    iniciarEvaluacion(paciente) {
      // 1. Validar que haya un tipo seleccionado
      if (!this.tipoEvaluacion) {
        alert('⚠️ Por favor, seleccione un tipo de evaluación antes de continuar.')
        return
      }

      // 2. Buscar la configuración del tipo seleccionado
      const tipo = this.tiposEvaluacion.find(t => t.value === this.tipoEvaluacion)
      if (!tipo) return

      // 3. Construir la URL de forma segura (asegura que empiece con /)
      const rutaBase = tipo.ruta.startsWith('/') ? tipo.ruta : `/${tipo.ruta}`
      const urlCompleta = `${rutaBase}/${paciente.id}`
      
      console.log('🚀 Redirigiendo a:', urlCompleta)
      
      // 4. Mostrar splash y redirigir
      Swal.fire({
        title: 'Abriendo evaluación',
        text: paciente.nombre || 'Paciente',
        allowOutsideClick: false,
        allowEscapeKey: false,
        showConfirmButton: false,
        didOpen: () => Swal.showLoading()
      })
      window.location.href = urlCompleta
    },

    limpiarFiltros() {
      this.busqueda = ''
      this.filtroEmpresa = ''
      this.tipoEvaluacion = ''
      this.paginaActual = 1
      this.pacientes = []
      this.totalPacientes = 0
      this.buscarPacientes()
    },

    abrirLote(loteId) {
      window.location.href = `/espirometria-lote/${loteId}`
    },

    async cargarPendientes() {
      this.cargandoPendientes = true
      try {
        const { data } = await clinicaTrabajo.get('/espirometria-borradores/lotes-pendientes')
        this.lotesPendientes = data.data || []
      } catch (error) {
        console.error('Error cargando estudios pendientes:', error)
        this.lotesPendientes = []
      } finally {
        this.cargandoPendientes = false
      }
    },

    abrirPendientes() {
      window.location.href = '/espirometria-lote/pendientes'
    },

    getBadgeClass(tipo) {
      const clases = {
        ocupacional: 'badge-primary',
        nutricion: 'badge-success',
        ergonomia: 'badge-info',
        psicologia: 'badge-warning',
        audiologia: 'badge-secondary',
        audiologia_hc: 'badge-dark',
        audiologia_ar: 'badge-danger',
        espirometria: 'badge-purple'
      }
      return clases[tipo] || 'badge-secondary'
    },

    formatearFecha(fecha) {
      if (!fecha) return '—'
      return new Date(fecha).toLocaleDateString('es-MX', { 
        year: 'numeric', 
        month: 'short', 
        day: 'numeric' 
      })
    },

    getEtiqueta(tipo) {
      const t = this.tiposEvaluacion.find(x => x.value === tipo)
      return t ? t.label : (tipo || 'Sin tipo')
    },

    generarLoteId() {
      if (window.crypto && window.crypto.randomUUID) return window.crypto.randomUUID()
      return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, c => {
        const r = Math.random() * 16 | 0
        return (c === 'x' ? r : (r & 0x3 | 0x8)).toString(16)
      })
    },

    async iniciarLoteEspirometria(event) {
      const archivos = Array.from(event.target.files || [])
      event.target.value = ''
      if (!archivos.length) return
      if (archivos.length > 50) {
        alert('Puedes subir hasta 50 reportes a la vez.')
        return
      }

      const loteId = this.generarLoteId()
      let siguiente = 0
      let hechos = 0
      const noGuardados = []   // archivos cuyo borrador no se pudo crear
      const sinDictamen = []   // archivos guardados pero sin dictamen de la IA
      const inicio = Date.now()
      this.procesandoLote = true

      abrirSplashAnillo({
        titulo: 'Leyendo reportes con IA',
        texto: 'reportes leídos',
        total: archivos.length
      })

      const trabajador = async () => {
        while (siguiente < archivos.length) {
          const archivo = archivos[siguiente++]
          const payload = { lote_id: loteId, archivo_nombre: archivo.name }

          try {
            const fd = new FormData()
            fd.append('archivo', archivo)
            const { data } = await clinicaTrabajo.post('/espirometria-importar', fd)
            if (data.success) {
              payload.datos_ia = data.data
            } else {
              payload.error_mensaje = data.message || 'No se pudo procesar el archivo'
            }
          } catch (error) {
            payload.error_mensaje = error.response?.data?.message || error.message
          }

          try {
            const { data: creado } = await clinicaTrabajo.post('/espirometria-borradores', payload)
            if (!payload.error_mensaje && creado.id) {
              try {
                await clinicaTrabajo.post(`/espirometria-borradores/${creado.id}/dictamen`)
              } catch (error) {
                sinDictamen.push(archivo.name)
              }
            }
          } catch (error) {
            noGuardados.push(`${archivo.name} (${error.response?.data?.message || error.message})`)
          }

          hechos++
          actualizarSplashAnillo(hechos, archivos.length)
        }
      }

      // 5 en paralelo, igual que la prueba de tiempos
      try {
        await Promise.all(Array.from({ length: 5 }, trabajador))
      } finally {
        this.procesandoLote = false
        await cerrarSplashAnillo(inicio)
      }

      const avisos = []
      if (noGuardados.length) {
        avisos.push(`No se guardaron ${noGuardados.length} archivo(s), vuelve a subirlos:\n- ${noGuardados.join('\n- ')}`)
      }
      if (sinDictamen.length) {
        avisos.push(`Sin dictamen de la IA (${sinDictamen.length}): se puede generar al revisarlos.\n- ${sinDictamen.join('\n- ')}`)
      }
      if (avisos.length) alert(avisos.join('\n\n'))

      window.location.href = `/espirometria-lote/${loteId}`
    },
    
  },
  mounted() {
    this.cargarEmpresas()
    this.buscarPacientes()
    this.cargarPendientes()
  }
}
</script>

<style scoped>
.buscador-pacientes-container {
  padding: 20px;
  background: #f4f6f9;
  min-height: 100vh;
}

.btn-group .btn {
  border-radius: 4px;
  font-weight: 500;
  transition: all 0.2s ease;
}

.btn-group .btn:hover {
  transform: translateY(-1px);
}

.table th {
  border-top: none;
  font-weight: 600;
  color: #495057;
  font-size: 0.875rem;
}

.table td {
  vertical-align: middle;
}

.badge {
  font-size: 0.75rem;
  padding: 0.35rem 0.65rem;
  font-weight: 600;
}

.badge-purple {
  background-color: var(--marca-accion);
  color: #fff;
}

.opacity-75 {
  opacity: 0.75;
}

.pagination .page-link {
  color: var(--marca-accion);
  border: 1px solid #dee2e6;
}

.pagination .page-item.active .page-link {
  background-color: var(--marca-accion);
  border-color: var(--marca-accion);
  color: white;
}

.pagination .page-item.disabled .page-link {
  color: #6c757d;
  background-color: #fff;
  border-color: #dee2e6;
}

</style>