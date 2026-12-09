<template>
  <div class="lotes-pendientes">
    <h5 class="mb-3">Lotes pendientes de revisión</h5>
    <div v-if="cargando" class="text-muted p-3">
      <i class="fas fa-spinner fa-spin"></i> Cargando lotes...
    </div>
    <div v-else-if="lotes.length === 0" class="text-muted p-3">
      No hay lotes pendientes.
    </div>
    <table v-else class="table table-sm">
      <thead>
        <tr>
          <th>Lote</th>
          <th class="text-center">En revisión</th>
          <th class="text-center">Con error</th>
          <th>Creado</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="lote in lotes" :key="lote.lote_id">
          <td>{{ lote.lote_id.slice(0, 8) }}</td>
          <td class="text-center">{{ lote.en_revision }}</td>
          <td class="text-center">{{ lote.errores }}</td>
          <td>{{ formatearFecha(lote.creado_en) }}</td>
          <td class="text-right">
            <button class="btn btn-sm btn-primary" @click="$emit('abrir', lote.lote_id)">
              Revisar
            </button>
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</template>

<script>
import Swal from 'sweetalert2'
import clinicaTrabajo from '@/services/ApiServiceClinicaTrabajo'
import { abrirSplashAnillo, actualizarSplashAnillo, cerrarSplashAnillo } from '@/utils/splashAnillo'


export default {
  name: 'LotesPendientesEspirometria',
  data() {
    return { lotes: [], cargando: false }
  },
  mounted() {
    this.cargar()
  },
  methods: {
    async cargar() {
      this.cargando = true
      try {
        const { data } = await clinicaTrabajo.get('/espirometria-borradores/lotes-pendientes')
        this.lotes = data.data || []
      } catch (error) {
        console.error('Error cargando lotes pendientes:', error)
        this.lotes = []
      } finally {
        this.cargando = false
      }
    },
    formatearFecha(valor) {
      return valor ? new Date(valor).toLocaleString('es-MX') : '—'
    },
  },
}
</script>