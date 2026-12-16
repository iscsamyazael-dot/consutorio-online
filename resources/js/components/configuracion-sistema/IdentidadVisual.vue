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
          <button class="btn btn-sm btn-outline-secondary">
            <i class="fas fa-palette mr-1"></i> Editar colores
          </button>
        </div>

        <div v-if="activa">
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

          <!-- Tipografía y Logo -->
          <div class="row">
            <div class="col-md-6 mb-3">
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

            <div class="col-md-6 mb-3">
              <div class="info-card">
                <h6 class="section-title">Logo de la clínica</h6>
                <div class="logo-preview">
                  <img v-if="activa.logo_ruta" :src="logoUrl" alt="Logo" class="logo-img">
                  <div v-else class="text-muted text-center py-4">
                    <i class="fas fa-image fa-2x mb-2"></i>
                    <p class="mb-0">Sin logo propio. Se usa el logo predeterminado.</p>
                  </div>
                </div>
                <div class="logo-actions mt-3">
                  <label class="btn btn-outline-primary btn-sm mb-0">
                    <i class="fas fa-upload mr-1"></i> Cambiar logo
                    <input type="file" accept="image/png,image/jpeg" hidden @change="subirLogo">
                  </label>
                  <button v-if="activa.logo_ruta" class="btn btn-outline-danger btn-sm ml-2"
                          :disabled="cargando" @click="quitarLogo">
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
      baseUrl: document.querySelector('meta[name="base-url"]')?.getAttribute('content') || '',
    }
  },

  computed: {
    coloresActiva() {
      const a = this.activa
      if (!a) return []
      return [
        { nombre: 'Primario', valor: a.color_primario },
        { nombre: 'Secundario', valor: a.color_secundario },
        { nombre: 'Texto', valor: a.color_texto },
        ...(a.color_acento ? [{ nombre: 'Acento', valor: a.color_acento }] : []),
      ]
    },
    logoUrl() {
      return `${this.baseUrl.replace(/\/?$/, '/')}identidad/logo?v=${this.activa?.updated_at ?? Date.now()}`
    },
  },

  created() {
    this.cargarIdentidad()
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
        const dataTransfer = new DataTransfer()
        dataTransfer.items.add(file)
        this.$refs.archivoManual.files = dataTransfer.files
      }
    },

    mostrarResultadoManual(data) {
      this.manualId = data.manual?.id ?? null
      this.propuestas = data.propuestas ?? []
      this.advertencias = data.manual?.advertencias ?? []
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

    async subirLogo(evento) {
      const archivo = evento.target.files[0]
      if (!archivo || !this.activa) return

      const fd = new FormData()
      fd.append('logo', archivo)
      fd.append('_method', 'PUT')
      await this.guardarIdentidad(fd, 'Logo actualizado.')
      evento.target.value = ''
    },

    async quitarLogo() {
      const fd = new FormData()
      fd.append('quitar_logo', '1')
      fd.append('_method', 'PUT')
      await this.guardarIdentidad(fd, 'Logo quitado.')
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
  background: #f8f9fa;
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
</style>