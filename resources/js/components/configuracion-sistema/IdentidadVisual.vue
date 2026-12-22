<template>
  <div class="identidad-visual">
    <!-- Header de página -->
    <div class="page-header mb-4">
      <nav aria-label="breadcrumb" class="mb-2">
        <ol class="breadcrumb bg-transparent p-0 mb-0">
          <li class="breadcrumb-item"><router-link to="/configuracion">Configuración</router-link></li>
          <li class="breadcrumb-item active" aria-current="page">Identidad visual</li>
        </ol>
      </nav>
      <h1 class="page-title mb-1">Identidad visual</h1>
      <p class="text-muted mb-0">Colores, fuente y logo que usan la aplicación y los reportes.</p>
    </div>

    <!-- Identidad activa -->
    <div class="card shadow-sm mb-4">
      <div class="card-body p-4">
        <!-- Header de sección en su propia fila -->
        <div class="section-header d-flex justify-content-between align-items-center">
          <h5 class="card-title mb-0">
            <span class="status-dot"></span>
            Identidad activa
          </h5>
          <button class="btn btn-sm btn-outline-secondary" :disabled="cargando || !activa?.id" @click="editarPaleta">
            <i class="fas fa-palette mr-1"></i> Editar colores
          </button>
        </div>

        <div v-if="activa">
          <div v-if="!activa.id" class="alert alert-info small mb-4">
            Sin manual de identidad, la aplicación usa los colores originales. Sube un manual para personalizar colores y logos.
          </div>
          <!-- Paleta de colores -->
          <div class="row mb-4">
            <div v-for="c in coloresActiva" :key="c.nombre" 
                 class="col-lg-3 col-md-6 col-sm-6 mb-3">
              <div class="color-card">
                <div class="color-swatch" 
                     :style="{ background: c.valor }"
                     @click="copiarColor(c.valor)"
                     title="Click para copiar">
                </div>
                <div class="color-info">
                  <strong>{{ c.nombre }}</strong>
                  <small class="text-muted d-block">{{ c.valor }}</small>
                </div>
              </div>
            </div>
          </div>

          <!-- Colores por uso -->
          <div class="row mb-4">
            <div v-for="uso in usosColor" :key="uso.campo" class="col-lg-4 col-md-6 mb-3">
              <div class="uso-color-card">
                <div class="uso-color-banda" :style="{ background: uso.valor }">
                  <i :class="uso.icono"></i>
                </div>
                <div class="uso-color-info">
                  <strong>{{ uso.titulo }}</strong>
                  <small class="text-muted d-block mb-2">{{ uso.descripcion }}</small>
                  <span class="badge badge-clave">{{ uso.etiqueta }}</span>
                </div>
                <div class="uso-color-acciones d-flex justify-content-between align-items-center">
                  <button class="btn btn-outline-primary btn-sm" :disabled="cargando || !activa.id" @click="elegirColorUso(uso)">
                    <i class="fas fa-palette mr-1"></i> Cambiar color
                  </button>
                  <button v-if="uso.clave" class="btn btn-outline-danger btn-sm" :disabled="cargando || !activa.id" @click="guardarUso(uso, null)">
                    <i class="fas fa-times mr-1"></i> Quitar
                  </button>
                </div>
              </div>
            </div>
          </div>

          <!-- Tipografía y Logo -->
          <div class="row">
            <div class="col-lg-4 col-md-6 mb-3">
              <div class="info-card">
                <h6 class="section-title">Tipografía</h6>
                <p class="text-muted small mb-3">Fuente principal</p>
                <div class="font-preview mb-3" :style="{ fontFamily: activa.fuente }">
                  <h2 class="mb-1">{{ activa.fuente }}</h2>
                  <p class="text-muted mb-0">Aa Bb Cc Dd 123</p>
                </div>
                <span class="badge badge-ia">{{ origenTexto(activa.origen) }}</span>
              </div>
            </div>

            <div class="col-lg-4 col-md-6 mb-3">
              <div class="info-card">
                <h6 class="section-title">Logo del sistema</h6>
                <p class="text-muted small mb-2">Barra lateral y pantalla de identidad.</p>
                <div class="logo-preview">
                  <img v-if="activa.logo_ruta" :src="logoUrl" alt="Logo del sistema" class="logo-img">
                  <div v-else class="text-muted text-center py-4">
                    <i class="fas fa-image fa-2x mb-2"></i>
                    <p class="mb-0">Sin logo propio. Se usa el logo predeterminado.</p>
                  </div>
                </div>
                <div class="logo-actions mt-3">
                  <label class="btn btn-outline-primary btn-sm mb-0">
                    <i class="fas fa-upload mr-1"></i> Cambiar logo
                    <input type="file" accept="image/png,image/jpeg" hidden @change="subirLogo($event, 'logo')">
                  </label>
                  <button v-if="activa.logo_ruta" class="btn btn-outline-danger btn-sm ml-2"
                          :disabled="cargando || !activa.id" @click="quitarLogo('quitar_logo')">
                    <i class="fas fa-trash mr-1"></i> Quitar logo
                  </button>
                </div>
              </div>
            </div>

            <div class="col-lg-4 col-md-6 mb-3">
              <div class="info-card">
                <h6 class="section-title">Logo para reportes</h6>
                <p class="text-muted small mb-2">PDF de consultas y estudios.</p>
                <div class="logo-preview">
                  <img v-if="activa.logo_reporte_ruta" :src="logoReporteUrl" alt="Logo para reportes" class="logo-img">
                  <div v-else-if="activa.logo_ruta" class="text-muted text-center py-4">
                    <i class="fas fa-copy fa-2x mb-2"></i>
                    <p class="mb-0">Usa el logo del sistema.</p>
                  </div>
                  <div v-else class="text-muted text-center py-4">
                    <i class="fas fa-image fa-2x mb-2"></i>
                    <p class="mb-0">Sin logo. Se usa el logo predeterminado.</p>
                  </div>
                </div>
                <div class="logo-actions mt-3">
                  <label class="btn btn-outline-primary btn-sm mb-0">
                    <i class="fas fa-upload mr-1"></i> Cambiar logo
                    <input type="file" accept="image/png,image/jpeg" hidden @change="subirLogo($event, 'logo_reporte')">
                  </label>
                  <button v-if="activa.logo_reporte_ruta" class="btn btn-outline-danger btn-sm ml-2"
                          :disabled="cargando || !activa.id" @click="quitarLogo('quitar_logo_reporte')">
                    <i class="fas fa-trash mr-1"></i> Quitar logo
                  </button>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div v-else class="text-center py-5">
          <div class="spinner-border text-primary" role="status">
            <span class="sr-only">Cargando...</span>
          </div>
          <p class="text-muted mt-3">Cargando identidad...</p>
        </div>
      </div>
    </div>

    <!-- Manual de identidad -->
    <div class="card shadow-sm mb-4">
      <div class="card-body p-4">
        <div class="section-header d-flex justify-content-between align-items-center">
          <h5 class="card-title mb-0">
            <span class="status-dot"></span>
            Manual de identidad
          </h5>
        </div>
        <p class="text-muted mb-4">
          Sube el documento de tu marca para extraer estilos automáticamente.
        </p>

        <!-- Zona de upload -->
        <div class="upload-zone" :class="{ 'drag-over': dragOver, 'has-file': archivoSeleccionado }"
             @dragover.prevent="dragOver = true"
             @dragleave.prevent="dragOver = false"
             @drop.prevent="handleDrop">
          <div v-if="!archivoSeleccionado" class="upload-content">
            <i class="fas fa-cloud-upload-alt fa-3x mb-3"></i>
            <p class="mb-2"><strong>Arrastra y suelta tu archivo aquí</strong></p>
            <p class="text-muted small mb-3">Formato soportado: PDF (Máx 10MB)</p>
            <label class="btn btn-primary btn-sm mb-0">
              <i class="fas fa-folder-open mr-1"></i> Seleccionar archivo
              <input type="file" accept="application/pdf" 
                     ref="archivoManual" hidden @change="handleFileSelect">
            </label>
          </div>
          <div v-else class="upload-content file-selected">
            <i class="fas fa-file-pdf fa-3x mb-3"></i>
            <p class="mb-1"><strong>{{ archivoSeleccionado.name }}</strong></p>
            <p class="text-muted small mb-3">{{ formatFileSize(archivoSeleccionado.size) }}</p>
            <button class="btn btn-outline-danger btn-sm" @click.stop="archivoSeleccionado = null">
              <i class="fas fa-times mr-1"></i> Quitar archivo
            </button>
          </div>
        </div>

        <!-- Botón analizar -->
        <div class="mt-4 text-center">
          <button class="btn btn-primary btn-lg px-5" :disabled="cargando || !archivoSeleccionado" @click="analizarManual">
            <span v-if="cargando">
              <span class="spinner-border spinner-border-sm mr-2"></span>
              Analizando...
            </span>
            <span v-else>
              <i class="fas fa-magic mr-2"></i> Analizar manual
            </span>
          </button>
        </div>

        <!-- Advertencias -->
        <div v-if="advertencias.length" class="alert alert-warning mt-4 mb-0">
          <h6 class="alert-heading"><i class="fas fa-exclamation-triangle mr-2"></i>Advertencias</h6>
          <ul class="mb-0 pl-3">
            <li v-for="(a, i) in advertencias" :key="i">{{ a }}</li>
          </ul>
        </div>

        <!-- Error -->
        <div v-if="errorManual" class="alert alert-danger mt-4 mb-0">
          <i class="fas fa-exclamation-circle mr-2"></i>{{ errorManual }}
        </div>

        <!-- Logos encontrados en el manual -->
        <div v-if="logos.length" class="logo-desde-manual mt-4">
          <h6 class="section-title">Logos encontrados en el manual</h6>
          <p class="text-muted small mb-3">
            Elige el logo para la aplicación, para los reportes o para ambos.
          </p>
          <div class="logos-grid">
            <div v-for="nombre in logos" :key="nombre" class="logo-opcion" @click="elegirLogo(nombre)">
              <img :src="urlLogo(nombre)" :alt="nombre">
            </div>
          </div>
        </div>
        <div v-else-if="manualId && !cargando" class="alert alert-info mt-4 mb-0">
          No se encontraron logos en este manual. Puedes subir el logo a mano en la sección de arriba.
        </div>
      </div>
    </div>

    <!-- Propuestas -->
    <div v-if="propuestas.length" class="card shadow-sm">
      <div class="card-body p-4">
        <h5 class="card-title mb-4">Propuestas de identidad</h5>
        <div class="row">
          <div v-for="p in propuestas" :key="p.id" class="col-md-4 mb-4">
            <div class="propuesta-card" :class="{ 'propuesta-aplicada': p.estado === 'aplicada' }">
              <div class="propuesta-header">
                <h6 class="mb-0">{{ p.propuesta.nombre }}</h6>
                <span v-if="p.propuesta.aproximado" class="badge badge-warning">Aproximado</span>
              </div>

              <div class="propuesta-colores">
                <div v-for="(hex, clave) in p.propuesta.colores" :key="clave" 
                     class="propuesta-color" :title="clave + ' ' + hex">
                  <div class="propuesta-swatch" :style="{ background: hex }"></div>
                  <small>{{ clave }}</small>
                </div>
              </div>

              <div class="propuesta-info">
                <p class="mb-1"><strong>Fuente:</strong> {{ p.propuesta.fuente }}</p>
                <p class="text-muted small mb-0">{{ p.propuesta.descripcion }}</p>
              </div>

              <div class="propuesta-actions">
                <button class="btn btn-success btn-block"
                        :disabled="cargando || p.estado !== 'pendiente'"
                        @click="aplicarPropuesta(p)">
                  <i class="fas fa-check mr-1"></i>
                  {{ p.estado === 'pendiente' ? 'Aplicar esta' : (p.estado === 'aplicada' ? 'Aplicada' : 'Descartada') }}
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import ApiService from '../../services/ApiService.js'
const MAX_PALETA = 12

const hslAHex = (h, s, l) => {
  const a = (s / 100) * Math.min(l / 100, 1 - l / 100)
  const canal = (n) => {
    const k = (n + h / 30) % 12
    const c = l / 100 - a * Math.max(-1, Math.min(k - 3, 9 - k, 1))
    return Math.round(255 * c).toString(16).padStart(2, '0')
  }
  return `#${canal(0)}${canal(8)}${canal(4)}`.toUpperCase()
}

const TONOS_PALETA = [95, 85, 75, 65, 55, 45, 35, 22].map(l =>
  [0, 30, 60, 90, 120, 150, 180, 210, 240, 270, 300, 330]
    .map(h => hslAHex(h, 85, l))
    .concat(hslAHex(0, 0, l))
)

export default {
  data() {
    return {
      cargando: false,
      activa: null,
      propuestas: [],
      manualId: null,
      advertencias: [],
      errorManual: '',
      archivoSeleccionado: null,
      dragOver: false,
      logos: [],
      baseUrl: document.querySelector('meta[name="base-url"]')?.getAttribute('content') || '',
    }
  },

  computed: {
    coloresActiva() {
      return (this.activa?.paleta ?? []).map(hex => ({ nombre: this.nombreColor(hex), valor: hex }))
    },
    logoUrl() {
      return `${this.baseUrl.replace(/\/?$/, '/')}identidad/logo?v=${this.activa?.updated_at ?? Date.now()}`
    },
    logoReporteUrl() {
      return `${this.baseUrl.replace(/\/?$/, '/')}identidad/logo?reporte=1&v=${this.activa?.updated_at ?? Date.now()}`
    },
    usosColor() {
      const a = this.activa
      if (!a) return []
      return [
        { campo: 'color_interfaz_clave', clave: a.color_interfaz_clave, titulo: 'Interfaz y sistema', descripcion: 'Botones, barra lateral y acentos de la aplicación.', icono: 'fas fa-desktop' },
        { campo: 'color_encabezado_clave', clave: a.color_encabezado_clave, titulo: 'Encabezado de reportes', descripcion: 'Franja superior de los PDF.', icono: 'fas fa-heading' },
        { campo: 'color_pie_clave', clave: a.color_pie_clave, titulo: 'Pie de página de reportes', descripcion: 'Franja inferior de los PDF.', icono: 'fas fa-stream' },
      ].map(uso => {
        const valor = this.hexDeClave(uso.clave)
        return { ...uso, valor, etiqueta: this.nombreColor(valor) }
      })
    },
  },

  async created() {
    this.cargarIdentidad()
    this.cargarUltimoManual()
  },

  methods: {
    async cargarIdentidad() {
      try {
        const { data } = await ApiService.get('Identidad-Visual')
        this.activa = data.activa
      } catch (e) {
        console.error('Error al cargar la identidad', e)
      }
    },

    async cargarUltimoManual() {
      try {
        const { data } = await ApiService.get('Identidad-Manual')
        const ultimo = data.data?.[0]
        if (!ultimo) return
        const { data: detalle } = await ApiService.get(`Identidad-Manual/${ultimo.id}`)
        if (detalle.manual?.logos_candidatos?.length && (!this.activa?.logo_ruta || !this.activa?.logo_reporte_ruta)) {
          this.manualId = detalle.manual.id
          this.logos = detalle.manual.logos_candidatos
        }
      } catch (e) {
        console.error('Error al cargar el manual', e)
      }
    },

    origenTexto(origen) {
      return { paleta: 'Paleta manual', ia_manual: 'Desde manual (IA)', manual: 'Manual' }[origen] ?? origen
    },

    formatFileSize(bytes) {
      if (bytes === 0) return '0 Bytes'
      const k = 1024
      const sizes = ['Bytes', 'KB', 'MB', 'GB']
      const i = Math.floor(Math.log(bytes) / Math.log(k))
      return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i]
    },

    handleFileSelect(event) {
      this.archivoSeleccionado = event.target.files[0] || null
    },

    handleDrop(event) {
      this.dragOver = false
      const file = event.dataTransfer.files[0]
      if (file && file.type === 'application/pdf') {
        this.archivoSeleccionado = file
        if (this.$refs.archivoManual) {
          const dataTransfer = new DataTransfer()
          dataTransfer.items.add(file)
          this.$refs.archivoManual.files = dataTransfer.files
        }
      }
    },

    mostrarResultadoManual(data) {
      this.manualId = data.manual?.id ?? null
      this.propuestas = data.propuestas ?? []
      this.advertencias = data.manual?.advertencias ?? []
      this.logos = data.manual?.logos_candidatos ?? []
      if (data.success === false) {
        this.errorManual = data.message || 'No se pudo analizar el manual.'
      }
    },

    async analizarManual() {
      if (!this.archivoSeleccionado) {
        Swal.fire({ 
          icon: 'warning', 
          title: 'Falta el archivo', 
          text: 'Selecciona el PDF del manual.', 
          confirmButtonColor: 'var(--marca-accion)' 
        })
        return
      }

      const fd = new FormData()
      fd.append('manual', this.archivoSeleccionado)

      this.cargando = true
      this.errorManual = ''
      this.advertencias = []
      this.propuestas = []
      this.logos = []
      try {
        const { data } = await ApiService.post('Identidad-Manual', fd)
        this.mostrarResultadoManual(data)
      } catch (e) {
        if (e.response?.data?.manual) {
          this.mostrarResultadoManual(e.response.data)
        } else {
          this.errorManual = e.response?.data?.errors?.manual?.[0] || e.response?.data?.message || 'No se pudo analizar el manual.'
        }
      } finally {
        this.cargando = false
      }
    },

    async aplicarPropuesta(p) {
      const confirmacion = await Swal.fire({
        icon: 'question',
        title: '¿Aplicar esta identidad?',
        text: 'Se usará en toda la aplicación y en los reportes nuevos.',
        showCancelButton: true,
        confirmButtonText: 'Sí, aplicar',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: 'var(--marca-accion)',
        cancelButtonColor: '#64748b',
        reverseButtons: true,
      })
      if (!confirmacion.isConfirmed) return

      this.cargando = true
      try {
        const { data } = await ApiService.put(`Identidad-Manual/${this.manualId}`, { propuesta_id: p.id })
        this.activa = data.activa
        this.propuestas = []
        this.advertencias = []
        Swal.fire({ 
          icon: 'success', 
          title: 'Identidad aplicada', 
          confirmButtonColor: 'var(--marca-accion)' 
        }).then(() => window.location.reload())
      } catch (e) {
        Swal.fire({ 
          icon: 'error', 
          title: 'Error', 
          text: e.response?.data?.message || 'No se pudo aplicar la propuesta.', 
          confirmButtonColor: 'var(--marca-accion)' 
        })
      } finally {
        this.cargando = false
      }
    },

    async subirLogo(evento, campo = 'logo') {
      const archivo = evento.target.files[0]
      if (!archivo) return
      if (this.sinIdentidadGuardada()) {
        evento.target.value = ''
        return
      }

      const fd = new FormData()
      fd.append(campo, archivo)
      fd.append('_method', 'PUT')
      await this.guardarIdentidad(fd, campo === 'logo' ? 'Logo actualizado.' : 'Logo de reportes actualizado.')
      evento.target.value = ''
    },

    async quitarLogo(campo = 'quitar_logo') {
      if (this.sinIdentidadGuardada()) return
      const fd = new FormData()
      fd.append(campo, '1')
      fd.append('_method', 'PUT')
      await this.guardarIdentidad(fd, campo === 'quitar_logo' ? 'Logo quitado.' : 'Logo de reportes quitado.')
    },

    async guardarIdentidad(fd, mensaje) {
      this.cargando = true
      try {
        const { data } = await ApiService.post(`Identidad-Visual/${this.activa.id}`, fd)
        this.activa = data.data
        Swal.fire({ 
          icon: 'success', 
          title: mensaje, 
          timer: 1500, 
          showConfirmButton: false 
        }).then(() => window.location.reload())
      } catch (e) {
        Swal.fire({ 
          icon: 'error', 
          title: 'Error', 
          text: e.response?.data?.message || 'No se pudo guardar.', 
          confirmButtonColor: 'var(--marca-accion)' 
        })
      } finally {
        this.cargando = false
      }
    },

    urlLogo(nombre) {
      return `${this.baseUrl.replace(/\/?$/, '/')}Identidad-Manual/${this.manualId}/logos/${nombre}`
    },

    async elegirLogo(nombre) {
      const { isConfirmed, value: destino } = await Swal.fire({
        title: 'Usar este logo',
        imageUrl: this.urlLogo(nombre),
        imageWidth: 180,
        imageAlt: 'Logo elegido',
        html: `
          <div class="logo-destinos">
            <button type="button" class="logo-destino" data-destino="aplicacion">
              <i class="fas fa-desktop"></i>
              <strong>Aplicación</strong>
              <small>Barra lateral y pantalla de identidad</small>
            </button>
            <button type="button" class="logo-destino" data-destino="reporte">
              <i class="fas fa-file-pdf"></i>
              <strong>Reportes</strong>
              <small>PDF de consultas y estudios</small>
            </button>
            <button type="button" class="logo-destino activo" data-destino="ambos">
              <i class="fas fa-layer-group"></i>
              <strong>Ambos</strong>
              <small>Aplicación y reportes</small>
            </button>
          </div>`,
        width: 560,
        showCancelButton: true,
        confirmButtonText: 'Usar logo',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: 'var(--marca-accion)',
        cancelButtonColor: '#64748b',
        reverseButtons: true,
        didOpen: (popup) => {
          const opciones = popup.querySelectorAll('.logo-destino')
          opciones.forEach((boton) => {
            boton.addEventListener('click', () => {
              opciones.forEach((b) => b.classList.toggle('activo', b === boton))
              popup.dataset.destino = boton.dataset.destino
            })
          })
          popup.dataset.destino = 'ambos'
        },
        preConfirm: () => document.querySelector('.swal2-popup')?.dataset.destino ?? 'ambos',
      })
      if (!isConfirmed || !destino) return

      const payload = {}
      if (destino !== 'reporte') payload.logo_candidato = nombre
      if (destino !== 'aplicacion') payload.logo_reporte_candidato = nombre

      this.cargando = true
      try {
        await ApiService.put(`Identidad-Manual/${this.manualId}`, payload)
        Swal.fire({ icon: 'success', title: 'Logo aplicado', timer: 1500, showConfirmButton: false })
          .then(() => window.location.reload())
      } catch (e) {
        Swal.fire({
          icon: 'error',
          title: 'Error',
          text: e.response?.data?.message || 'No se pudo aplicar el logo.',
          confirmButtonColor: 'var(--marca-accion)',
        })
      } finally {
        this.cargando = false
      }
    },

    sinIdentidadGuardada() {
      if (this.activa?.id) return false
      Swal.fire({
        icon: 'info',
        title: 'Sin identidad guardada',
        text: 'Sube un manual de identidad para personalizar colores y logos.',
        confirmButtonColor: 'var(--marca-accion)',
      })
      return true
    },

    hexDeClave(valor) {
      const a = this.activa
      if (!valor) return a.color_primario
      if (/^#[0-9A-Fa-f]{6}$/.test(valor)) return valor.toUpperCase()
      return a[`color_${valor}`] || a.color_primario
    },

    nombreColor(hex) {
      const a = this.activa
      const base = [
        ['Primario', a.color_primario],
        ['Secundario', a.color_secundario],
        ['Texto', a.color_texto],
        ['Acento', a.color_acento],
      ]
      const coincide = base.find(([, v]) => v && v.toUpperCase() === hex.toUpperCase())
      return coincide ? coincide[0] : hex.toUpperCase()
    },

    contrasteConBlanco(hex) {
      const canales = [1, 3, 5].map(i => parseInt(hex.substr(i, 2), 16) / 255)
      const [r, g, b] = canales.map(v => (v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4)))
      const luminancia = 0.2126 * r + 0.7152 * g + 0.0722 * b
      return 1.05 / (luminancia + 0.05)
    },

    async guardarIdentidadPartial(payload, mensaje) {
      this.cargando = true
      try {
        await ApiService.put(`Identidad-Visual/${this.activa.id}`, payload)
        Swal.fire({ icon: 'success', title: mensaje, timer: 1500, showConfirmButton: false })
          .then(() => window.location.reload())
      } catch (e) {
        const errores = Object.values(e.response?.data?.errors ?? {})[0]
        Swal.fire({
          icon: 'error',
          title: 'Error',
          text: e.response?.data?.message || errores?.[0] || 'No se pudo guardar.',
          confirmButtonColor: 'var(--marca-accion)',
        })
      } finally {
        this.cargando = false
      }
    },

    guardarUso(uso, valor) {
      return this.guardarIdentidadPartial({ [uso.campo]: valor }, 'Color actualizado')
    },

    async elegirColorUso(uso) {
      if (this.sinIdentidadGuardada()) return
      let elegido = uso.valor.toUpperCase()
      const celdas = this.activa.paleta.map(hex => hex.toUpperCase())
      const html = `
        <div class="paleta-grid">${celdas.map(hex => `
          <button type="button" class="paleta-celda${hex === elegido ? ' activo' : ''}" data-hex="${hex}" style="background:${hex}" title="${hex}"></button>`).join('')}
        </div>
        <p id="paleta-aviso" class="paleta-aviso"></p>`

      const { isConfirmed, value } = await Swal.fire({
        title: `Color para ${uso.titulo.toLowerCase()}`,
        html,
        width: 560,
        showCancelButton: true,
        confirmButtonText: 'Usar color',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: 'var(--marca-accion)',
        cancelButtonColor: '#64748b',
        reverseButtons: true,
        didOpen: (popup) => {
          const avisar = (hex) => {
            popup.querySelector('#paleta-aviso').textContent = this.contrasteConBlanco(hex) < 3
              ? 'Poco contraste con el texto blanco de la franja; podría no leerse.'
              : ''
          }
          avisar(elegido)
          popup.querySelectorAll('.paleta-celda').forEach((celda) => {
            celda.addEventListener('click', () => {
              popup.querySelectorAll('.paleta-celda').forEach(c => c.classList.toggle('activo', c === celda))
              elegido = celda.dataset.hex
              avisar(elegido)
            })
          })
        },
        preConfirm: () => elegido,
      })
      if (!isConfirmed || !value || value === uso.valor.toUpperCase()) return
      this.guardarUso(uso, value)
    },

    async editarPaleta() {
      if (this.sinIdentidadGuardada()) return
      const primario = this.activa.color_primario.toUpperCase()
      let lista = this.activa.paleta.map(hex => hex.toUpperCase())
      let seleccion = primario

      const tonos = TONOS_PALETA
        .map(fila => `<div class="paleta-fila">${fila.map(hex => `<button type="button" class="paleta-tono" data-hex="${hex}" style="background:${hex}" title="${hex}"></button>`).join('')}</div>`)
        .join('')

      const pintarLista = (popup) => {
        popup.querySelector('.paleta-lista').innerHTML = lista.map(hex => `
          <div class="paleta-item">
            <span class="paleta-celda" style="background:${hex}"></span>
            <small>${hex}</small>
            ${hex === primario
              ? '<span class="badge badge-clave">Primario</span>'
              : `<button type="button" class="btn btn-sm btn-link text-danger p-0" data-quitar="${hex}" title="Quitar de la lista"><i class="fas fa-times"></i></button>`}
          </div>`).join('')
        popup.querySelector('.paleta-contador').textContent = `${lista.length} de ${MAX_PALETA} colores`
      }

      const pintarSeleccion = (popup) => {
        popup.querySelector('#paleta-vista').style.background = seleccion
        popup.querySelector('#paleta-hex').value = seleccion
        popup.querySelectorAll('.paleta-tono').forEach(t => t.classList.toggle('activo', t.dataset.hex === seleccion))
        popup.querySelector('#paleta-aviso').textContent = this.contrasteConBlanco(seleccion) < 3
          ? 'Poco contraste con el texto blanco de las franjas; podría no leerse.'
          : ''
      }

      const { isConfirmed, value } = await Swal.fire({
        title: 'Editar paleta',
        width: 680,
        html: `
          <div class="paleta-lista"></div>
          <p class="paleta-contador text-muted small mt-2 mb-3"></p>
          <p class="paleta-titulo">Elige un color y agrégalo a la lista</p>
          <div class="paleta-tonos">${tonos}</div>
          <div class="paleta-agregar">
            <span id="paleta-vista" class="paleta-vista"></span>
            <input type="text" id="paleta-hex" class="swal2-input" maxlength="7">
            <button type="button" id="paleta-agregar" class="btn btn-primary btn-sm">Agregar a la lista</button>
          </div>
          <p id="paleta-aviso" class="paleta-aviso"></p>`,
        showCancelButton: true,
        confirmButtonText: 'Guardar paleta',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: 'var(--marca-accion)',
        cancelButtonColor: '#64748b',
        reverseButtons: true,
        didOpen: (popup) => {
          pintarLista(popup)
          pintarSeleccion(popup)

          popup.querySelector('.paleta-tonos').addEventListener('click', (e) => {
            const tono = e.target.closest('.paleta-tono')
            if (!tono) return
            seleccion = tono.dataset.hex
            pintarSeleccion(popup)
          })

          popup.querySelector('#paleta-hex').addEventListener('input', (e) => {
            const hex = e.target.value.trim().toUpperCase()
            if (/^#[0-9A-F]{6}$/.test(hex)) {
              popup.querySelector('#paleta-vista').style.background = hex
              popup.querySelectorAll('.paleta-tono').forEach(t => t.classList.toggle('activo', t.dataset.hex === hex))
            }
          })

          popup.querySelector('.paleta-lista').addEventListener('click', (e) => {
            const boton = e.target.closest('[data-quitar]')
            if (!boton) return
            lista = lista.filter(h => h !== boton.dataset.quitar)
            pintarLista(popup)
          })

          popup.querySelector('#paleta-agregar').addEventListener('click', () => {
            const aviso = popup.querySelector('#paleta-aviso')
            const hex = popup.querySelector('#paleta-hex').value.trim().toUpperCase()
            if (!/^#[0-9A-F]{6}$/.test(hex)) {
              aviso.textContent = 'Escribe un color hexadecimal válido, por ejemplo #00A5B5.'
              return
            }
            if (lista.includes(hex)) {
              aviso.textContent = 'Ese color ya está en la lista.'
              return
            }
            if (lista.length >= MAX_PALETA) {
              aviso.textContent = `La lista admite hasta ${MAX_PALETA} colores.`
              return
            }
            lista.push(hex)
            seleccion = hex
            pintarLista(popup)
            pintarSeleccion(popup)
          })
        },
        preConfirm: () => lista,
      })

      if (!isConfirmed) return
      this.guardarIdentidadPartial({ paleta_colores: value }, 'Paleta actualizada')
    },

    copiarColor(hex) {
      navigator.clipboard.writeText(hex).then(() => {
        Swal.fire({
          toast: true,
          position: 'top-end',
          icon: 'success',
          title: `Copiado: ${hex}`,
          showConfirmButton: false,
          timer: 1500,
        })
      })
    },
  },
}
</script>

<style scoped>
.identidad-visual {
  max-width: 1200px;
  margin: 0 auto;
  padding: 20px;
}

/* Page header */
.page-header {
  border-bottom: 2px solid #e5e7eb;
  padding-bottom: 1.5rem;
  margin-bottom: 2rem;
}

.page-title {
  font-size: 2rem;
  font-weight: 700;
  color: #1a202c;
  margin-bottom: 0.5rem;
}

/* Status dot */
.status-dot {
  display: inline-block;
  width: 10px;
  height: 10px;
  background: var(--marca-accion, #00a5b5);
  border-radius: 50%;
  margin-right: 10px;
  box-shadow: 0 0 0 3px rgba(0, 165, 181, 0.15);
  animation: pulse 2s infinite;
}

@keyframes pulse {
  0%, 100% { opacity: 1; }
  50% { opacity: 0.5; }
}

/* Section header */
.section-header {
  padding-bottom: 16px;
  border-bottom: 1px solid #f1f5f9;
  margin-bottom: 24px;
}

.section-header .card-title {
  font-size: 1.1rem;
  font-weight: 600;
  color: #1a202c;
  display: flex;
  align-items: center;
}

/* Color cards */
.color-card {
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 12px;
  overflow: hidden;
  transition: all 0.3s ease;
  box-shadow: 0 2px 4px rgba(0,0,0,0.04);
  height: 100%;
}

.color-card:hover {
  box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
  transform: translateY(-3px);
}

.color-swatch {
  height: 110px;
  width: 100%;
  cursor: pointer;
  position: relative;
}

.color-swatch::after {
  content: '\f0c5';
  font-family: 'Font Awesome 5 Free';
  font-weight: 900;
  position: absolute;
  top: 50%;
  left: 50%;
  transform: translate(-50%, -50%);
  color: #fff;
  opacity: 0;
  transition: opacity 0.2s;
  font-size: 1.2rem;
  text-shadow: 0 1px 3px rgba(0,0,0,0.3);
}

.color-swatch:hover::after {
  opacity: 0.9;
}

.color-info {
  padding: 14px 12px;
  text-align: center;
  background: #fff;
  border-top: 1px solid #f1f5f9;
}

.color-info strong {
  display: block;
  margin-bottom: 2px;
  font-size: 0.95rem;
  color: #1a202c;
}

.color-info small {
  font-family: 'Courier New', monospace;
  font-size: 0.8rem;
  color: #64748b;
}

/* Info cards */
.info-card {
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 12px;
  padding: 24px;
  height: 100%;
  box-shadow: 0 2px 4px rgba(0,0,0,0.05);
}

.section-title {
  font-weight: 600;
  margin-bottom: 16px;
  color: #1a202c;
}

.font-preview {
  background: #f8f9fa;
  padding: 20px;
  border-radius: 8px;
  border: 1px solid #e5e7eb;
}

.badge-ia {
  background: #e0f2fe;
  color: #0369a1;
  padding: 6px 12px;
  border-radius: 20px;
  font-size: 0.85rem;
  font-weight: 500;
}

/* Logo */
.logo-preview {
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  padding: 32px;
  min-height: 200px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.logo-img {
  max-height: 160px;
  max-width: 100%;
  object-fit: contain;
}

.logo-actions {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
}

/* Logos encontrados en el manual */
.logos-grid {
  display: flex;
  flex-wrap: wrap;
  gap: 16px;
}

.logo-opcion {
  width: 180px;
  height: 130px;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 12px;
  background: #fff;
  border: 2px solid #e5e7eb;
  border-radius: 10px;
  cursor: pointer;
  transition: all 0.2s ease;
}

.logo-opcion:hover {
  border-color: var(--marca-accion, #00a5b5);
  box-shadow: 0 6px 14px rgba(0, 0, 0, 0.1);
  transform: translateY(-2px);
}

.logo-opcion img {
  max-width: 100%;
  max-height: 100%;
  object-fit: contain;
}

/* Upload zone */
.upload-zone {
  border: 2px dashed #cbd5e1;
  border-radius: 12px;
  padding: 60px 40px;
  text-align: center;
  background: #f8fafc;
  transition: all 0.3s ease;
  cursor: pointer;
}

.upload-zone:hover,
.upload-zone.drag-over {
  border-color: var(--marca-accion, #00a5b5);
  background: #f0f9ff;
  transform: scale(1.01);
}

.upload-zone.has-file {
  border-color: #10b981;
  background: #f0fdf4;
}

.upload-content i {
  color: var(--marca-accion, #00a5b5);
  margin-bottom: 16px;
}

.upload-zone.has-file .upload-content i {
  color: #10b981;
}

/* Propuestas */
.propuesta-card {
  background: #fff;
  border: 2px solid #e5e7eb;
  border-radius: 12px;
  padding: 24px;
  height: 100%;
  transition: all 0.3s ease;
  box-shadow: 0 2px 4px rgba(0,0,0,0.05);
}

.propuesta-card:hover {
  border-color: var(--marca-accion, #00a5b5);
  box-shadow: 0 8px 16px rgba(0, 0, 0, 0.1);
  transform: translateY(-4px);
}

.propuesta-aplicada {
  border-color: #10b981;
  background: #f0fdf4;
}

.propuesta-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 20px;
  padding-bottom: 12px;
  border-bottom: 1px solid #e5e7eb;
}

.propuesta-colores {
  display: flex;
  gap: 12px;
  margin-bottom: 20px;
  flex-wrap: wrap;
}

.propuesta-color {
  text-align: center;
}

.propuesta-swatch {
  width: 56px;
  height: 56px;
  border-radius: 8px;
  border: 1px solid #e5e7eb;
  margin-bottom: 6px;
  box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.propuesta-info {
  margin-bottom: 20px;
  min-height: 70px;
  padding: 12px;
  background: #f8f9fa;
  border-radius: 8px;
}

.propuesta-actions {
  margin-top: auto;
}

/* Responsive */
@media (max-width: 768px) {
  .color-swatch {
    height: 80px;
  }
  
  .upload-zone {
    padding: 40px 20px;
  }
  
  .propuesta-swatch {
    width: 48px;
    height: 48px;
  }
}

  .uso-color-card {
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    overflow: hidden;
    height: 100%;
    display: flex;
    flex-direction: column;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
}

.uso-color-banda {
  height: 70px;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #fff;
  font-size: 1.4rem;
  text-shadow: 0 1px 3px rgba(0, 0, 0, 0.25);
}

.uso-color-info {
  padding: 14px 16px;
  flex: 1;
}

.uso-color-info strong {
  display: block;
  color: #1a202c;
}

.uso-color-acciones {
  padding: 0 16px 16px;
}

.badge-clave {
  background: #f1f5f9;
  color: #334155;
  font-weight: 500;
}

</style>

<style>
.logo-destinos {
  display: flex;
  gap: 12px;
  margin-top: 16px;
}

.logo-destino {
  flex: 1;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 6px;
  padding: 16px 12px;
  background: #fff;
  border: 2px solid #e5e7eb;
  border-radius: 12px;
  cursor: pointer;
  transition: all 0.2s ease;
}

.logo-destino i {
  font-size: 1.4rem;
  color: var(--marca-accion, #00a5b5);
  margin-bottom: 4px;
}

.logo-destino strong {
  color: #1a202c;
  font-size: 0.95rem;
}

.logo-destino small {
  color: #64748b;
  font-size: 0.75rem;
  line-height: 1.3;
}

.logo-destino:hover {
  border-color: var(--marca-accion, #00a5b5);
  transform: translateY(-2px);
}

.logo-destino.activo {
  border-color: var(--marca-accion, #00a5b5);
  background: #f0f9ff;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
}

.paleta-opciones {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 12px;
  margin-top: 16px;
}

.paleta-opcion {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px;
  background: #fff;
  border: 2px solid #e5e7eb;
  border-radius: 12px;
  cursor: pointer;
  text-align: left;
  transition: all 0.2s ease;
}

.paleta-opcion:hover {
  border-color: var(--marca-accion, #00a5b5);
}

.paleta-opcion.activo {
  border-color: var(--marca-accion, #00a5b5);
  background: #f0f9ff;
}

.paleta-muestra {
  width: 40px;
  height: 40px;
  border-radius: 10px;
  border: 1px solid #e5e7eb;
  flex-shrink: 0;
}

.paleta-opcion strong {
  display: block;
  color: #1a202c;
  font-size: 0.95rem;
}

.paleta-opcion small {
  color: #64748b;
  font-family: 'Courier New', monospace;
}

.paleta-grid {
  display: grid;
  grid-template-columns: repeat(8, 1fr);
  gap: 6px;
  margin-top: 16px;
}

.paleta-celda {
  width: 100%;
  aspect-ratio: 1;
  border-radius: 6px;
  border: 2px solid #fff;
  box-shadow: 0 0 0 1px #e5e7eb;
  cursor: pointer;
  padding: 0;
}

.paleta-celda.activo {
  box-shadow: 0 0 0 3px var(--marca-accion, #00a5b5);
}

.paleta-lista {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  margin-top: 12px;
}

.paleta-item {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 6px 10px;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
}

.paleta-item .paleta-celda {
  width: 24px;
  height: 24px;
  aspect-ratio: auto;
  cursor: default;
}

.paleta-agregar {
  display: flex;
  gap: 8px;
  align-items: center;
  margin-top: 16px;
}

.paleta-agregar input[type=color] {
  width: 44px;
  height: 38px;
  padding: 0;
  border: none;
  background: none;
}

.paleta-agregar .swal2-input {
  margin: 0;
  height: 38px;
  width: 140px;
}

.paleta-aviso {
  color: #b45309;
  font-size: 0.85rem;
  min-height: 1.2em;
  margin-top: 10px;
}

.paleta-titulo {
  font-weight: 600;
  color: #1a202c;
  text-align: left;
  margin: 0 0 8px;
}

.paleta-tonos {
  display: flex;
  flex-direction: column;
  gap: 3px;
}

.paleta-fila {
  display: grid;
  grid-template-columns: repeat(13, 1fr);
  gap: 3px;
}

.paleta-tono {
  width: 100%;
  aspect-ratio: 1;
  border: none;
  border-radius: 4px;
  cursor: pointer;
  padding: 0;
  box-shadow: 0 0 0 1px rgba(0, 0, 0, 0.06);
  transition: transform 0.1s ease;
}

.paleta-tono:hover {
  transform: scale(1.12);
}

.paleta-tono.activo {
  box-shadow: 0 0 0 2px #fff, 0 0 0 4px #1a202c;
}

.paleta-vista {
  width: 44px;
  height: 38px;
  border-radius: 8px;
  border: 1px solid #e5e7eb;
  flex-shrink: 0;
}

</style>