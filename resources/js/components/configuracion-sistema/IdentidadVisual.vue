<template>
  <div class="container-fluid p-4">
    <div class="card">
      <div class="card-header" style="background:#0f4c5c;color:#fff;">
        <h5 class="mb-0">Identidad visual</h5>
        <small>Colores, fuente y logo que usan la aplicación y los reportes.</small>
      </div>

      <div class="card-body">

        <!-- Identidad activa -->
        <h6 class="font-weight-bold">Identidad activa</h6>
        <div v-if="activa">
          <div class="d-flex flex-wrap" style="gap:12px;">
            <div v-for="c in coloresActiva" :key="c.nombre" class="text-center" style="width:110px;">
              <div :style="{ background: c.valor, height: '50px', borderRadius: '8px', border: '1px solid #d1d5db' }"></div>
              <small>{{ c.nombre }}<br>{{ c.valor }}</small>
            </div>
          </div>

          <p class="mt-3 mb-2">
            <strong>Fuente:</strong> {{ activa.fuente }}
            <span class="badge badge-secondary ml-2">{{ origenTexto(activa.origen) }}</span>
          </p>

          <div class="d-flex align-items-center" style="gap:12px;">
            <img v-if="activa.logo_ruta" :src="logoUrl" alt="Logo"
                 style="max-height:60px;border:1px solid #e5e7eb;padding:6px;border-radius:8px;">
            <span v-else class="text-muted">Sin logo propio. Se usa el logo predeterminado.</span>
          </div>

          <div class="mt-3">
            <label class="btn btn-outline-secondary btn-sm mb-0">
              Cambiar logo
              <input type="file" accept="image/png,image/jpeg" hidden @change="subirLogo">
            </label>
            <button v-if="activa.logo_ruta" class="btn btn-outline-danger btn-sm ml-2"
                    :disabled="cargando" @click="quitarLogo">
              Quitar logo
            </button>
          </div>
        </div>
        <p v-else class="text-muted">Cargando identidad...</p>

        <hr>

        <!-- Manual de identidad -->
        <h6 class="font-weight-bold">Manual de identidad</h6>
        <p class="text-muted small mb-2">
          Sube el PDF del manual. La IA propone hasta tres combinaciones de colores y fuente.
          Tú decides cuál aplicar. El análisis puede tardar un momento.
        </p>

        <div class="d-flex align-items-center flex-wrap" style="gap:10px;">
          <input type="file" accept="application/pdf" ref="archivoManual" class="form-control-file">
          <button class="btn btn-primary btn-sm" :disabled="cargando" @click="analizarManual">
            <span v-if="cargando">Analizando...</span>
            <span v-else>Analizar manual</span>
          </button>
        </div>

        <div v-if="advertencias.length" class="alert alert-warning mt-3 mb-0 small">
          <ul class="mb-0 pl-3">
            <li v-for="(a, i) in advertencias" :key="i">{{ a }}</li>
          </ul>
        </div>

        <div v-if="errorManual" class="alert alert-danger mt-3 mb-0">{{ errorManual }}</div>

        <!-- Propuestas -->
        <div v-if="propuestas.length" class="row mt-3">
          <div v-for="p in propuestas" :key="p.id" class="col-md-4 mb-3">
            <div class="card h-100">
              <div class="card-body">
                <h6 class="font-weight-bold">{{ p.propuesta.nombre }}</h6>

                <div class="d-flex flex-wrap mb-2" style="gap:6px;">
                  <div v-for="(hex, clave) in p.propuesta.colores" :key="clave" :title="clave + ' ' + hex"
                       style="width:52px;text-align:center;">
                    <div :style="{ background: hex, height: '30px', borderRadius: '6px', border: '1px solid #d1d5db' }"></div>
                    <small>{{ clave }}</small>
                  </div>
                </div>

                <p class="small mb-1"><strong>Fuente:</strong> {{ p.propuesta.fuente }}</p>
                <p class="small text-muted">{{ p.propuesta.descripcion }}</p>

                <span v-if="p.propuesta.aproximado" class="badge badge-warning mb-2">Colores aproximados</span>

                <div class="mt-2">
                  <button class="btn btn-success btn-sm"
                          :disabled="cargando || p.estado !== 'pendiente'"
                          @click="aplicarPropuesta(p)">
                    {{ p.estado === 'pendiente' ? 'Aplicar esta' : (p.estado === 'aplicada' ? 'Aplicada' : 'Descartada') }}
                  </button>
                </div>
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
      return `${this.baseUrl}identidad/logo?v=${this.activa?.updated_at ?? Date.now()}`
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

    /** Respuesta de POST Identidad-Manual, sea éxito o 422 (sin propuestas). */
    mostrarResultadoManual(data) {
      this.manualId = data.manual?.id ?? null
      this.propuestas = data.propuestas ?? []
      this.advertencias = data.manual?.advertencias ?? []
      if (data.success === false) {
        this.errorManual = data.message || 'No se pudo analizar el manual.'
      }
    },

    async analizarManual() {
      const archivo = this.$refs.archivoManual.files[0]
      if (!archivo) {
        Swal.fire({ icon: 'warning', title: 'Falta el archivo', text: 'Selecciona el PDF del manual.', confirmButtonColor: '#0f4c5c' })
        return
      }

      const fd = new FormData()
      fd.append('manual', archivo)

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
        confirmButtonColor: '#0f4c5c',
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
        Swal.fire({ icon: 'success', title: 'Identidad aplicada', confirmButtonColor: '#0f4c5c' })
      } catch (e) {
        Swal.fire({ icon: 'error', title: 'Error', text: e.response?.data?.message || 'No se pudo aplicar la propuesta.', confirmButtonColor: '#0f4c5c' })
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
        Swal.fire({ icon: 'success', title: mensaje, timer: 1500, showConfirmButton: false })
      } catch (e) {
        Swal.fire({ icon: 'error', title: 'Error', text: e.response?.data?.message || 'No se pudo guardar.', confirmButtonColor: '#0f4c5c' })
      } finally {
        this.cargando = false
      }
    },
  },
}
</script>