<template>

    <div 
        class="card card-primary card-outline shadow-sm"
        @dragover.prevent="arrastrandoArchivo = true"
        @dragleave.prevent="arrastrandoArchivo = false"
        @drop.prevent="manejarDrop"
        :class="{ 'border-primary shadow': arrastrandoArchivo }"
    >
        <!-- HEADER -->
        <div class="card-header">

            <h3 class="card-title">

                <i class="fas fa-microphone-alt text-danger"></i>

                Consulta en Tiempo Real

            </h3>

            <div class="card-tools d-flex align-items-center">

                <!-- Antes siempre visible; ahora refleja el estado real del micrófono -->
                <span v-if="escuchando" class="badge badge-success mr-2">

                    🤖 IA escuchando

                </span>

                <!-- Estado final: reemplaza al botón una vez que la conversación se cortó -->
                <span v-if="consultaFinalizada" class="badge badge-secondary">
                    <i class="fas fa-lock mr-1"></i> Consulta finalizada
                </span>

            </div>

        </div>

        <!-- BODY -->
        <div class="card-body p-0">

            <div
                ref="chatContainer"
                class="direct-chat-messages p-3"
                style="height:450px; overflow-y:auto;"
            >

                <!-- MENSAJES -->
                <div
                    v-for="(msg,index) in mensajes"
                    :key="index"
                    class="mb-3"
                >

                    <!-- MÉDICO -->
                    <div
                        v-if="msg.tipo === 'medico'"
                        class="direct-chat-msg"
                    >

                        <div class="direct-chat-infos clearfix">

                            <span class="direct-chat-name float-left">

                                👨‍⚕️ Médico

                            </span>

                        </div>

                        <div class="direct-chat-text bg-primary">

                            {{ msg.texto }}

                        </div>

                    </div>

                    <!-- PACIENTE -->
                    <div
                        v-if="msg.tipo === 'paciente'"
                        class="direct-chat-msg right"
                    >

                        <div class="direct-chat-infos clearfix">

                            <span class="direct-chat-name float-right">

                                🧑 Paciente

                            </span>

                        </div>

                        <div class="direct-chat-text">

                            <i v-if="msg.archivo" class="fas fa-paperclip mr-1"></i>
                            <i v-if="msg.voz" class="fas fa-microphone mr-1"></i>

                            {{ msg.texto }}

                        </div>

                    </div>

                    <!-- IA -->
                    <div
                        v-if="msg.tipo === 'ia'"
                        class="direct-chat-msg"
                    >

                        <div class="direct-chat-infos clearfix">

                            <span
                                class="direct-chat-name float-left text-primary"
                            >

                                🤖 IA Clínica

                            </span>

                        </div>

                        <div
                            class="direct-chat-text"
                            :class="msg.error ? 'bg-danger text-white' : 'bg-light'"
                        >

                            {{ msg.texto }}

                        </div>

                    </div>

                    <!-- SISTEMA (ej. aviso de conversación finalizada) -->
                    <div
                        v-if="msg.tipo === 'sistema'"
                        class="text-center"
                    >
                        <span class="badge badge-secondary" style="font-size:12px;">
                            {{ msg.texto }}
                        </span>
                    </div>

                </div>

            </div>

        </div>

       <!-- FOOTER -->
        <div class="card-footer">

            <!-- AVISO: consulta no inicializada -->
            <div
                v-if="!consultaId"
                class="alert alert-warning py-1 px-2 mb-2"
                style="font-size:13px;"
            >
                ⚠️ No se pudo inicializar la consulta. Los mensajes no se enviarán hasta reconectar.
                <button
                    class="btn btn-sm btn-link p-0 ml-1"
                    @click="iniciarConsulta"
                >
                    Reintentar
                </button>
            </div>

            <!-- AVISO: conversación finalizada -->
            <div
                v-if="consultaFinalizada"
                class="alert alert-secondary py-1 px-2 mb-2"
                style="font-size:13px;"
            >
                <i class="fas fa-lock mr-1"></i>
                Esta conversación ya fue finalizada. No se pueden enviar más mensajes.
            </div>

            <!-- PREVIEW DE ARCHIVO SELECCIONADO -->
            <div
                v-if="archivoSeleccionado"
                class="alert alert-light border py-1 px-2 mb-2 d-flex justify-content-between align-items-center"
                style="font-size:13px;"
            >
                <span>
                    <i class="fas fa-paperclip mr-1"></i>
                    {{ archivoSeleccionado.name }}
                    ({{ (archivoSeleccionado.size / 1024 / 1024).toFixed(2) }} MB)
                </span>

                <button
                    class="btn btn-sm btn-link text-danger p-0"
                    :disabled="subiendoArchivo"
                    @click="quitarArchivo"
                >
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <!-- BARRA TIPO WHATSAPP -->
            <div class="d-flex align-items-end whatsapp-input-bar">

                <!-- TEXTAREA FLEXIBLE (ocupa el espacio central) -->
                <div class="flex-grow-1 position-relative">
                    <textarea
                        ref="mensajeInput"
                        class="form-control mensaje-whatsapp"
                        :placeholder="escuchando ? 'Escuchando...' : 'Escribe un mensaje...'"
                        v-model="nuevoMensaje"
                        :disabled="enviando || !consultaId || consultaFinalizada"
                        rows="1"
                        @input="autoResize"
                        @keydown.enter.exact.prevent="enviarTodo"
                    ></textarea>
                </div>

                <!-- CONTENEDOR DE ACCIONES (Finalizar, Micrófono, Adjuntar, Enviar) -->
                <div class="d-flex align-items-center ml-2 mb-1 gap-1">

                    <!-- BOTÓN FINALIZAR (movido desde el header) -->
                    <button
                        v-if="!consultaFinalizada"
                        type="button"
                        class="btn-finalizar-inline"
                        title="Finalizar y cortar esta conversación"
                        :disabled="!consultaId || finalizando"
                        @click="abrirModalFinalizar"
                    >
                        <span v-if="finalizando">
                            <i class="fas fa-spinner fa-spin"></i>
                        </span>
                        <span v-else>
                            <i class="fas fa-stop-circle"></i> Finalizar
                        </span>
                    </button>

                    <span v-if="!consultaFinalizada" class="action-divider"></span>

                    <!-- BOTÓN MICRÓFONO -->
                    <button
                        class="btn btn-icon"
                        :class="escuchando ? 'btn-danger text-white' : 'btn-light text-secondary'"
                        type="button"
                        :title="escuchando ? 'Detener escucha' : 'Escuchar'"
                        :disabled="enviando || subiendoArchivo || !consultaId || consultaFinalizada"
                        @click="toggleEscucha"
                    >
                        <i class="fas fa-microphone-alt"></i>
                    </button>

                    <!-- INPUT ARCHIVO OCULTO -->
                    <input
                        ref="inputArchivo"
                        type="file"
                        class="d-none"
                        accept=".pdf,.doc,.docx,.jpg,.jpeg,.png"
                        @change="seleccionarArchivo"
                    >

                    <!-- BOTÓN ADJUNTAR -->
                    <button
                        class="btn btn-icon btn-light text-secondary"
                        type="button"
                        title="Adjuntar PDF, Word o imagen"
                        :disabled="enviando || subiendoArchivo || !consultaId || consultaFinalizada"
                        @click="$refs.inputArchivo.click()"
                    >
                        <i class="fas fa-paperclip"></i>
                    </button>

                    <!-- BOTÓN ENVIAR -->
                    <button
                        class="btn btn-primary rounded-circle d-flex align-items-center justify-content-center shadow-sm"
                        style="width: 38px; height: 38px;"
                        :disabled="enviando || subiendoArchivo || !consultaId || consultaFinalizada || (!nuevoMensaje && !archivoSeleccionado)"
                        @click="enviarTodo"
                        :title="archivoSeleccionado ? 'Enviar archivo' : 'Enviar mensaje'"
                    >
                        <span v-if="enviando || subiendoArchivo">
                            <i class="fas fa-spinner fa-spin fa-sm"></i>
                        </span>
                        <span v-else>
                            <i class="fas fa-paper-plane fa-sm"></i>
                        </span>
                    </button>

                </div>

            </div>

            <!-- SÍNTOMAS -->
            <div class="mt-4">
                <h6 class="font-weight-bold text-primary">
                    🤖 Síntomas detectados
                </h6>
                <span
                    v-if="sintomas.length === 0"
                    class="text-muted"
                    style="font-size:13px;"
                >
                    Aún no se detectaron síntomas.
                </span>
                <span
                    v-for="(sintoma,index) in sintomas"
                    :key="index"
                    class="badge badge-warning mr-2 mb-2"
                >
                    {{ sintoma }}
                </span>
            </div>

        </div>

        <!-- MODAL DE CONFIRMACIÓN: CORTAR CONVERSACIÓN -->
        <transition name="modal-fade">
            <div v-if="mostrarModalFinalizar" class="modal-overlay" @click.self="cerrarModalFinalizar">
                <div class="modal-confirm">

                    <div class="modal-confirm-icon">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>

                    <h5 class="modal-confirm-title">¿Finalizar la conversación?</h5>
                    <p class="modal-confirm-text">
                        Al cortar la conversación ya no podrás enviar más mensajes
                        ni adjuntar archivos en esta consulta. Esta acción no se puede deshacer.
                    </p>

                    <div v-if="errorFinalizar" class="modal-confirm-error">
                        <i class="fas fa-times-circle mr-1"></i>
                        {{ errorFinalizar }}
                    </div>

                    <div class="modal-confirm-actions">
                        <button
                            type="button"
                            class="btn-modal btn-modal-secundario"
                            :disabled="finalizando"
                            @click="cerrarModalFinalizar"
                        >
                            Cancelar
                        </button>
                        <button
                            type="button"
                            class="btn-modal btn-modal-peligro"
                            :disabled="finalizando"
                            @click="finalizarConversacion"
                        >
                            <span v-if="finalizando">
                                <i class="fas fa-spinner fa-spin"></i> Finalizando...
                            </span>
                            <span v-else>
                                <i class="fas fa-stop-circle"></i> Sí, finalizar
                            </span>
                        </button>
                    </div>

                </div>
            </div>
        </transition>

    </div>

</template>

<script>
import axios from 'axios'
var route = document.querySelector("[name=route]").value //Esta linea sirve para las rutas parametrizadas //

var urlConsultaIA = route + '/consultaIA'; //Se consume la ruta de la API que se encuentra en el archivo web//
var urlArchivoIA = route + '/consultaIA/archivo'; //Endpoint de subida de archivos - mismo prefijo que urlConsultaIA//

// Endpoint que realmente persiste el cierre de la consulta:
// POST /consultaIA/{consultaId}/finalizar -> ConsultaIAController@finalizarConsulta
// (confirmado en routes/web.php, ver también finalizarConsulta() en el
// controlador: solo marca consultas.estado_consulta = 'finalizada').
//
// FIX: antes esto apuntaba a `route + '/consultas'` y se llamaba con
// axios.patch(`${urlFinalizarConsulta}/${consultaId}`, {estado_consulta:
// 'finalizada'}). Esa ruta cae en ConsultaController@update (el resource
// genérico de /consultas), que responde 200 pero NO actualiza
// estado_consulta de forma confiable — por eso el frontend se
// comportaba como si hubiera finalizado (mensaje "conversación
// finalizada", evento emitido) pero en la base de datos la consulta
// seguía en 'en_proceso', el paciente no desaparecía de la lista de
// espera, y al recargar volvía a mostrar el mismo paciente en vez de
// avanzar al siguiente (o de disparar el aviso de "no hay más
// pacientes" cuando era el único).
var urlFinalizarConsulta = urlConsultaIA; // = route + '/consultaIA'

const FORMATOS_PERMITIDOS = [
    'application/pdf',
    'application/msword',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'image/jpeg',
    'image/png'
]

const TAMANIO_MAXIMO_MB = 15

export default {
    props: {
        // Recibido desde ConsultaInteligente.vue. El backend exige
        // paciente_id en /consultaIA, por eso es obligatorio aquí.
        pacienteId: {
            type: [String, Number],
            required: true
        }
    },
    data() {

        return {

            consultaId: null,
            nuevoMensaje: '',
            sintomas: [],
            mensajes: [],
            enviando: false,

            archivoSeleccionado: null,
            subiendoArchivo: false,
            arrastrandoArchivo: false, // para resaltar el borde del chat cuando se arrastra un archivo

            // --- Reconocimiento de voz ---
            escuchando: false,
            recognition: null,
            bufferVoz: '',        // texto ya confirmado dictado por voz

            // --- Cortar conversación ---
            mostrarModalFinalizar: false,
            finalizando: false,
            consultaFinalizada: false,
            errorFinalizar: '',

            // [{diagnostico, porcentaje}, ...] ya emitidos en esta consulta
            diagnosticosAcumulados: []

        }

    },
    mounted() {
        this.iniciarConsulta()
    },

    beforeDestroy() {
        this.detenerEscucha()
    },
    // Vue 3: si el proyecto corre en Vue 3 puro, este hook cubre la
    // limpieza (beforeDestroy queda como alias para Vue 2 / compat).
    beforeUnmount() {
        this.detenerEscucha()
    },

    methods: {

        async iniciarConsulta(){
            try{
                const response = await axios.post( 
                    urlConsultaIA,
                    {
                        iniciar_consulta: true,
                        paciente_id: this.pacienteId
                    }
                )
                this.consultaId = response.data.consulta_id
                this.$emit('actualizarConsultaId', this.consultaId)
                console.log('Consulta ID:', this.consultaId)
                console.log(response.data)
                if (response.data.reanudada) {
                    await this.cargarSesionPrevia()
                }
            }catch(error){
                console.error('Error al iniciar consulta:', error)
                this.consultaId = null
            }
        },
        autoResize() {
            this.$nextTick(() => {
                const textarea = this.$refs.mensajeInput
                if (!textarea) return
                // Reinicia para calcular correctamente
                textarea.style.height = 'auto'
                // Crece según el contenido
                textarea.style.height =
                    Math.min(textarea.scrollHeight, 120) + 'px'

            })

        },
        manejarDrop(e) {
            this.arrastrandoArchivo = false

            if (!this.consultaId || this.consultaFinalizada || this.subiendoArchivo || this.enviando) return

            const files = e.dataTransfer.files
            if (!files || files.length === 0) return

            const file = files[0] // Tomamos el primer archivo

            // Validaciones (usando tus constantes existentes)
            if (!FORMATOS_PERMITIDOS.includes(file.type)) {
                alert('Formato no permitido. Usa PDF, Word (doc/docx) o imagen (jpg/png).')
                return
            }

            if (file.size / 1024 / 1024 > TAMANIO_MAXIMO_MB) {
                alert(`El archivo supera el límite de ${TAMANIO_MAXIMO_MB}MB.`)
                return
            }

            // Asignamos el archivo y disparamos la subida automática
            this.archivoSeleccionado = file
            this.subirArchivo()
        },

        /**
         * Combina los síntomas ya acumulados en la consulta con los
         * detectados en el mensaje más reciente, evitando duplicados
         * (comparación insensible a mayúsculas/espacios). Se conserva
         * la redacción del primer síntoma detectado en cada caso.
         */
        combinarSintomas(actuales, nuevos) {
            const combinados = [...actuales]
            const normalizados = new Set(
                actuales.map(s => s.trim().toLowerCase())
            )

            nuevos.forEach(sintoma => {
                const clave = sintoma.trim().toLowerCase()
                if (!normalizados.has(clave)) {
                    normalizados.add(clave)
                    combinados.push(sintoma)
                }
            })

            return combinados
        },

        async cargarSesionPrevia() {
            try {
                const response = await axios.get(`${urlConsultaIA}/${this.consultaId}/sesion`)
                if (!response.data.success) return

                const { transcripciones, sintomas } = response.data

                transcripciones.forEach(t => {
                    this.mensajes.push({
                        tipo: 'paciente',
                        texto: t.mensaje
                    })
                    if (t.analizado_ia && t.observaciones_ia) {
                        this.mensajes.push({
                            tipo: 'ia',
                            texto: t.observaciones_ia
                        })
                    }
                })

                this.sintomas = sintomas || []
                this.$emit('actualizarSintomas', this.sintomas)

                this.mensajes.push({
                    tipo: 'sistema',
                    texto: 'Consulta reanudada — se recuperó el historial previo.'
                })

                this.scrollBottom()
            } catch (error) {
                console.error('Error al cargar la sesión previa:', error)
            }
        },

        // Nuevo método, junto a combinarSintomas()
        formatearDiagnosticosProbables(iaData) {
            const lista = Array.isArray(iaData?.diagnosticos_probables) ? iaData.diagnosticos_probables : []
            if (lista.length === 0) return iaData?.diagnostico_probable || null

            const fmt = dp => dp.porcentaje ? `${dp.diagnostico} (${dp.porcentaje}%)` : dp.diagnostico
            const rondas = [...new Set(lista.map(d => d.ronda || 1))].sort((a, b) => a - b)

            if (rondas.length === 1) return lista.map(fmt).join(', ')

            return rondas.map((r, i) => {
                const grupo = lista.filter(d => (d.ronda || 1) === r).map(fmt).join(', ')
                const etiqueta = i === 0
                    ? 'Cuadro inicial'
                    : `Síntomas agregados${rondas.length > 2 ? ' #' + i : ''}`
                return `${etiqueta}: ${grupo}`
            }).join('\n')
        },

        /**
         * Punto de entrada único del botón de enviar (y del Enter en el
         * textarea).
         *
         * HISTORIAL DE ESTE MÉTODO:
         * - Antes: `archivoSeleccionado ? subirArchivo() : enviarMensaje()`,
         *   un ternario que solo ejecutaba UNA de las dos funciones — si
         *   había texto Y archivo, el texto se perdía sin enviarse.
         * - Después: se mandaban ambos con `await` en secuencia
         *   (texto, luego archivo), pero eso DUPLICABA el tiempo total de
         *   espera (~1 min del texto + ~1 min del archivo = ~2 min),
         *   dando la impresión de que el archivo nunca llegaba a subirse.
         *
         * AHORA: cuando hay texto Y archivo a la vez, se procesa PRIMERO
         * el archivo (subida + análisis de Gemini) y, cuando termina, se
         * envía el texto incluyendo el resultado del archivo como
         * contexto adicional (para que la IA razone ambos juntos). El
         * chat solo muestra a la IA respondiendo UNA vez, con el
         * diagnóstico ya integrando archivo + texto — no dos burbujas de
         * IA por separado.
         *
         * Si solo hay texto, o solo hay archivo, se comporta igual que
         * antes (una sola llamada, un solo mensaje del paciente).
         */
        async enviarTodo() {

            const hayTexto = this.nuevoMensaje.trim() !== ''
            const hayArchivo = !!this.archivoSeleccionado

            if (!hayTexto && !hayArchivo) return

            // Caso simple: solo uno de los dos -> comportamiento normal
            if (hayArchivo && !hayTexto) {
                await this.subirArchivo()
                return
            }

            if (hayTexto && !hayArchivo) {
                await this.enviarMensaje()
                return
            }

            // Caso combinado: archivo + texto -> primero el archivo,
            // luego el texto (usando el resultado del archivo como
            // contexto), y una sola respuesta final de la IA.
            await this.enviarArchivoYTextoJuntos()
        },

        /**
         * Sube el archivo, espera su análisis, y luego envía el texto del
         * paciente pidiéndole a la IA que lo interprete EN CONJUNTO con lo
         * ya extraído del archivo (se lo mandamos como contexto extra
         * dentro de la transcripción). Al final deja en el chat:
         * 1) burbuja del paciente con el archivo
         * 2) burbuja del paciente con el texto
         * 3) UNA sola burbuja de la IA con el diagnóstico combinado
         */
        async enviarArchivoYTextoJuntos() {

            if (!this.consultaId || this.enviando || this.subiendoArchivo || this.consultaFinalizada) return

            const archivo = this.archivoSeleccionado
            const nombreArchivo = archivo.name
            const mensajePaciente = this.nuevoMensaje.trim()

            this.subiendoArchivo = true
            this.enviando = true

            // Limpiar inputs de inmediato (igual que antes)
            this.archivoSeleccionado = null
            this.$refs.inputArchivo.value = ''
            this.nuevoMensaje = ''
            this.$nextTick(() => {
                const textarea = this.$refs.mensajeInput
                if (textarea) textarea.style.height = '42px'
            })

            // BURBUJA 1: archivo del paciente
            this.mensajes.push({
                tipo: 'paciente',
                texto: `Archivo adjunto: ${nombreArchivo}`,
                archivo: true
            })
            this.scrollBottom()

            // BURBUJA 2: texto del paciente
            this.mensajes.push({
                tipo: 'paciente',
                texto: mensajePaciente
            })
            this.scrollBottom()

            // BURBUJA 3: una sola respuesta de la IA (se va actualizando)
            const idxAnalizando = this.mensajes.push({
                tipo: 'ia',
                texto: 'IA leyendo el archivo...'
            }) - 1
            this.scrollBottom()

            try {

                // --- PASO 1: subir y analizar el archivo ---
                const formData = new FormData()
                formData.append('consulta_id', this.consultaId)
                formData.append('paciente_id', this.pacienteId)
                formData.append('archivo', archivo)
                formData.append('diagnosticos_previos', JSON.stringify(this.diagnosticosAcumulados))
                formData.append('sintomas', JSON.stringify(this.sintomas))

                const respArchivo = await axios.post(urlArchivoIA, formData, {
                    headers: { 'Content-Type': 'multipart/form-data' }
                })

                if (!respArchivo.data.success) {
                    this.mensajes[idxAnalizando].texto = `⚠️ ${respArchivo.data.error || 'No se pudo procesar el archivo.'}`
                    this.mensajes[idxAnalizando].error = true
                    this.$emit('marcarErrorIa')
                    return
                }

                // Avisamos al padre para que refresque ArchivosClinicos.vue
                this.$emit('archivoSubido')

                this.diagnosticosAcumulados = respArchivo.data.ia_data?.diagnosticos_probables || this.diagnosticosAcumulados
                this.sintomas = this.combinarSintomas(this.sintomas,respArchivo.data.ia_data?.sintomas || [])

                const diagnosticoArchivo = respArchivo.data.ia_data?.diagnostico_probable || ''
                
                this.mensajes[idxAnalizando].texto = 'IA analizando el mensaje junto con el archivo...'
                this.scrollBottom()

                // --- PASO 2: mandar el texto, dándole a la IA el
                // resultado del archivo como contexto adicional, para
                // que el análisis final integre ambos ---
                const contextoArchivo = diagnosticoArchivo
                    ? `[Contexto del archivo "${nombreArchivo}" ya analizado: ${diagnosticoArchivo}]\n\n`
                    : `[El paciente también adjuntó el archivo "${nombreArchivo}"]\n\n`

                const respTexto = await axios.post(
                    urlConsultaIA,
                    {
                        consulta_id: this.consultaId,
                        paciente_id: this.pacienteId,
                        transcripcion: contextoArchivo + mensajePaciente,
                        sintomas: this.sintomas,
                        diagnosticos_previos: this.diagnosticosAcumulados
                    }
                )

                if (respTexto.data.success) {

                    const sintomasNuevos = respTexto.data.ia_data.sintomas || []
                    this.sintomas = this.combinarSintomas(this.sintomas, sintomasNuevos)

                    this.$emit('actualizarIaData', respTexto.data.ia_data)
                    this.$emit('actualizarSintomas', this.sintomas)
                    
                    // El backend ya devuelve la lista fusionada (previos + nuevos)
                   this.diagnosticosAcumulados = respTexto.data.ia_data.diagnosticos_probables || this.diagnosticosAcumulados
                    const textoDx = this.formatearDiagnosticosProbables(respTexto.data.ia_data)
                    this.mensajes[idxAnalizando].texto = textoDx
                        ? `Diagnósticos probables (según ${nombreArchivo} y el mensaje): ${textoDx}`
                        : 'Análisis completado.'

                } else {

                    console.error('Backend reportó error:', respTexto.data.error)
                    this.mensajes[idxAnalizando].texto = '⚠️ No se pudo completar el análisis del mensaje. Intentá de nuevo.'
                    this.mensajes[idxAnalizando].error = true
                    this.$emit('marcarErrorIa')
                }

            } catch (error) {

                console.error('Error al procesar archivo + texto:', error)

                const mensajeError = error.response?.data?.error
                    || 'Error al conectar con la IA. Intentá de nuevo.'

                this.mensajes[idxAnalizando].texto = `⚠️ ${mensajeError}`
                this.mensajes[idxAnalizando].error = true
                this.$emit('marcarErrorIa')

            } finally {
                this.subiendoArchivo = false
                this.enviando = false
                this.scrollBottom()
            }
        },

        async enviarMensaje() {

            if(this.nuevoMensaje === '' || !this.consultaId || this.enviando || this.consultaFinalizada) return

            this.enviando = true

            // GUARDAR MENSAJE
            const mensajePaciente = this.nuevoMensaje
            const vinoDeVoz = this.bufferVoz.trim().length > 0
            this.bufferVoz = '' // listo para la próxima dictada, sin arrastrar texto ya enviado

            // MENSAJE PACIENTE
            this.mensajes.push({

                tipo: 'paciente',
                texto: mensajePaciente,
                voz: vinoDeVoz

            })

            // LIMPIAR INPUT
          this.nuevoMensaje = ''
            this.$nextTick(() => {
                const textarea = this.$refs.mensajeInput
                if(textarea){
                    textarea.style.height = '42px'
                }
            })
            this.scrollBottom()

            // ESPERAR RESPUESTA REAL DE LA IA
            await new Promise(resolve => {
                setTimeout(async() => {

                    // Guardamos el índice del mensaje "analizando..." para poder reemplazarlo
                    const idxAnalizando = this.mensajes.push({

                        tipo: 'ia',
                        texto: 'IA analizando síntomas clínicos...'

                    }) - 1

                    this.scrollBottom()

                    try{
                        const response = await axios.post(
                            urlConsultaIA,
                            {
                                consulta_id: this.consultaId,
                                paciente_id: this.pacienteId,
                                transcripcion: mensajePaciente,
                                sintomas: this.sintomas,
                                diagnosticos_previos: this.diagnosticosAcumulados
                            }
                        )
                        console.log('Uso de tokens IA:', response.data.ia_data?.debug_usage)

                        if(response.data.success) {

                            // SÍNTOMAS DETECTADOS EN ESTE MENSAJE
                            const sintomasNuevos = response.data.ia_data.sintomas || []

                            // ACUMULAMOS con los ya detectados en mensajes anteriores
                            // (antes esto se sobrescribía y se perdía contexto clave,
                            // ej: "accidente"/"dolor de pecho" del primer mensaje se
                            // perdían al llegar "dificultad para respirar" en el segundo)
                            this.sintomas = this.combinarSintomas(this.sintomas, sintomasNuevos)

                            // ENVIAR AL PADRE EL RESULTADO COMPLETO DE LA IA
                            this.$emit('actualizarIaData', response.data.ia_data)
                            this.$emit('actualizarSintomas', this.sintomas)

                            // El backend ya devuelve la lista fusionada (previos + nuevos)
                            this.diagnosticosAcumulados = response.data.ia_data.diagnosticos_probables || this.diagnosticosAcumulados

                            // REEMPLAZAR MENSAJE "analizando..." POR EL DIAGNÓSTICO REAL
                            const textoDx = this.formatearDiagnosticosProbables(response.data.ia_data)
                            this.mensajes[idxAnalizando].texto = textoDx
                                ? `Diagnósticos probables: ${textoDx}`
                                : 'Análisis completado.'

                        } else {

                            console.error('Backend reportó error:', response.data.error)

                            this.mensajes[idxAnalizando].texto = '⚠️ No se pudo completar el análisis. Intentá de nuevo.'
                            this.mensajes[idxAnalizando].error = true

                            // AVISAR AL PADRE QUE HUBO ERROR
                            this.$emit('marcarErrorIa')

                        }

                    }catch(error){

                        console.error('Error al consultar IA:', error)

                        this.mensajes[idxAnalizando].texto = '⚠️ Error al conectar con la IA. Reintentá en unos segundos.'
                        this.mensajes[idxAnalizando].error = true

                        // AVISAR AL PADRE QUE HUBO ERROR
                        this.$emit('marcarErrorIa')

                    }finally{
                        this.enviando = false
                    }

                    this.scrollBottom()
                    resolve()

                },1000)
            })
        },

        /**
         * Valida y guarda el archivo elegido en el input oculto.
         * El envío real ocurre al presionar "Enviar archivo".
         */
        seleccionarArchivo(e) {

            const file = e.target.files[0]

            if (!file) return

            if (!FORMATOS_PERMITIDOS.includes(file.type)) {
                alert('Formato no permitido. Usa PDF, Word (doc/docx) o imagen (jpg/png).')
                e.target.value = ''
                return
            }

            if (file.size / 1024 / 1024 > TAMANIO_MAXIMO_MB) {
                alert(`El archivo supera el límite de ${TAMANIO_MAXIMO_MB}MB.`)
                e.target.value = ''
                return
            }

            this.archivoSeleccionado = file
        },

        quitarArchivo() {
            this.archivoSeleccionado = null
            this.$refs.inputArchivo.value = ''
        },

        /**
         * Sube el archivo seleccionado, lo muestra como mensaje del
         * paciente en el chat, y reemplaza el mensaje "analizando..."
         * con el diagnóstico igual que en enviarMensaje().
         * (Se usa cuando SOLO hay archivo, sin texto — ver enviarTodo()).
         */
        async subirArchivo() {

            if (!this.archivoSeleccionado || !this.consultaId || this.subiendoArchivo) return

            this.subiendoArchivo = true

            const archivo = this.archivoSeleccionado
            const nombreArchivo = archivo.name

            // MENSAJE PACIENTE (marcado como archivo para mostrar el ícono de clip)
            this.mensajes.push({
                tipo: 'paciente',
                texto: `Archivo adjunto: ${nombreArchivo}`,
                archivo: true
            })

            this.archivoSeleccionado = null
            this.$refs.inputArchivo.value = ''
            this.scrollBottom()

            const idxAnalizando = this.mensajes.push({
                tipo: 'ia',
                texto: 'IA leyendo el archivo...'
            }) - 1

            this.scrollBottom()

            const formData = new FormData()
            formData.append('consulta_id', this.consultaId)
            formData.append('paciente_id', this.pacienteId)
            formData.append('archivo', archivo)
            formData.append('diagnosticos_previos', JSON.stringify(this.diagnosticosAcumulados))
            formData.append('sintomas', JSON.stringify(this.sintomas))

            try {

                const response = await axios.post(urlArchivoIA, formData, {
                    headers: { 'Content-Type': 'multipart/form-data' }
                })
                console.log('Uso de tokens IA (archivo):', response.data.ia_data?.debug_usage)
                if (response.data.success) {
                    // --- IMPRESIÓN DETALLADA EN LA CONSOLA DEL NAVEGADOR ---
                    if (response.data.debug_ia) {
                        console.log(
                            '%c [IA Monitor - Tiempos y Respuesta] ', 
                            'background: var(--marca-accion); color: #fff; padding: 3px 6px; border-radius: 4px; font-weight: bold;',
                            {
                                'Tiempo en Backend (s)': response.data.debug_ia.tiempo_respuesta_segundos,
                                'Modelo': response.data.debug_ia.modelo_utilizado,
                                'Datos Recibidos': response.data.ia_data
                            }
                        );
                    }
  
                    const sintomasNuevos = response.data.ia_data?.sintomas || []
                    this.diagnosticosAcumulados = response.data.ia_data?.diagnosticos_probables || this.diagnosticosAcumulados
                    this.sintomas = this.combinarSintomas(this.sintomas, sintomasNuevos)

                    this.$emit('actualizarIaData', response.data.ia_data)
                    this.$emit('actualizarSintomas', this.sintomas)

                // --- IMPRESIÓN DIRECTA EN LA CONSOLA DEL NAVEGADOR ---
                    if (response.data.debug_usage) {
                        console.log(
                            '%c [DeepSeek] Consumo de Tokens:', 
                            'background: #222; color: #bada55; padding: 2px 5px; border-radius: 3px;',
                            response.data.debug_usage
                        );
                    }

                    const textoDx = this.formatearDiagnosticosProbables(response.data.ia_data)
                    this.mensajes[idxAnalizando].texto = textoDx
                        ? `Diagnósticos probables (según ${nombreArchivo}): ${textoDx}`
                        : `Archivo "${nombreArchivo}" analizado.`

                    // Avisamos al padre para que refresque ArchivosClinicos.vue
                    this.$emit('archivoSubido')

                } else {

                    console.error('Backend reportó error:', response.data.error)

                    this.mensajes[idxAnalizando].texto = `⚠️ ${response.data.error || 'No se pudo procesar el archivo.'}`
                    this.mensajes[idxAnalizando].error = true

                    this.$emit('marcarErrorIa')
                }

            } catch (error) {

                console.error('Error al subir archivo:', error)

                const mensajeError = error.response?.data?.error
                    || 'Error al conectar con la IA. Intentá de nuevo.'

                this.mensajes[idxAnalizando].texto = `⚠️ ${mensajeError}`
                this.mensajes[idxAnalizando].error = true

                this.$emit('marcarErrorIa')

            } finally {
                this.subiendoArchivo = false
                this.scrollBottom()
            }
        },

        /*
        |--------------------------------------------------------------------
        | CORTAR CONVERSACIÓN
        |--------------------------------------------------------------------
        | Ya no usa window.confirm(): abre un modal propio, estilizado,
        | dentro del componente. El modal pide confirmación explícita
        | ("Sí, finalizar" / "Cancelar") antes de ejecutar la acción, que
        | es destructiva (ya no se puede seguir escribiendo).
        |
        | Al confirmar: se detiene el micrófono si estaba activo, se
        | PERSISTE el cierre en el backend con
        | POST urlFinalizarConsulta/{consultaId}/finalizar (equivalente a
        | POST /consultaIA/{consultaId}/finalizar ->
        | ConsultaIAController@finalizarConsulta, la única ruta que marca
        | consultas.estado_consulta = 'finalizada'), se bloquea el
        | input/mic/adjuntar/enviar, y se avisa al padre.
        */
        abrirModalFinalizar() {
            if (!this.consultaId || this.finalizando || this.consultaFinalizada) return
            this.errorFinalizar = ''
            this.mostrarModalFinalizar = true
        },

        cerrarModalFinalizar() {
            if (this.finalizando) return // no se cierra a media petición
            this.mostrarModalFinalizar = false
        },

        async finalizarConversacion() {

            if (!this.consultaId || this.finalizando || this.consultaFinalizada) return

            this.finalizando = true
            this.errorFinalizar = ''

            try {

                // Persistimos el cierre en el backend. La ruta correcta es
                // POST /consultaIA/{id}/finalizar (ConsultaIAController@
                // finalizarConsulta) — no acepta ni requiere body, el
                // estado se marca internamente en el controlador.
                await axios.post(`${urlFinalizarConsulta}/${this.consultaId}/finalizar`)

                this.detenerEscucha()
                this.consultaFinalizada = true
                this.mostrarModalFinalizar = false

                this.mensajes.push({
                    tipo: 'sistema',
                    texto: 'La conversación fue finalizada por el médico.'
                })
                this.scrollBottom()

                this.$emit('conversacionFinalizada', this.consultaId)

            } catch (error) {

                console.error('Error al finalizar la conversación:', error)

                this.errorFinalizar = error.response?.data?.error
                    || 'No se pudo finalizar la conversación. Intentá de nuevo.'

            } finally {
                this.finalizando = false
            }
        },

        /*
        |--------------------------------------------------------------------
        | RECONOCIMIENTO DE VOZ
        |--------------------------------------------------------------------
        | No duplica nada del pipeline de IA: solo llena `nuevoMensaje` y
        | llama a `enviarMensaje()`, el mismo método que ya usa el input
        | de texto. Así el backend, el chat y los síntomas funcionan
        | exactamente igual sin importar si el mensaje vino escrito o hablado.
        */

        soportaReconocimiento() {
            return 'webkitSpeechRecognition' in window || 'SpeechRecognition' in window
        },

        crearReconocedor() {
            const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition
            const rec = new SpeechRecognition()

            rec.lang = 'es-MX'
            // continuous:true causaba que Chrome reiniciara el reconocimiento
            // tan rápido que competía consigo mismo y nunca alcanzaba a
            // capturar la voz (no-speech). En modo no-continuo, Chrome
            // captura una frase completa por sesión de forma confiable,
            // y nosotros reiniciamos manualmente para seguir "escuchando".
            rec.continuous = false
            rec.interimResults = true // muestra texto parcial mientras se habla

            rec.onresult = this.manejarResultadoVoz
            rec.onerror = this.manejarErrorVoz

            // Chrome cierra la sesión al terminar cada frase (o por
            // silencio). Si el médico sigue con el micrófono activo,
            // reiniciamos, pero con un pequeño respiro para no chocar
            // con el cierre anterior.
            rec.onend = () => {
                if (this.escuchando) {
                    setTimeout(() => {
                        if (this.escuchando) rec.start()
                    }, 300)
                }
            }

            return rec
        },

        manejarResultadoVoz(event) {
            let textoFinalNuevo = ''
            let textoInterino = ''

            for (let i = event.resultIndex; i < event.results.length; i++) {
                const transcript = event.results[i][0].transcript
                if (event.results[i].isFinal) {
                    textoFinalNuevo += transcript + ' '
                } else {
                    textoInterino += transcript
                }
            }

            if (textoFinalNuevo) {
                this.bufferVoz += textoFinalNuevo
            }

            // Solo llena el input. NO se envía solo: el médico revisa
            // el texto y presiona "Enviar mensaje" cuando esté listo.
            this.nuevoMensaje = (this.bufferVoz + textoInterino).trim()
        },

        manejarErrorVoz(event) {
            console.error('Error de reconocimiento de voz:', event.error)
            if (event.error === 'no-speech') return // silencio normal, no es un error real
            if (event.error === 'not-allowed' || event.error === 'service-not-allowed') {
                alert('No se pudo acceder al micrófono. Verifica los permisos del navegador.')
                this.detenerEscucha()
            }
        },

        toggleEscucha() {
            this.escuchando ? this.detenerEscucha() : this.iniciarEscucha()
        },

        iniciarEscucha() {
            if (!this.consultaId || this.consultaFinalizada) return

            if (!this.soportaReconocimiento()) {
                alert('Este navegador no soporta reconocimiento de voz. Usa Chrome o Edge.')
                return
            }

            if (!this.recognition) this.recognition = this.crearReconocedor()

            this.bufferVoz = ''
            this.escuchando = true
            this.recognition.start()
        },

        // Se detiene ÚNICAMENTE cuando el médico presiona el botón del
        // micrófono otra vez. No manda nada por sí sola: el texto
        // dictado se queda en el input hasta que se presione "Enviar
        // mensaje" manualmente.
        detenerEscucha() {
            if (!this.escuchando) return

            this.escuchando = false
            if (this.recognition) this.recognition.stop()
        },

        scrollBottom() {

            this.$nextTick(() => {

                const container = this.$refs.chatContainer

                if (container) {
                    container.scrollTop = container.scrollHeight
                }

            })
        }
    }

}

</script>

<style scoped>

/* Efecto visual cuando se arrastra un archivo sobre el componente */
.card {
    transition: all 0.2s ease-in-out;
}

.card.border-primary {
    border: 2px dashed var(--marca-accion) !important;
    background-color: rgba(0, 123, 255, 0.02);
}

.direct-chat-messages{
    background: #f4f6f9;
}

.direct-chat-text{
    border-radius: 10px;
}

.badge{
    font-size: 13px;
}

/* Estilo general de la barra inferior */
.whatsapp-input-bar {
    background-color: #ffffff;
    padding: 6px 8px;
    border-radius: 24px;
    border: 1px solid #ced4da;
}

.whatsapp-input-bar:focus-within {
    border-color: #80bdff;
    box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.15);
}

/* Textarea adaptable */
.mensaje-whatsapp {
    resize: none;
    overflow-y: auto;
    min-height: 38px;
    max-height: 120px;
    border: none !important;
    padding: 8px 12px;
    line-height: 20px;
    font-size: 14px;
    background: transparent !important;
    box-shadow: none !important;
}

.mensaje-whatsapp:focus {
    background: transparent !important;
    box-shadow: none !important;
}

/* Botones circulares pequeños de acción rápida */
.btn-icon {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: none;
    transition: background 0.2s;
}

.btn-icon:hover {
    background-color: #e2e6ea;
}

.mensaje-whatsapp::-webkit-scrollbar {
    width: 5px;
}

.mensaje-whatsapp::-webkit-scrollbar-thumb {
    border-radius: 10px;
    background: #ccc;
}

/* ─── BOTÓN "FINALIZAR" (en la barra de acciones inferior) ────────── */
/* Antes vivía en el header, separado de las demás acciones. Ahora se
   agrupa junto a mic/clip/enviar, con el mismo alto (36px) que los
   íconos, pero con texto visible ya que es una acción destructiva
   que conviene distinguir claramente del resto. */

.btn-finalizar-inline {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    height: 36px;
    padding: 0 12px;
    border-radius: 18px;
    border: 1.5px solid #dc3545;
    background: #fff;
    color: #dc3545;
    font-size: 12.5px;
    font-weight: 600;
    cursor: pointer;
    white-space: nowrap;
    transition: background .18s ease, color .18s ease, box-shadow .18s ease, transform .12s ease;
}

.btn-finalizar-inline:hover:not(:disabled) {
    background: #dc3545;
    color: #fff;
    box-shadow: 0 4px 12px rgba(220,53,69,.28);
}

.btn-finalizar-inline:active:not(:disabled) {
    transform: translateY(1px);
}

.btn-finalizar-inline:disabled {
    opacity: .55;
    cursor: not-allowed;
}

/* Separador visual entre Finalizar y el resto de las acciones,
   para que no se confunda con un botón más de envío. */
.action-divider {
    width: 1px;
    height: 22px;
    background: #dee2e6;
    margin: 0 2px;
}

/* ─── MODAL DE CONFIRMACIÓN ──────────────────────────────────────── */

.modal-overlay {
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, .5);
    backdrop-filter: blur(2px);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 1050;
    padding: 16px;
}

.modal-confirm {
    background: #fff;
    border-radius: 18px;
    padding: 28px 26px 22px;
    max-width: 380px;
    width: 100%;
    text-align: center;
    box-shadow: 0 20px 50px rgba(0,0,0,.25);
    animation: modalPop .25s cubic-bezier(.22,1,.36,1) both;
}

@keyframes modalPop {
    from { opacity: 0; transform: scale(.92) translateY(6px); }
    to   { opacity: 1; transform: scale(1) translateY(0); }
}

.modal-confirm-icon {
    width: 54px;
    height: 54px;
    margin: 0 auto 14px;
    border-radius: 50%;
    background: #fdecea;
    color: #dc3545;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 22px;
}

.modal-confirm-title {
    font-weight: 700;
    font-size: 1.05rem;
    color: #1f2937;
    margin-bottom: 8px;
}

.modal-confirm-text {
    font-size: .87rem;
    color: #6b7280;
    line-height: 1.5;
    margin-bottom: 18px;
}

.modal-confirm-error {
    background: #fdecea;
    color: #b31414;
    font-size: .8rem;
    border-radius: 10px;
    padding: 8px 12px;
    margin-bottom: 14px;
}

.modal-confirm-actions {
    display: flex;
    gap: 10px;
}

.btn-modal {
    flex: 1;
    border: none;
    border-radius: 12px;
    padding: 11px 14px;
    font-weight: 700;
    font-size: .86rem;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    transition: background .18s ease, transform .12s ease, box-shadow .18s ease;
}

.btn-modal:active:not(:disabled) {
    transform: translateY(1px);
}

.btn-modal:disabled {
    opacity: .6;
    cursor: not-allowed;
}

.btn-modal-secundario {
    background: #f1f3f5;
    color: #495057;
}

.btn-modal-secundario:hover:not(:disabled) {
    background: #e5e7eb;
}

.btn-modal-peligro {
    background: #dc3545;
    color: #fff;
    box-shadow: 0 6px 16px rgba(220,53,69,.3);
}

.btn-modal-peligro:hover:not(:disabled) {
    background: #c82333;
}

/* Transición de entrada/salida del overlay */
.modal-fade-enter-active,
.modal-fade-leave-active {
    transition: opacity .2s ease;
}
.modal-fade-enter-from,
.modal-fade-leave-to {
    opacity: 0;
}

.direct-chat-text{
    border-radius: 10px;
    white-space: pre-line;
}
</style>