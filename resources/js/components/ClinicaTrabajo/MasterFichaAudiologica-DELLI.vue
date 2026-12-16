<template>
  <div class="master-ficha-audiologica-delli marca-estudio">
    <!-- CHAT IA (ARRIBA) -->
    <div class="col-12 mb-4">
      <div class="card card-primary card-outline shadow-sm">
        <div class="card-header">
          <h3 class="card-title">
            <i class="fas fa-microphone-alt mr-2"></i>
            Consulta en Tiempo Real (DELLI)
          </h3>
          <div class="card-tools">
            <span v-if="escuchando" class="badge badge-success mr-2">
              🤖 IA escuchando
            </span>
          </div>
        </div>

        <div class="card-body p-0">
          <div
            ref="chatContainer"
            class="direct-chat-messages p-3 bg-light"
            style="height: 200px; overflow-y: auto;"
          >
            <div class="direct-chat-msg mb-3">
              <div class="direct-chat-infos clearfix">
                <span class="direct-chat-name float-left text-primary">🤖 Asistente IA</span>
              </div>
              <div class="direct-chat-text bg-white border">
                ¡Hola! Estoy lista para asistirte con la evaluación audiológica. Puedes dictarme información o escribir tus observaciones.
              </div>
            </div>

            <div v-for="(msg, index) in conversacion" :key="index" class="mb-3">
              <div v-if="msg.sender === 'user'" class="direct-chat-msg">
                <div class="direct-chat-infos clearfix">
                  <span class="direct-chat-name float-left">👨‍⚕️ Médico</span>
                </div>
                <div class="direct-chat-text bg-primary text-white">
                  {{ msg.text }}
                </div>
              </div>

              <div v-else class="direct-chat-msg right">
                <div class="direct-chat-infos clearfix">
                  <span class="direct-chat-name float-right text-primary">🤖 IA</span>
                </div>
                <div class="direct-chat-text bg-white border">
                  {{ msg.text }}
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="card-footer bg-white border-top">
          <div class="input-group">
            <div class="input-group-prepend">
              <button class="btn btn-outline-secondary" type="button" @click="$refs.inputArchivo.click()">
                <i class="fas fa-paperclip"></i>
              </button>
              <input ref="inputArchivo" type="file" hidden @change="seleccionarArchivo" />
            </div>

            <input
              type="text"
              class="form-control"
              placeholder="Escribe o adjunta documentos..."
              v-model="mensajeActual"
              @keyup.enter="enviarMensaje"
            />

            <div class="input-group-append">
              <button class="btn btn-primary" type="button" @click="enviarMensaje">
                <i class="fas fa-paper-plane"></i>
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- TABS NAVIGATION -->
    <div class="card mb-3">
      <div class="card-header bg-primary text-white">
        <h4 class="mb-0">
          <i class="fas fa-ear mr-2"></i>
          Historia Clínica Audiológica (DELLI 2026)
        </h4>
      </div>
      <div class="card-body p-0">
        <ul class="nav nav-tabs" role="tablist">
          <li class="nav-item">
            <a class="nav-link active" data-toggle="tab" href="#hoja1" role="tab">
              <i class="fas fa-user mr-1"></i> Hoja 1: Identificación
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" data-toggle="tab" href="#hoja2" role="tab">
              <i class="fas fa-briefcase mr-1"></i> Hoja 2: Riesgos & Ototóxicos
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" data-toggle="tab" href="#hoja3" role="tab">
              <i class="fas fa-stethoscope mr-1"></i> Hoja 3: Síntomas & Otoscopia
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" data-toggle="tab" href="#hoja4" role="tab">
              <i class="fas fa-volume-up mr-1"></i> Hoja 4: Audiometría
            </a>
          </li>
        </ul>
      </div>
    </div>

     <!-- AVISOS DE LA IA -->
    <div v-if="iaAdvertencias.length" class="alert alert-info small mb-3">
      <i class="fas fa-info-circle mr-1"></i> {{ iaAdvertencias.join(' · ') }}
    </div>

    <!-- TABS CONTENT -->
    <div class="tab-content">
      <!-- HOJA 1 -->
      <div id="hoja1" class="tab-pane fade show active" role="tabpanel">
        <hoja1-datosbasicos-delli
          :modelValue="form.hoja1"
          @update:modelValue="form.hoja1 = $event"
        ></hoja1-datosbasicos-delli>
        <div class="d-flex justify-content-end border-top pt-3 mt-4">
            <button type="button" class="btn btn-primary" @click="irAHoja(2)">
              Siguiente <i class="fas fa-arrow-right ml-1"></i>
            </button>
        </div>
      </div>

      <!-- HOJA 2 -->
      <div id="hoja2" class="tab-pane fade" role="tabpanel">
        <hoja2-riesgosototoxicos-delli
          :modelValue="form.hoja2"
          @update:modelValue="form.hoja2 = $event"
        ></hoja2-riesgosototoxicos-delli>
        <div class="d-flex justify-content-between border-top pt-3 mt-4">
            <button type="button" class="btn btn-outline-secondary" @click="irAHoja(1)">
              <i class="fas fa-arrow-left mr-1"></i> Anterior
            </button>
            <button type="button" class="btn btn-primary" @click="irAHoja(3)">
              Siguiente <i class="fas fa-arrow-right ml-1"></i>
            </button>
        </div>
      </div>

      <!-- HOJA 3 -->
      <div id="hoja3" class="tab-pane fade" role="tabpanel">
        <hoja3-antecedentessintomas-delli
          :modelValue="form.hoja3"
          @update:modelValue="form.hoja3 = $event"
        ></hoja3-antecedentessintomas-delli>
        <div class="d-flex justify-content-between border-top pt-3 mt-4">
            <button type="button" class="btn btn-outline-secondary" @click="irAHoja(2)">
              <i class="fas fa-arrow-left mr-1"></i> Anterior
            </button>
            <button type="button" class="btn btn-primary" @click="irAHoja(4)">
              Siguiente <i class="fas fa-arrow-right ml-1"></i>
            </button>
          </div>
      </div>

      <!-- HOJA 4 -->
      <div id="hoja4" class="tab-pane fade" role="tabpanel">
        <hoja4-audiometria-delli
          :modelValue="form.hoja4"
          :ia-campos="iaCampos"
          :hoja2="form.hoja2"
          :hoja3="form.hoja3"
          @update:modelValue="form.hoja4 = $event"
        ></hoja4-audiometria-delli>
        <div class="d-flex justify-content-start border-top pt-3 mt-4">
            <button type="button" class="btn btn-outline-secondary" @click="irAHoja(3)">
              <i class="fas fa-arrow-left mr-1"></i> Anterior
            </button>
        </div>
      </div>
    </div>
    
    <!-- BOTONES ACCIÓN -->
    <div class="card mt-4">
      <div class="card-footer bg-light">
        <button class="btn btn-primary" @click="guardar">
          <i class="fas fa-save mr-2"></i> Guardar Evaluación
        </button>
        <button class="btn btn-secondary ml-2" @click="cancelar">
          <i class="fas fa-times mr-2"></i> Cancelar
        </button>
        <button class="btn btn-info ml-2" @click="imprimir">
          <i class="fas fa-print mr-2"></i> Imprimir
        </button>
      </div>
    </div>
  </div>
</template>

<script>
import Hoja1DatosbasicosDelli from './secciones/audiologia/FichaAudiologicaDelli/DatosBasicos.vue'
import Hoja2RiesgosototoxicosDelli from './secciones/audiologia/FichaAudiologicaDelli/riesgosototoxicos.vue'
import Hoja3AntecedentessintomasDelli from './secciones/audiologia/FichaAudiologicaDelli/antecedentessintomas.vue'
import Hoja4AudiometriaDelli from './secciones/audiologia/FichaAudiologicaDelli/audiometria.vue'
import clinicaTrabajo from '@/services/ApiServiceClinicaTrabajo'
import Swal from 'sweetalert2'

//Declaracion de las variables para SweetAlert//
const escapar = (texto) => String(texto ?? '')
  .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')

const notificar = (icon, title, texto = '') => Swal.fire({
  icon,
  title,
  html: escapar(texto).replace(/\n/g, '<br>'),
  confirmButtonText: 'Entendido',
  confirmButtonColor: 'var(--marca-accion)'
})

const confirmarAccion = async ({ title, texto, confirmText, cancelText }) => {
  const r = await Swal.fire({
    icon: 'warning',
    title,
    html: escapar(texto),
    showCancelButton: true,
    confirmButtonText: confirmText,
    cancelButtonText: cancelText,
    confirmButtonColor: '#dc3545',
    cancelButtonColor: '#6c757d'
  })
  return r.isConfirmed
}

const CAMPOS_IA = ['valoracion', 'interpretacion', 'tipo_hipoacusia', 'restricciones', 'aptitud','recomendaciones']
const FRECUENCIAS_AEREA = ['125', '250', '500', '1000', '2000', '3000', '4000', '6000', '8000']
const esSi = v => v === true || v === 'true'
const sinVacios = obj => Object.fromEntries(
  Object.entries(obj).filter(([, v]) => v !== '' && v !== null && v !== undefined)
)
const booleanos = (fuente, claves) => Object.fromEntries(claves.map(c => [c, esSi(fuente[c])]))
const listaMarcados = (fuente, claves) => claves.filter(c => esSi(fuente[c]))

export default {
  name: 'MasterFichaAudiologicaDelli',
  components: {
    Hoja1DatosbasicosDelli,
    Hoja2RiesgosototoxicosDelli,
    Hoja3AntecedentessintomasDelli,
    Hoja4AudiometriaDelli
  },
  data() {
    return {
      
      iaCampos: {},
      editadosPorMedico: {},
      iaAdvertencias: [],
      iaCargando: false,
      recomendacionPendiente: false,
      iaTimer: null,
      ultimaFirmaIA: null,
      snapshotHoja4: null,

      pacienteId: null,
      fichaId: null,               
      infoPacientes: null,            
      datosLaboralesActuales: null,

      hojaActual: 1,
      trabajadorSeleccionado: null,
      busqueda: '',
      resultados: [],
      buscando: false,
      escuchando: false,
      guardando: false,
      conversacion: [],
      mensajeActual: '',
      archivoSeleccionado: null,

      form: {
        hoja1: {
          folio: '',
          nombre: '',
          fecha_nacimiento: '',
          edad: 0,
          genero: '',
          empresa_actual: '',
          departamento: '',
          numero_empleado: '',
          antiguedad_empresa_anos: 0,
          antiguedad_empresa_meses: 0,
          puesto: '',
          antiguedad_puesto_anos: 0,
          antiguedad_puesto_meses: 0,
          empresas_anteriores: [],
          otra_empresa_actual: []
        },
        hoja2: {
          riesgo_auditivo: '',
          duracion_exposicion: '',
          medidas_control: '',
          uso_proteccion: '',
          tipo_protector: '',
          disolventes: false,
          metales: false,
          gases: false,
          sales: false,
          tabaquismo: false,
          cigarrillos_dia: 0,
          agentes_ototoxicos: [],
          // Nuevos campos de Hoja 2 según Excel
          toxicomanias: false,
          antibioticos: false,
          diureticos: false,
          salicilatos: false,
          armas_fuego_caneria: false,
          niveles_altos_musica: false,
          lugares_ruidosos_discoteca: false,
          automovilismo_motociclismo: false,
          otros_pasatiempos_ruido: false
        },
        hoja3: {
          historia_familiar_perdida: false,
          parentesco: '',
          observaciones_familia: '',
          alergias: false,
          alergias_especificar: '',
          covid19: false,
          covid19_obs: '',
          resfriado: false,
          resfriado_obs: '',
          otitis: false,
          otitis_obs: '',
          descripcion_hipoacusia: '',
          tiempo_evolucion: '',
          otalgia_der: false,
          otalgia_izq: false,
          otorrea_der: false,
          otorrea_izq: false,
          prurito_der: false,
          prurito_izq: false,
          otodinia_der: false,
          otodinia_izq: false,
          otorragia_der: false,
          otorragia_izq: false,
          autofonia_der: false,
          autofonia_izq: false,
          acufenos: false,
          congestion: false,
          algiacusia: false,
          conducto_auditivo_der: 'Normal',
          conducto_auditivo_izq: 'Normal',
          conducto_hallazgos_der: '',
          conducto_hallazgos_izq: '',
          oido_medio_der: 'Normal',
          oido_medio_izq: 'Normal',
          oido_medio_hallazgos_der: '',
          oido_medio_hallazgos_izq: '',
          // Nuevos campos de Hoja 3 según Excel
          sarampion: false,
          hipertension: false,
          paperas: false,
          meningitis: false,
          diabetes: false,
          enfermedad1: false,
          enfermedad2: false,
          uso_aparat: false,
          ninguna_otitis: false,
          vertigo: false,
          paracusias_willis: false,
          paracusias_weber: false,
          paracusias_negado: false,
          paracusias_hipo: false,
          paracusias_hiper: false,
          fatiga: false,
          sensibilidad: false,
          examen_otoscopico: '',
          patron: ''
        },
        hoja4: {
          exposicion_14horas: false,
          audiometria_125_der: null,
          audiometria_250_der: null,
          audiometria_500_der: null,
          audiometria_1000_der: null,
          audiometria_2000_der: null,
          audiometria_3000_der: null,
          audiometria_4000_der: null,
          audiometria_6000_der: null,
          audiometria_8000_der: null,
          audiometria_125_izq: null,
          audiometria_250_izq: null,
          audiometria_500_izq: null,
          audiometria_1000_izq: null,
          audiometria_2000_izq: null,
          audiometria_3000_izq: null,
          audiometria_4000_izq: null,
          audiometria_6000_izq: null,
          audiometria_8000_izq: null,
          pta_der: 0,
          pta_izq: 0,
          pta_promedio: 0,
          clasificacion: '',
          interpretacion: '',
          aptitud: '',
          tipo_hipoacusia: '',
          restricciones: '',
          recomendaciones: [],
          // Nuevo campo de Hoja 4 según Excel
          valoracion: ''
        }
      },
      cargando: false
    }
  },

  computed: {
    folioDelli() {
      return this.form.hoja1.folio || ''
    },
    firmaAudiometria() {
      const h4 = this.form.hoja4
      return FRECUENCIAS_AEREA.flatMap(f => [h4[`audiometria_${f}_der`], h4[`audiometria_${f}_izq`]])
    },
    audiometriaCompleta() {
      return this.firmaAudiometria.every(v => v !== null && v !== '' && v !== undefined)
    },
    firmaContextoIA() {
      return JSON.stringify(this.construirContextoIA())
    },
    hallazgosVigilancia() {
      const h2 = this.form.hoja2
      const h3 = this.form.hoja3
      const h4 = this.form.hoja4
      const hallazgos = []
      const valido = v => v !== null && v !== '' && v !== undefined

      // Muesca: 3000, 4000 o 6000 Hz al menos 10 dB peor que 2000 y 8000 Hz (mismo oído).
      // Misma regla que el componente de audiometría; si cambia allá, cambia aquí.
      const oidosConMuesca = ['der', 'izq'].filter(oido => {
        const a2000 = h4[`audiometria_2000_${oido}`]
        const a8000 = h4[`audiometria_8000_${oido}`]
        if (!valido(a2000) || !valido(a8000)) return false
        return ['3000', '4000', '6000'].some(f => {
          const v = h4[`audiometria_${f}_${oido}`]
          return valido(v) && v - a2000 >= 10 && v - a8000 >= 10
        })
      })
      if (oidosConMuesca.length) {
        hallazgos.push(`Muesca en agudos (${oidosConMuesca.map(o => (o === 'der' ? 'oído derecho' : 'oído izquierdo')).join(' y ')}).`)
      }

      if (['Muy Alto', 'Crítico'].some(t => (h2.riesgo_auditivo || '').includes(t))) {
        hallazgos.push(`Exposición a ruido: ${h2.riesgo_auditivo}${h2.duracion_exposicion ? ', ' + h2.duracion_exposicion : ''}.`)
      }
      if (h2.uso_proteccion === 'Nunca') hallazgos.push('Uso de protección auditiva: Nunca.')
      if (esSi(h3.acufenos)) hallazgos.push('Acúfenos referidos por el trabajador.')

      return hallazgos
    }
  },

  methods: {
    async buscarPacientes() {
      if (this.busqueda.length < 2) {
        this.resultados = []
        return
      }

      try {
        this.buscando = true
        const response = await clinicaTrabajo.buscarPacientes({ q: this.busqueda })
        this.resultados = response.data || []
      } catch (error) {
        console.error('Error buscando pacientes:', error)
        this.resultados = []
      } finally {
        this.buscando = false
      }
    },

    async obtenerPacientes() {
      if (!this.pacienteId) {
        console.warn('No hay pacienteId para cargar el expediente')
        return
      }

      this.iaCampos = {}
      this.editadosPorMedico = {}
      this.ultimaFirmaIA = null

      try {
        this.cargando = true
        const response = await clinicaTrabajo.get(`/PacientesDetalleClinicaTrabajo/${this.pacienteId}`)
        const data = response.data.data
        this.infoPacientes = data

        // 1. OBTENER DATOS LABORALES (Último registro)
        const datosLaborales = data.datos_laborales || []
        const laboral = datosLaborales.length > 0 ? datosLaborales[datosLaborales.length - 1] : null
        this.datosLaboralesActuales = laboral

        // Helper para calcular edad exacta desde la fecha de nacimiento
        const calcularEdad = (fechaStr) => {
          if (!fechaStr) return 0
          const hoy = new Date()
          const nacimiento = new Date(fechaStr)
          let edad = hoy.getFullYear() - nacimiento.getFullYear()
          const mes = hoy.getMonth() - nacimiento.getMonth()
          if (mes < 0 || (mes === 0 && hoy.getDate() < nacimiento.getDate())) {
            edad--
          }
          return edad
        }

        // Helper para calcular antigüedad en años y meses
        const calcularAntiguedad = (fechaIngresoStr) => {
          if (!fechaIngresoStr) return { anos: 0, meses: 0 }
          const ingreso = new Date(fechaIngresoStr)
          const hoy = new Date()
          let anos = hoy.getFullYear() - ingreso.getFullYear()
          let meses = hoy.getMonth() - ingreso.getMonth()
          if (meses < 0 || (meses === 0 && hoy.getDate() < ingreso.getDate())) {
            anos--
            meses += 12
          }
          return { anos, meses }
        }

        const antiguedadEmp = calcularAntiguedad(laboral?.fecha_ingreso_empresa)

        // ==========================================
        // MAPEO CORREGIDO PARA QUE COINCIDA CON LOS COMPONENTES HIJOS
        // ==========================================
        
        // HOJA 1: Datos Básicos
        this.form.hoja1 = {
          ...this.form.hoja1,
          folio: this.form.hoja1.folio,
          nombre: data.nombre || '',
          fecha_nacimiento: data.fecha_nacimiento ? data.fecha_nacimiento.split('T')[0] : '', // Formato YYYY-MM-DD
          edad: calcularEdad(data.fecha_nacimiento),
          // ✅ CORRECCIÓN: Mapear "Hombre" a "Masculino" para que el select lo reconozca
          genero: data.genero === 'Hombre' ? 'Masculino' : (data.genero === 'Mujer' ? 'Femenino' : (data.genero || '')),
          
          // ✅ CORRECCIÓN: Extraer de la relación anidada de datos_laborales
          empresa_actual: laboral?.empresa_cliente?.razon_social || '',
          numero_empleado: laboral?.numero_empleado || '',
          departamento: laboral?.puesto_trabajo?.departamento || '',
          puesto: laboral?.puesto_trabajo?.nombre || '',
          
          antiguedad_empresa_anos: antiguedadEmp.anos,
          antiguedad_empresa_meses: antiguedadEmp.meses,
          antiguedad_puesto_anos: 0, // Si tienes este dato en otro lado, mapearlo aquí
          antiguedad_puesto_meses: 0,
          empresas_anteriores: [],
          otra_empresa_actual: []
        }

        // HOJA 2: Riesgos y Ototóxicos
        this.form.hoja2 = {
          ...this.form.hoja2,
          riesgo_auditivo: '', // El médico lo captura en la hoja 2
          duracion_exposicion: '',
          medidas_control: '',
          uso_proteccion: '',
          tipo_protector: '',
          // ✅ CORRECCIÓN: Forzar string 'true' o 'false' para los radio buttons
          tabaquismo: 'false', 
          cigarrillos_dia: 0,
          agentes_ototoxicos: [],
          toxicomanias: false,
          antibioticos: false,
          diureticos: false,
          salicilatos: false,
          armas_fuego_caneria: false,
          niveles_altos_musica: false,
          lugares_ruidosos_discoteca: false,
          automovilismo_motociclismo: false,
          otros_pasatiempos_ruido: false
        }

        // HOJA 3: Antecedentes y Síntomas
        this.form.hoja3 = {
          ...this.form.hoja3,
          historia_familiar_perdida: 'false',
          parentesco: '',
          observaciones_familia: '',
          
          // ✅ CORRECCIÓN CRÍTICA: Si hay texto en alergias, el radio debe ser 'true' (string)
          alergias: data.alergias ? 'true' : 'false',
          alergias_especificar: data.alergias || '', // Aquí va "Mariscos, Polvo"
          
          covid19: 'false',
          covid19_obs: '',
          resfriado: 'false',
          resfriado_obs: '',
          otitis: 'false',
          otitis_obs: '',
          descripcion_hipoacusia: '',
          tiempo_evolucion: '',
          niega_sintomatologia: false,
          
          // Checkboxes (booleanos reales)
          otalgia_der: false, otalgia_izq: false,
          otorrea_der: false, otorrea_izq: false,
          prurito_der: false, prurito_izq: false,
          otodinia_der: false, otodinia_izq: false,
          otorragia_der: false, otorragia_izq: false,
          autofonia_der: false, autofonia_izq: false,
          acufenos: false, congestion: false, algiacusia: false,
          
          conducto_auditivo_der: 'Normal',
          conducto_auditivo_izq: 'Normal',
          conducto_hallazgos_der: '',
          conducto_hallazgos_izq: '',
          oido_medio_der: 'Normal',
          oido_medio_izq: 'Normal',
          oido_medio_hallazgos_der: '',
          oido_medio_hallazgos_izq: '',
          
          sarampion: false, hipertension: false, paperas: false,
          meningitis: false, diabetes: false, enfermedad1: false, enfermedad2: false,
          uso_aparat: false, ninguna_otitis: false, vertigo: false,
          paracusias_willis: false, paracusias_weber: false, paracusias_negado: false,
          paracusias_hipo: false, paracusias_hiper: false, fatiga: false, sensibilidad: false,
          examen_otoscopico: '', patron: ''
        }

        // HOJA 4: Audiometría
        this.form.hoja4 = {
          ...this.form.hoja4,
          tipo_audiometria: '',
          fecha_ultima_calibracion: '',
          exposicion_14horas: 'false', // String para radio button
          
          // Inicializar todos los campos de audiometría en null para que las gráficas no dibujen en 0
          audiometria_125_der: null, audiometria_250_der: null, audiometria_500_der: null,
          audiometria_1000_der: null, audiometria_2000_der: null, audiometria_3000_der: null,
          audiometria_4000_der: null, audiometria_6000_der: null, audiometria_8000_der: null,
          
          audiometria_125_izq: null, audiometria_250_izq: null, audiometria_500_izq: null,
          audiometria_1000_izq: null, audiometria_2000_izq: null, audiometria_3000_izq: null,
          audiometria_4000_izq: null, audiometria_6000_izq: null, audiometria_8000_izq: null,
          
          via_osea_250_der: null, via_osea_500_der: null, via_osea_1000_der: null,
          via_osea_2000_der: null, via_osea_3000_der: null, via_osea_4000_der: null,
          via_osea_250_izq: null, via_osea_500_izq: null, via_osea_1000_izq: null,
          via_osea_2000_izq: null, via_osea_3000_izq: null, via_osea_4000_izq: null,
          
          enmascarado_250_der: null, enmascarado_500_der: null, enmascarado_1000_der: null,
          enmascarado_2000_der: null, enmascarado_3000_der: null, enmascarado_4000_der: null,
          enmascarado_250_izq: null, enmascarado_500_izq: null, enmascarado_1000_izq: null,
          enmascarado_2000_izq: null, enmascarado_3000_izq: null, enmascarado_4000_izq: null,
          
          pta_der: 0, pta_izq: 0, pta_promedio: 0,
          clasificacion: '', interpretacion: '', tipo_hipoacusia: '',
          restricciones: '', aptitud: '', valoracion: '', recomendaciones: []
        }

        // Sincronizar trabajador seleccionado para el Chat IA
        this.trabajadorSeleccionado = {
          id: this.pacienteId,
          nombre: data.nombre,
          empresa: this.form.hoja1.empresa_actual,
          numero_empleado: this.form.hoja1.numero_empleado
        }

        console.log('✅ Expediente cargado y mapeado correctamente:', this.form)
        this.snapshotHoja4 = JSON.parse(JSON.stringify(this.form.hoja4))
      } catch (error) {
        console.error('❌ Error al obtener paciente:', error)
        await notificar('error', 'Error al cargar el expediente', error.response?.data?.message || error.message)
      } finally {
        this.cargando = false
      }
    },
    seleccionarTrabajador(trabajador) {
      this.trabajadorSeleccionado = trabajador
      this.busqueda = ''
      this.resultados = []
      this.hojaActual = 1
      this.conversacion = []

      // Actualiza datos básicos con info del trabajador
      this.form.hoja1.nombre = trabajador.nombre || ''
      this.form.hoja1.fecha_nacimiento = trabajador.fecha_nacimiento || ''
      this.form.hoja1.edad = trabajador.edad || ''
      this.form.hoja1.genero = trabajador.genero || ''
      this.form.hoja1.empresa_actual = trabajador.empresa || ''
      this.form.hoja1.numero_empleado = trabajador.numero_empleado || ''
    },

    deseleccionarTrabajador() {
      this.trabajadorSeleccionado = null
      this.conversacion = []
      this.form = {
        hoja1: {
          folio: '',
          nombre: '',
          fecha_nacimiento: '',
          edad: 0,
          genero: '',
          empresa_actual: '',
          departamento: '',
          numero_empleado: '',
          antiguedad_empresa_anos: 0,
          antiguedad_empresa_meses: 0,
          puesto: '',
          antiguedad_puesto_anos: 0,
          antiguedad_puesto_meses: 0,
          empresas_anteriores: [],
          otra_empresa_actual: []
        },
        hoja2: {
          riesgo_auditivo: '',
          duracion_exposicion: '',
          medidas_control: '',
          uso_proteccion: '',
          tipo_protector: '',
          disolventes: false,
          metales: false,
          gases: false,
          sales: false,
          tabaquismo: false,
          cigarrillos_dia: 0,
          agentes_ototoxicos: [],
          // Nuevos campos de Hoja 2 según Excel
          toxicomanias: false,
          antibioticos: false,
          diureticos: false,
          salicilatos: false,
          armas_fuego_caneria: false,
          niveles_altos_musica: false,
          lugares_ruidosos_discoteca: false,
          automovilismo_motociclismo: false,
          otros_pasatiempos_ruido: false
        },
        hoja3: {
          historia_familiar_perdida: false,
          parentesco: '',
          observaciones_familia: '',
          alergias: false,
          alergias_especificar: '',
          covid19: false,
          covid19_obs: '',
          resfriado: false,
          resfriado_obs: '',
          otitis: false,
          otitis_obs: '',
          descripcion_hipoacusia: '',
          tiempo_evolucion: '',
          otalgia_der: false,
          otalgia_izq: false,
          otorrea_der: false,
          otorrea_izq: false,
          prurito_der: false,
          prurito_izq: false,
          otodinia_der: false,
          otodinia_izq: false,
          otorragia_der: false,
          otorragia_izq: false,
          autofonia_der: false,
          autofonia_izq: false,
          acufenos: false,
          congestion: false,
          algiacusia: false,
          conducto_auditivo_der: 'Normal',
          conducto_auditivo_izq: 'Normal',
          conducto_hallazgos_der: '',
          conducto_hallazgos_izq: '',
          oido_medio_der: 'Normal',
          oido_medio_izq: 'Normal',
          oido_medio_hallazgos_der: '',
          oido_medio_hallazgos_izq: '',
          // Nuevos campos de Hoja 3 según Excel
          sarampion: false,
          hipertension: false,
          paperas: false,
          meningitis: false,
          diabetes: false,
          enfermedad1: false,
          enfermedad2: false,
          uso_aparat: false,
          ninguna_otitis: false,
          vertigo: false,
          paracusias_willis: false,
          paracusias_weber: false,
          paracusias_negado: false,
          paracusias_hipo: false,
          paracusias_hiper: false,
          fatiga: false,
          sensibilidad: false,
          examen_otoscopico: '',
          patron: ''
        },
        hoja4: {
          exposicion_14horas: false,
          audiometria_125_der: null,
          audiometria_250_der: null,
          audiometria_500_der: null,
          audiometria_1000_der: null,
          audiometria_2000_der: null,
          audiometria_3000_der: null,
          audiometria_4000_der: null,
          audiometria_6000_der: null,
          audiometria_8000_der: null,
          audiometria_125_izq: null,
          audiometria_250_izq: null,
          audiometria_500_izq: null,
          audiometria_1000_izq: null,
          audiometria_2000_izq: null,
          audiometria_3000_izq: null,
          audiometria_4000_izq: null,
          audiometria_6000_izq: null,
          audiometria_8000_izq: null,
          pta_der: 0,
          pta_izq: 0,
          pta_promedio: 0,
          clasificacion: '',
          interpretacion: '',
          aptitud: '',
          tipo_hipoacusia: '',
          restricciones: '',
          recomendaciones: [],
          // Nuevo campo de Hoja 4 según Excel
          valoracion: ''
        }
      }
      this.fichaId = null
      this.obtenerFolioSugerido()
    },

    async obtenerFolioSugerido() {
      try {
        const response = await clinicaTrabajo.get('/DelliAudiologia/create')
        this.form.hoja1.folio = response.data.folio
      } catch (error) {
        console.error('No se pudo obtener el folio sugerido:', error)
        this.form.hoja1.folio = ''
      }
    },

    async enviarMensaje() {
      if (!this.mensajeActual.trim()) return

      this.conversacion.push({
        sender: 'user',
        text: this.mensajeActual,
        timestamp: new Date()
      })

      const mensaje = this.mensajeActual
      this.mensajeActual = ''

      try {
        const response = await clinicaTrabajo.post('/DelliAudiologia-consultarIA', {
          mensaje: mensaje,
          paciente_id: this.trabajadorSeleccionado?.id,
          contexto: this.construirContextoIA()
        })

        this.conversacion.push({
          sender: 'ia',
          text: response.data.respuesta || 'No pude procesar tu solicitud.',
          timestamp: new Date()
        })

        if (response.data.campos_completados) {
            Object.entries(response.data.campos_completados).forEach(([hoja, campos]) => {
              this.form[hoja] = { ...this.form[hoja], ...campos }
            })
        }

        this.$nextTick(() => {
          this.$refs.chatContainer.scrollTop = this.$refs.chatContainer.scrollHeight
        })
      } catch (error) {
        console.error('Error enviando mensaje:', error)
        this.conversacion.push({
          sender: 'ia',
          text: 'Disculpa, hubo un error al procesar tu solicitud.',
          timestamp: new Date()
        })
      }
    },

    construirContextoIA() {
      const { hoja1, hoja2, hoja3, hoja4 } = this.form

      // Solo audiometría, vía ósea, enmascarado y PTA; sin valoración ni aptitud (son salidas de la IA)
      const audiometria = sinVacios(Object.fromEntries(
        Object.entries(hoja4).filter(([k]) => /^(audiometria|via_osea|enmascarado)_/.test(k))
      ))

      return {
        hoja1: {
          edad: hoja1.edad,
          puesto: hoja1.puesto,
          antiguedad_empresa_anos: hoja1.antiguedad_empresa_anos,
          antiguedad_empresa_meses: hoja1.antiguedad_empresa_meses,
          antiguedad_puesto_anos: hoja1.antiguedad_puesto_anos,
          antiguedad_puesto_meses: hoja1.antiguedad_puesto_meses,
          empresas_anteriores: hoja1.empresas_anteriores,
        },
        hoja2: {
          riesgo_auditivo: hoja2.riesgo_auditivo,
          duracion_exposicion: hoja2.duracion_exposicion,
          medidas_control: hoja2.medidas_control,
          uso_proteccion: hoja2.uso_proteccion,
          tipo_protector: hoja2.tipo_protector,
          agentes_ototoxicos: hoja2.agentes_ototoxicos,
          farmacos_ototoxicos: hoja2.farmacos_ototoxicos,
          tabaquismo: esSi(hoja2.tabaquismo),
          cigarrillos_dia: hoja2.cigarrillos_dia,
          exposicion_extralaboral: listaMarcados(hoja2, [
            'armas_fuego_caneria', 'niveles_altos_musica', 'lugares_ruidosos_discoteca',
            'automovilismo_motociclismo', 'otros_pasatiempos_ruido',
          ]),
          antecedentes_ototoxicos: listaMarcados(hoja2, [
            'toxicomanias', 'antibioticos', 'diureticos', 'salicilatos',
          ]),
        },
        hoja3: {
          antecedentes: {
            ...booleanos(hoja3, [
              'historia_familiar_perdida', 'covid19', 'resfriado', 'otitis', 'sarampion',
              'paperas', 'meningitis', 'hipertension', 'diabetes', 'uso_aparat', 'vertigo',
              'paracusias_willis', 'paracusias_weber', 'paracusias_negado', 'paracusias_hipo',
              'paracusias_hiper', 'fatiga', 'sensibilidad',
            ]),
            parentesco: hoja3.parentesco,
            observaciones_familia: hoja3.observaciones_familia,
            covid19_obs: hoja3.covid19_obs,
            resfriado_obs: hoja3.resfriado_obs,
            otitis_obs: hoja3.otitis_obs,
          },
          sintomas: {
            ...booleanos(hoja3, [
              'niega_sintomatologia', 'otalgia_der', 'otalgia_izq', 'otorrea_der', 'otorrea_izq',
              'prurito_der', 'prurito_izq', 'otodinia_der', 'otodinia_izq', 'otorragia_der',
              'otorragia_izq', 'autofonia_der', 'autofonia_izq', 'acufenos', 'congestion', 'algiacusia',
            ]),
            descripcion_hipoacusia: hoja3.descripcion_hipoacusia,
            tiempo_evolucion: hoja3.tiempo_evolucion,
          },
          otoscopia: {
            conducto_auditivo_der: hoja3.conducto_auditivo_der,
            conducto_hallazgos_der: hoja3.conducto_hallazgos_der,
            conducto_auditivo_izq: hoja3.conducto_auditivo_izq,
            conducto_hallazgos_izq: hoja3.conducto_hallazgos_izq,
            oido_medio_der: hoja3.oido_medio_der,
            oido_medio_hallazgos_der: hoja3.oido_medio_hallazgos_der,
            oido_medio_izq: hoja3.oido_medio_izq,
            oido_medio_hallazgos_izq: hoja3.oido_medio_hallazgos_izq,
          },
        },
        hoja4: {
          exposicion_14horas: esSi(hoja4.exposicion_14horas),
          pta_der: hoja4.pta_der,
          pta_izq: hoja4.pta_izq,
          pta_promedio: hoja4.pta_promedio,
          clasificacion: hoja4.clasificacion,
          ...audiometria,
        },
        hallazgos_vigilancia: this.hallazgosVigilancia,
      }
    },

    seleccionarArchivo(event) {
      this.archivoSeleccionado = event.target.files[0]
    },

    quitarArchivo() {
      this.archivoSeleccionado = null
      this.$refs.inputArchivo.value = ''
    },

    async guardar() {
      if (!this.form.hoja1.nombre) {
        return notificar('warning', 'Falta el nombre', 'Ingresa el nombre del paciente en la Hoja 1.')
      }
      if (!this.form.hoja4.aptitud) {
        return notificar('warning', 'Falta la aptitud', 'Selecciona la aptitud en la Hoja 4 para poder guardar.')
      }

      this.cargando = true
      try {
        const payload = {
          ...this.form,
          folio: this.folioDelli,
          tipo_evaluacion: 'delli_2026',
          paciente_id: Number(this.pacienteId),
          empresa_cliente_id: this.datosLaboralesActuales?.empresa_cliente_id ?? null,
          puesto_trabajo_id: this.datosLaboralesActuales?.puesto_trabajo_id ?? null,
          ia_recomendado: Object.keys(this.iaCampos).filter(k => this.iaCampos[k] && !this.editadosPorMedico[k]),
        }

        const response = this.fichaId
          ? await clinicaTrabajo.put(`/DelliAudiologia/${this.fichaId}`, payload)
          : await clinicaTrabajo.post('/DelliAudiologia', payload)

        const idGuardado = this.fichaId || response.data.id
        if (!this.fichaId) this.form.hoja1.folio = response.data.folio

        const decision = await Swal.fire({
          icon: 'success',
          title: this.fichaId ? 'Evaluación actualizada' : 'Evaluación guardada',
          text: 'La evaluación se guardó correctamente. ¿Deseas imprimir el reporte?',
          showCancelButton: true,
          confirmButtonText: 'Imprimir reporte',
          cancelButtonText: 'Continuar',
          confirmButtonColor: 'var(--marca-accion)',
          cancelButtonColor: '#6c757d'
        })

        // El clic en el modal cuenta como acción del usuario, así que el navegador no bloquea la pestaña
        if (decision.isConfirmed) {
          window.open(`/DelliAudiologia-imprimir/${idGuardado}`, '_blank')
        }

        if (!this.fichaId) {
          window.location.href = `/FichaDelliAudiologia/${this.pacienteId}?ficha=${idGuardado}`
        }
      } catch (error) {
        console.error('Error guardando:', error)
        await notificar('error', 'Error al guardar la evaluación', error.response?.data?.message || error.message)
      } finally {
        this.cargando = false
      }
    },

    async cancelar() {
      const ok = await confirmarAccion({
        title: '¿Cancelar la evaluación?',
        texto: 'Se perderán los cambios no guardados.',
        confirmText: 'Sí, cancelar',
        cancelText: 'Seguir editando'
      })
      if (ok) window.location.href = '/clinica/audiologia'
    },
    
    programarRecomendacionIA() {
      clearTimeout(this.iaTimer)
      this.iaTimer = setTimeout(() => this.recomendarConIA(), 2000)
    },

    async recomendarConIA() {
      if (!this.audiometriaCompleta) return

      // Si llega un cambio mientras la IA responde, se recalcula al terminar
      if (this.iaCargando) {
        this.recomendacionPendiente = true
        return
      }

      const firma = this.firmaContextoIA
      if (firma === this.ultimaFirmaIA) return

      this.iaCargando = true
      try {
        const response = await clinicaTrabajo.post('/DelliAudiologia-consultarIA', {
          modo: 'recomendar',
          paciente_id: this.pacienteId ? Number(this.pacienteId) : null,
          contexto: this.construirContextoIA()
        })

        const propuestos = response.data.campos_completados?.hoja4 || {}
        const nuevoHoja4 = { ...this.form.hoja4 }

        Object.entries(propuestos).forEach(([campo, valor]) => {
          if (this.editadosPorMedico[campo]) return
          const vacio = v => v === '' || v === null || v === undefined || (Array.isArray(v) && v.length === 0)
          const estaLlenado = !vacio(nuevoHoja4[campo])
          if (estaLlenado && !this.iaCampos[campo]) return

          nuevoHoja4[campo] = valor
          this.iaCampos[campo] = true
        })

         // Si la IA ya no propone el tipo (por ejemplo, se quitó la vía ósea), borra el que ella había puesto
        if (!propuestos.tipo_hipoacusia && this.iaCampos.tipo_hipoacusia && !this.editadosPorMedico.tipo_hipoacusia) {
          nuevoHoja4.tipo_hipoacusia = ''
          this.iaCampos.tipo_hipoacusia = false
        }

        this.form.hoja4 = nuevoHoja4
        this.snapshotHoja4 = JSON.parse(JSON.stringify(nuevoHoja4))
        this.ultimaFirmaIA = firma
        this.iaAdvertencias = response.data.advertencias || []
      } catch (error) {
        console.error('Error en recomendación IA:', error)
      } finally {
        this.iaCargando = false
        if (this.recomendacionPendiente) {
          this.recomendacionPendiente = false
          this.programarRecomendacionIA()
        }
      }
    },

    async cargarFicha(id) {
      this.cargando = true
      try {
        const response = await clinicaTrabajo.get(`/DelliAudiologia/${id}`)
        const registro = response.data.data
        const datos = registro.datos || {}

        this.fichaId = registro.id
        this.pacienteId = registro.paciente_id
        this.form.hoja1 = { ...this.form.hoja1, ...(datos.hoja1 || {}) }
        this.form.hoja2 = { ...this.form.hoja2, ...(datos.hoja2 || {}) }
        this.form.hoja3 = { ...this.form.hoja3, ...(datos.hoja3 || {}) }
        this.form.hoja4 = { ...this.form.hoja4, ...(datos.hoja4 || {}) }
        // Si la ficha es antigua y trae texto o null, lo convierte a lista vacía
        this.form.hoja4.recomendaciones = Array.isArray(this.form.hoja4.recomendaciones)
          ? this.form.hoja4.recomendaciones
          : []
        this.form.hoja1.folio = registro.folio

        // Lo guardado no cuenta como edición del médico ni como propuesta de la IA
        this.snapshotHoja4 = JSON.parse(JSON.stringify(this.form.hoja4))
        this.$nextTick(() => {
          this.ultimaFirmaIA = this.firmaContextoIA
        })
      } catch (error) {
        console.error('Error al cargar la ficha:', error)
        await notificar('error', 'Error al cargar la ficha', error.response?.data?.message || error.message)
        window.location.href = '/FichaDelliAudiologia'
      } finally {
        this.cargando = false
      }
    },

    imprimir() {
      if (!this.fichaId) {
        return notificar('warning', 'Guarda primero', 'El reporte se genera a partir de una evaluación guardada.')
      }
      window.open(`/DelliAudiologia-imprimir/${this.fichaId}`, '_blank')
    },
    irAHoja(numero) {
      const pestana = document.querySelector(`a[href="#hoja${numero}"]`)
      if (!pestana) {
        console.warn(`No se encontró la pestaña de la hoja ${numero}`)
        return
      }
      if (window.jQuery && window.jQuery.fn.tab) {
        window.jQuery(pestana).tab('show')
      } else {
        pestana.click()
      }
      this.hojaActiva = numero
      this.$nextTick(() => {
        const barra = document.querySelector('.nav-tabs')
        if (barra) barra.scrollIntoView({ behavior: 'smooth', block: 'start' })
      })
    },
  },

  async mounted() {
    // 1. OBTENER EL ID DE LA URL AUTOMÁTICAMENTE
    // Intenta tomarlo de Vue Router, si no, lo extrae de la URL del navegador (ej: "/FichaDelliAudiologia/4" -> "4")
    this.pacienteId = this.$route?.params?.id || window.location.pathname.split('/').pop();

    // 2. SI HAY UN ID, CARGAMOS LOS DATOS DEL PACIENTE
    if (this.pacienteId && this.pacienteId !== 'FichaDelliAudiologia') {
      await this.obtenerPacientes();
    } else {
  
    }
    
    // ESTA PARTE SIRVE COMO PARTE DONDE SE CARGAN LOS DATOS DE LA FICHA AUDIOLOGIA HISTORIA CLINICA///
    const fichaParam = new URLSearchParams(window.location.search).get('ficha')
      if (fichaParam) {
        await this.cargarFicha(fichaParam)
      }

   // Folio sugerido por el servidor solo para registros nuevos
    if (!this.fichaId && !this.form.hoja1.folio) {
      await this.obtenerFolioSugerido()
    }

    // Inicializar valores por defecto para nuevos campos
    this.form.hoja2.toxicomanias = this.form.hoja2.toxicomanias || false
    this.form.hoja2.antibioticos = this.form.hoja2.antibioticos || false
    this.form.hoja2.diureticos = this.form.hoja2.diureticos || false
    this.form.hoja2.salicilatos = this.form.hoja2.salicilatos || false
    this.form.hoja2.armas_fuego_caneria = this.form.hoja2.armas_fuego_caneria || false
    this.form.hoja2.niveles_altos_musica = this.form.hoja2.niveles_altos_musica || false
    this.form.hoja2.lugares_ruidosos_discoteca = this.form.hoja2.lugares_ruidosos_discoteca || false
    this.form.hoja2.automovilismo_motociclismo = this.form.hoja2.automovilismo_motociclismo || false
    this.form.hoja2.otros_pasatiempos_ruido = this.form.hoja2.otros_pasatiempos_ruido || false

    this.form.hoja3.sarampion = this.form.hoja3.sarampion || false
    this.form.hoja3.hipertension = this.form.hoja3.hipertension || false
    this.form.hoja3.paperas = this.form.hoja3.paperas || false
    this.form.hoja3.meningitis = this.form.hoja3.meningitis || false
    this.form.hoja3.diabetes = this.form.hoja3.diabetes || false
    this.form.hoja3.enfermedad1 = this.form.hoja3.enfermedad1 || false
    this.form.hoja3.enfermedad2 = this.form.hoja3.enfermedad2 || false
    this.form.hoja3.uso_aparat = this.form.hoja3.uso_aparat || false
    this.form.hoja3.ninguna_otitis = this.form.hoja3.ninguna_otitis || false
    this.form.hoja3.vertigo = this.form.hoja3.vertigo || false
    this.form.hoja3.paracusias_willis = this.form.hoja3.paracusias_willis || false
    this.form.hoja3.paracusias_weber = this.form.hoja3.paracusias_weber || false
    this.form.hoja3.paracusias_negado = this.form.hoja3.paracusias_negado || false
    this.form.hoja3.paracusias_hipo = this.form.hoja3.paracusias_hipo || false
    this.form.hoja3.paracusias_hiper = this.form.hoja3.paracusias_hiper || false
    this.form.hoja3.fatiga = this.form.hoja3.fatiga || false
    this.form.hoja3.sensibilidad = this.form.hoja3.sensibilidad || false
    this.form.hoja3.examen_otoscopico = this.form.hoja3.examen_otoscopico || ''
    this.form.hoja3.patron = this.form.hoja3.patron || ''

    this.form.hoja4.valoracion = this.form.hoja4.valoracion || ''
    this.snapshotHoja4 = JSON.parse(JSON.stringify(this.form.hoja4))
  },

  beforeUnmount() {
    clearTimeout(this.iaTimer)
  },

  watch: {
    firmaContextoIA(nueva) {
      if (nueva !== this.ultimaFirmaIA) this.programarRecomendacionIA()
    },
    'form.hoja4': {
      deep: true,
      handler(nuevo) {
        const anterior = this.snapshotHoja4 || {}
        const cambiados = Object.keys(nuevo).filter(
          k => JSON.stringify(nuevo[k]) !== JSON.stringify(anterior[k])
        )

        cambiados.forEach(k => {
          if (CAMPOS_IA.includes(k)) {
            this.editadosPorMedico[k] = true
            delete this.iaCampos[k]
          }
        })

        this.snapshotHoja4 = JSON.parse(JSON.stringify(nuevo))
      }
    }
  },
}
</script>

<style scoped>
.master-ficha-audiologica-delli {
  background: #f8f9fa;
  padding: 15px;
  border-radius: 8px;
}

/* Chat styling */
.direct-chat-msg {
  margin-right: 0;
  margin-left: 0;
}

.direct-chat-infos {
  display: block;
  margin-bottom: 5px;
}

.direct-chat-name {
  font-weight: 600;
}

.direct-chat-text {
  display: block;
  padding: 5px 10px;
  border-radius: 5px;
  position: relative;
}

.direct-chat-text.bg-primary {
  background-color: var(--marca-accion) !important;
  color: white !important;
}

.direct-chat-text.bg-white {
  background-color: white !important;
  border: 1px solid #ddd !important;
  color: #333 !important;
}

.right .direct-chat-text {
  margin-left: 20px;
  background-color: #f8f9fa !important;
  border-color: #eee !important;
}

.progress {
  background-color: #e9ecef;
}

.progress-bar {
  background-color: var(--marca-accion);
  transition: width 0.3s ease;
}

/* Tabs styling */
.nav-tabs {
  border-bottom: 2px solid #dee2e6;
}

.nav-tabs .nav-link {
  color: #495057;
  border: none;
  border-bottom: 3px solid transparent;
  font-weight: 500;
  transition: all 0.3s ease;
}

.nav-tabs .nav-link:hover {
  color: var(--marca-accion);
  border-bottom-color: var(--marca-accion);
}

.nav-tabs .nav-link.active {
  color: #fff;
  background: var(--marca-encabezado, linear-gradient(135deg, #5F6E7E 0%, #4A5568 100%));
  border-bottom: 3px solid var(--marca-accion);
  border-radius: 4px 4px 0 0;
}

.tab-content {
  background: #fff;
  border-radius: 0 0 8px 8px;
  padding: 20px;
  margin-bottom: 20px;
  min-height: 400px;
}

.tab-pane {
  animation: fadeIn 0.3s ease-in-out;
}

@keyframes fadeIn {
  from {
    opacity: 0;
  }
  to {
    opacity: 1;
  }
}

.card-footer {
  border-top: 1px solid #dee2e6;
  display: flex;
  gap: 10px;
  padding: 15px;
}

.btn {
  min-width: 120px;
}
</style>