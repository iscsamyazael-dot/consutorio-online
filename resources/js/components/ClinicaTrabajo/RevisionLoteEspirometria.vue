<template>
  <div class="revision-lote-espirometria">
    <div class="rl-volver-wrap">
      <button type="button" class="rl-volver" @click="volverBuscador">
        <i class="fas fa-arrow-left"></i> Volver
      </button>
    </div>
     <!-- LISTA DEL LOTE -->
    <div class="card shadow-sm mb-3 rl-card">
      <div class="rl-hdr d-flex justify-content-between align-items-center flex-wrap">
        <div class="d-flex align-items-center">
          <div class="rl-hdr-ic"><i class="fas fa-layer-group"></i></div>
          <div>
            <div class="rl-hdr-title">
              {{ esPendientes ? 'Estudios pendientes de revisión' : 'Lote ' + loteId.slice(0, 8) }}
            </div>
            <div class="rl-hdr-sub">
              {{ esPendientes ? 'Todos los lotes con borradores en revisión o con error' : 'Revisión de espirometría' }}
            </div>
          </div>
        </div>
        <div class="rl-pills">
          <div class="rl-pill"><strong>{{ borradores.length }}</strong><small>Total</small></div>
          <div class="rl-pill rl-pill-rojo"><strong>{{ contarSemaforo('rojo') }}</strong><small>Revisar</small></div>
          <div class="rl-pill rl-pill-amar"><strong>{{ contarSemaforo('amarillo') }}</strong><small>Listos</small></div>
          <div class="rl-pill rl-pill-verde"><strong>{{ contarSemaforo('verde') }}</strong><small>Guardados</small></div>
          <div class="rl-pill"><strong>{{ contar('descartado') }}</strong><small>Descartados</small></div>
        </div>
      </div>

      <!-- FILTROS -->
      <div class="rl-bar">
        <div class="rl-flt">
          <span class="rl-flt-lbl"><i class="fas fa-traffic-light"></i> Semáforo</span>
          <div class="rl-seg">
            <button
              v-for="op in opcionesSemaforo"
              :key="'s' + op.valor"
              type="button"
              :class="{ on: filtroSemaforo === op.valor }"
              @click="filtroSemaforo = op.valor"
            >
              <i v-if="op.valor" class="fas fa-circle rl-fdot" :class="'rl-fdot-' + op.valor"></i>{{ op.etiqueta }}
            </button>
          </div>
        </div>
        <div class="rl-flt">
          <span class="rl-flt-lbl"><i class="fas fa-clipboard-check"></i> Aptitud</span>
          <div class="rl-seg">
            <button
              v-for="op in opcionesAptitud"
              :key="'a' + op.valor"
              type="button"
              :class="{ on: filtroAptitud === op.valor }"
              @click="filtroAptitud = op.valor"
            >
              <i v-if="op.valor" class="rl-fico" :class="[iconoAptitud(op.valor), colorAptitud(op.valor)]"></i>{{ op.etiqueta }} ({{ contarAptitud(op.valor) }})
            </button>
          </div>
        </div>
        <button
          v-if="contarSemaforo('amarillo') > 0"
          type="button"
          class="rl-btn-ok"
          @click="confirmarAmarillos"
        >
          <i class="fas fa-check-double"></i> Confirmar {{ contarSemaforo('amarillo') }} según IA
        </button>
      </div>

      <!-- TABLA -->
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-sm mb-0 align-middle rl-table">
            <thead>
              <tr>
                <th class="p-2">#</th>
                <th class="p-2">Archivo</th>
                <th class="p-2">Paciente</th>
                <th class="p-2">Empresa</th>
                <th class="p-2">Semáforo</th>
                <th class="p-2">Aptitud</th>
                <th class="p-2 text-center">Acción</th>
              </tr>
            </thead>
            <tbody>
              <tr
                v-for="b in borradoresFiltrados"
                :key="b.id"
                class="rl-row"
                :class="{ 'rl-sel': b.id === seleccionadoId }"
              >
                <td class="p-2"><span class="rl-idx">{{ b.id }}</span></td>
                <td class="p-2 small rl-file">
                  <i class="far fa-file-pdf rl-pdf"></i>{{ b.archivo_nombre }}
                  <small class="text-muted d-block">Lote {{ b.lote_id.slice(0, 8) }}</small>
                </td>
                <td class="p-2">
                  <div class="rl-pac">
                    <span class="rl-av">{{ iniciales(b) }}</span>
                    <div>
                      <div class="rl-pac-nombre">{{ nombrePaciente(b) }}</div>
                      <span
                        v-if="accionDe(b, 'paciente') === 'revision' && b.estado !== 'guardado' && !coincidenciaUnica(b, 'paciente')"
                        class="rl-dup"
                      ><i class="fas fa-exclamation-triangle"></i> Duplicado</span>
                    </div>
                  </div>
                </td>
                <td class="p-2 small">
                  <div class="rl-emp">
                    <span class="rl-emp-ic"><i class="fas fa-building"></i></span>
                    <div>
                      <div class="rl-emp-nombre">{{ nombreEmpresa(b) }}</div>
                      <span
                        v-if="accionDe(b, 'empresa') === 'revision' && b.estado !== 'guardado' && !coincidenciaUnica(b, 'empresa')"
                        class="rl-dup"
                      ><i class="fas fa-exclamation-triangle"></i> Duplicado</span>
                      <span v-if="coincidenciaUnica(b, 'empresa')" class="rl-match">
                        <i class="fas fa-check-circle"></i> Coincide con {{ coincidenciaUnica(b, 'empresa').folio }}
                      </span>
                    </div>
                  </div>
                </td>
                <td class="p-2">
                  <span class="rl-sem" :class="'rl-sem-' + semaforo(b)">
                    <i class="fas fa-circle rl-dot"></i> {{ etiquetaSemaforo(semaforo(b)) }}
                  </span>
                  <div v-if="semaforo(b) === 'rojo'" class="mt-1">
                    <span v-for="m in motivosRojos(b)" :key="m" class="rl-motivo">{{ m }}</span>
                  </div>
                  <small v-if="b.error_mensaje" class="d-block text-danger">{{ b.error_mensaje }}</small>
                </td>
                <td class="p-2">
                  <span v-if="aptitudDe(b)" class="rl-apt" :class="claseAptitudRl(aptitudDe(b))">{{ aptitudDe(b) }}</span>
                  <span v-else class="text-muted small">—</span>
                  <span v-if="b.estado !== 'guardado' && aptitudDe(b)" class="rl-ia">
                    <i class="fas fa-robot"></i> sugerida por IA
                  </span>
                </td>
                <td class="p-2 text-center">
                  <div class="rl-acts">
                    <button v-if="semaforo(b) === 'amarillo'" type="button" class="rl-act rl-act-ok" @click="abrirResumen(b)">
                      <i class="fas fa-check"></i> Confirmar IA
                    </button>
                    <button v-if="b.estado === 'guardado'" type="button" class="rl-act rl-act-rev" @click="abrirResumen(b)">
                      <i class="fas fa-eye"></i> Ver
                    </button>
                    <button
                      v-else
                      type="button"
                      class="rl-act rl-act-rev"
                      :disabled="!b.datos_ia"
                      @click="seleccionar(b)"
                    >
                      <i class="fas fa-pen"></i> Revisar
                    </button>
                    <button
                      v-if="b.valoracion_id"
                      type="button"
                      class="rl-act rl-act-dl"
                      title="Descargar reporte"
                      @click="descargarReporte(b)"
                    >
                      <i class="fas fa-file-pdf"></i>
                    </button>
                    <button
                      type="button"
                      class="rl-act rl-act-des"
                      title="Descartar"
                      :disabled="b.estado === 'guardado' || b.estado === 'descartado'"
                      @click="descartar(b)"
                    >
                      <i class="fas fa-times"></i>
                    </button>
                  </div>
                </td>
              </tr>
              <tr v-if="cargando">
                <td colspan="7" class="text-center p-3"><i class="fas fa-spinner fa-spin"></i> Cargando lote...</td>
              </tr>
              <tr v-else-if="borradores.length === 0">
                <td colspan="7" class="text-center text-muted p-3">No hay borradores en este lote.</td>
              </tr>
              <tr v-else-if="borradoresFiltrados.length === 0">
                <td colspan="7" class="text-center text-muted p-3">Ningún reporte coincide con los filtros.</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

        <!-- REVISIÓN DEL REPORTE SELECCIONADO -->
    <div v-if="seleccionado">
      <div class="card border-0 shadow-sm mb-3 rl-det-card">
        <div class="rl-det-hdr">
          <span class="rl-det-ic"><i class="fas fa-file-medical"></i></span>
          <div>
            <div class="rl-det-titulo">{{ seleccionado.archivo_nombre }}</div>
            <div class="rl-det-sub">Revisa las coincidencias antes de confirmar</div>
          </div>
        </div>

        <div v-if="seleccionado.duplicados" class="rl-dup-grid">
          <!-- Paciente -->
          <div class="rl-dup-box">
            <div class="rl-dup-lbl"><i class="fas fa-user"></i> Paciente</div>
            <div v-if="accionDe(seleccionado, 'paciente') === 'crear'" class="rl-dup-ok">
              <i class="fas fa-check-circle"></i> Nuevo, sin coincidencias
            </div>
            <div v-else>
              <div class="rl-dup-aviso"><i class="fas fa-exclamation-triangle"></i> Posibles coincidencias</div>
              <div v-for="c in seleccionado.duplicados.paciente.candidatos" :key="'p' + c.id" class="rl-cand">
                <div class="rl-cand-txt">
                  <div class="rl-cand-nombre">{{ c.nombre }}</div>
                  <div class="rl-cand-meta">folio {{ c.folio }} · {{ c.motivo }}</div>
                </div>
                <span class="rl-cand-sim">{{ c.similitud }}%</span>
              </div>
            </div>
          </div>

          <!-- Empresa -->
          <div class="rl-dup-box">
            <div class="rl-dup-lbl"><i class="fas fa-building"></i> Empresa</div>
            <div v-if="accionDe(seleccionado, 'empresa') === 'crear'" class="rl-dup-ok">
              <i class="fas fa-check-circle"></i> Nueva, sin coincidencias
            </div>
            <div v-else>
              <div class="rl-dup-aviso"><i class="fas fa-exclamation-triangle"></i> Posibles coincidencias</div>
              <div v-for="c in seleccionado.duplicados.empresa.candidatos" :key="'e' + c.id" class="rl-cand">
                <div class="rl-cand-txt">
                  <div class="rl-cand-nombre">{{ c.razon_social }}</div>
                  <div class="rl-cand-meta">folio {{ c.folio }} · {{ c.motivo }}</div>
                </div>
                <span class="rl-cand-sim">{{ c.similitud }}%</span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Un formulario de espirometría por reporte; se remonta al cambiar de borrador -->
      <master-espirometria
        :key="seleccionado.id"
        :borrador="seleccionado"
        @borrador-guardado="alGuardarBorrador"
        @borrador-cancelado="seleccionadoId = null"
      ></master-espirometria>
    </div>

    <div v-else class="rl-vacio">
      <span class="rl-vacio-ic"><i class="fas fa-hand-pointer"></i></span>
      <div>
        <div class="rl-vacio-tit">Ningún reporte seleccionado</div>
        <div class="rl-vacio-sub">Selecciona un reporte de la lista para revisarlo.</div>
      </div>
    </div>

    <!--MODAL PARA CONFIRMAR LOS DETALLES DEL REPORTE ANTES DE GUARDARLO-->
    <div v-if="resumenBorrador">
      <div class="modal-backdrop fade show"></div>
      <div class="modal fade show d-block" tabindex="-1" style="z-index: 1055;" @click.self="cerrarResumen">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
          <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">

            <!-- ========== ENCABEZADO CON GRADIENTE ========== -->
            <div class="modal-header border-0" style="background: var(--marca-accion); padding: 1.25rem 1.5rem;">
              <div class="d-flex align-items-center">
                <!-- Icono de pulmones -->
                <div class="rounded-circle d-flex align-items-center justify-content-center me-3"
                    style="width: 48px; height: 48px; background: rgba(255,255,255,0.2);">
                  <i class="fas fa-lungs text-white" style="font-size: 1.4rem;"></i>
                </div>
                <div>
                  <h5 class="modal-title fw-bold text-white mb-0" style="font-size: 1.15rem;">
                    Espirometría
                    <span class="badge ms-2 px-2 py-1" style="background: rgba(255,255,255,0.25); font-size: 0.75rem; border-radius: 6px;">
                      {{ resumenBorrador.estado === 'guardado' && resumenBorrador.folio_valoracion ? resumenBorrador.folio_valoracion : 'Sin asignar' }}
                    </span>
                  </h5>
                  <small class="text-white-50">
                    <i class="far fa-calendar me-1"></i>{{ resumenBorrador.datos_ia?.datosGenerales?.fecha_prueba ? formatearFechaCorta(resumenBorrador.datos_ia.datosGenerales.fecha_prueba) : 'Sin fecha' }}
                    <span class="mx-1">•</span>
                    <i class="fas fa-microphone me-1"></i>ingreso
                  </small>
                </div>
              </div>
              <div class="d-flex align-items-center gap-3">
                <!-- Badge de aptitud -->
                <span class="badge px-3 py-2 fw-semibold" style="background: #1a7a4c; border-radius: 20px; font-size: 0.85rem;">
                  <i class="fas fa-clipboard-check me-1"></i>
                  {{ interpretacionIA(resumenBorrador).aptitud || 'Sin aptitud' }}
                </span>
                <button type="button" class="btn-close btn-close-white ms-2" @click="cerrarResumen" aria-label="Cerrar"
                        style="opacity: 0.8;"></button>
              </div>
            </div>

            <div class="modal-body" style="background: #f4f5f7; padding: 1.5rem;">

              <!-- ========== TARJETAS DE INFORMACIÓN ========== -->
              <div class="row g-3 mb-4">
                <!-- Paciente / Puesto evaluado -->
                <div class="col-md-3">
                  <div class="card border-0 shadow-sm h-100" style="border-radius: 12px;">
                    <div class="card-body p-3">
                      <div class="d-flex align-items-start">
                        <div class="rounded-3 d-flex align-items-center justify-content-center me-3 flex-shrink-0"
                            style="width: 40px; height: 40px; background: #e8f4fd;">
                          <i class="fas fa-briefcase-medical text-primary" style="font-size: 1.1rem;"></i>
                        </div>
                        <div>
                          <small class="text-muted text-uppercase fw-semibold" style="font-size: 0.65rem; letter-spacing: 0.5px;">
                            Paciente
                          </small>
                          <strong class="d-block text-dark" style="font-size: 0.9rem;">
                            {{ nombrePaciente(resumenBorrador) }}
                          </strong>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>

                <!-- Empresa / Remitido por -->
                <div class="col-md-3">
                  <div class="card border-0 shadow-sm h-100" style="border-radius: 12px;">
                    <div class="card-body p-3">
                      <div class="d-flex align-items-start">
                        <div class="rounded-3 d-flex align-items-center justify-content-center me-3 flex-shrink-0"
                            style="width: 40px; height: 40px; background: #e6f9f0;">
                          <i class="fas fa-building text-success" style="font-size: 1.1rem;"></i>
                        </div>
                        <div>
                          <small class="text-muted text-uppercase fw-semibold" style="font-size: 0.65rem; letter-spacing: 0.5px;">
                            Empresa
                          </small>
                          <strong class="d-block text-dark" style="font-size: 0.9rem;">
                            {{ nombreEmpresa(resumenBorrador) }}
                          </strong>
                          <small v-if="coincidenciaUnica(resumenBorrador, 'empresa')" class="text-success" style="font-size: 0.7rem;">
                            <i class="fas fa-check-circle me-1"></i>Coincide con {{ coincidenciaUnica(resumenBorrador, 'empresa').folio }}
                          </small>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>

                <!-- Prescrito por / Calidad de sesión -->
                <div class="col-md-3">
                  <div class="card border-0 shadow-sm h-100" style="border-radius: 12px;">
                    <div class="card-body p-3">
                      <div class="d-flex align-items-start">
                        <div class="rounded-3 d-flex align-items-center justify-content-center me-3 flex-shrink-0"
                            style="width: 40px; height: 40px; background: #e0f2fe;">
                          <i class="fas fa-chart-line text-info" style="font-size: 1.1rem;"></i>
                        </div>
                        <div>
                          <small class="text-muted text-uppercase fw-semibold" style="font-size: 0.65rem; letter-spacing: 0.5px;">
                            Calidad de sesión
                          </small>
                          <strong class="d-block text-dark" style="font-size: 0.9rem;">
                            {{ interpretacionIA(resumenBorrador).calidad_sesion || 'N/D' }}
                          </strong>
                          <small class="text-muted" style="font-size: 0.7rem;">
                            {{ interpretacionIA(resumenBorrador).maniobras || maniobrasVisibles(resumenBorrador).length }} maniobras
                          </small>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>

                <!-- Interpretación -->
                <div class="col-md-3">
                  <div class="card border-0 shadow-sm h-100" style="border-radius: 12px;">
                    <div class="card-body p-3">
                      <div class="d-flex align-items-start">
                        <div class="rounded-3 d-flex align-items-center justify-content-center me-3 flex-shrink-0"
                            style="width: 40px; height: 40px; background: #fef3c7;">
                          <i class="fas fa-file-medical-alt text-warning" style="font-size: 1.1rem;"></i>
                        </div>
                        <div>
                          <small class="text-muted text-uppercase fw-semibold" style="font-size: 0.65rem; letter-spacing: 0.5px;">
                            Interpretación
                          </small>
                          <strong class="d-block text-dark" style="font-size: 0.9rem;">
                            {{ interpretacionIA(resumenBorrador).interpretacion_sistema || 'Sin interpretación' }}
                          </strong>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <!-- ========== DATOS GENERALES ========== -->
              <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px;">
                <div class="card-body p-4">
                  <h6 class="fw-bold mb-4" style="color: var(--marca-accion); font-size: 0.95rem;">
                    <i class="fas fa-wave-square me-2"></i>Datos generales
                  </h6>
                  <div class="row g-3">
                    <div v-for="d in datosGeneralesVisibles(resumenBorrador)" :key="d.etiqueta" class="col-md-3 col-6">
                      <div class="d-flex align-items-start">
                        <!-- Icono -->
                        <div class="rounded-2 d-flex align-items-center justify-content-center me-2 flex-shrink-0"
                            style="width: 32px; height: 32px;"
                            :style="{ background: iconoColor(d.etiqueta, d.valor) }">
                          <i :class="iconoClase(d.etiqueta, d.valor)" style="font-size: 0.8rem;"></i>
                        </div>
                        <div>
                          <small class="text-muted d-block" style="font-size: 0.65rem; text-transform: uppercase; letter-spacing: 0.5px;">
                            {{ d.etiqueta }}
                          </small>
                          <strong class="text-dark" style="font-size: 0.9rem;">{{ d.valor }}</strong>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <!-- ========== PARÁMETROS PRINCIPALES ========== -->
              <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px;">
                <div class="card-body p-0">
                  <div class="p-3 pb-2">
                    <h6 class="fw-bold mb-0" style="color: var(--marca-accion); font-size: 0.95rem;">
                      <i class="fas fa-wave-square me-2"></i>Parámetros principales
                    </h6>
                  </div>
                  <div class="table-responsive">
                    <table class="table align-middle mb-0" style="font-size: 0.88rem;">
                      <thead>
                        <tr style="background: #f1f3f5; border-bottom: 2px solid #dee2e6;">
                          <th class="ps-4 py-3" style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.5px; color: #495057;">
                            <i class="fas fa-pen me-1"></i>Parámetro
                          </th>
                          <th class="text-center py-3" style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.5px; color: #495057;">Valor</th>
                          <th class="text-center py-3" style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.5px; color: #495057;">% Predicho</th>
                          <th class="text-center py-3" style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.5px; color: #495057;">LLN</th>
                          <th class="text-center py-3" style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.5px; color: #495057;">Z</th>
                          <th class="text-center pe-4 py-3" style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.5px; color: #495057;">Estado</th>
                        </tr>
                      </thead>
                      <tbody>
                        <tr v-for="f in filasParametros(resumenBorrador)" :key="f.sigla" style="border-bottom: 1px solid #f1f3f5;">
                          <td class="ps-4 py-3">
                            <div class="d-flex align-items-center">
                              <!-- Badge con color según parámetro -->
                              <span class="badge me-2 fw-semibold" style="border-radius: 6px; font-size: 0.72rem; padding: 4px 10px;"
                                    :class="badgeColorParametro(f.sigla)">
                                {{ f.sigla }}
                              </span>
                              <span class="text-dark fw-medium" style="font-size: 0.88rem;">{{ f.nombreCompleto || f.etiqueta }}</span>
                            </div>
                          </td>
                          <td class="text-center py-3 fw-bold text-dark">{{ f.valorShow }}</td>
                          <td class="text-center py-3">{{ f.predShow }}</td>
                          <td class="text-center py-3">{{ f.llnShow }}</td>
                          <td class="text-center py-3">{{ f.zShow }}</td>
                          <td class="text-center pe-4 py-3">
                            <strong :class="f.clase" style="font-size: 0.88rem;">{{ f.estado }}</strong>
                          </td>
                        </tr>
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>

              <!-- ========== MANIOBRAS ========== -->
              <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px;" v-if="maniobrasVisibles(resumenBorrador).length">
                <div class="card-body p-0">
                  <div class="p-3 pb-2 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0" style="color: var(--marca-accion); font-size: 0.95rem;">
                      <i class="fas fa-wave-square me-2"></i>Maniobras
                    </h6>
                    <small class="text-muted" style="font-size: 0.75rem;">
                      Variabilidad: FVC {{ variabilidadIA(resumenBorrador).fvc }} L · FEV1 {{ variabilidadIA(resumenBorrador).fev1 }} L
                    </small>
                  </div>
                  <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0 text-center" style="font-size: 0.82rem;">
                      <thead>
                        <tr style="background: #f1f3f5;">
                          <th class="ps-4 py-2" style="font-size: 0.7rem;">#</th>
                          <th class="py-2" style="font-size: 0.7rem;">FVC (L)</th>
                          <th class="py-2" style="font-size: 0.7rem;">FEV1 (L)</th>
                          <th class="py-2" style="font-size: 0.7rem;">FEV1/FVC</th>
                          <th class="py-2" style="font-size: 0.7rem;">FEF25-75</th>
                          <th class="py-2" style="font-size: 0.7rem;">PEF (L/s)</th>
                          <th class="py-2" style="font-size: 0.7rem;">FET (s)</th>
                          <th class="py-2" style="font-size: 0.7rem;">FIVC (L)</th>
                          <th class="py-2" style="font-size: 0.7rem;">PIF (L/s)</th>
                          <th class="py-2" style="font-size: 0.7rem;">EOTV (L)</th>
                          <th class="py-2" style="font-size: 0.7rem;">BEV (L)</th>
                          <th class="text-start pe-4 py-2" style="font-size: 0.7rem;">Marcas</th>
                        </tr>
                      </thead>
                      <tbody>
                        <tr v-for="m in maniobrasVisibles(resumenBorrador)" :key="m.numero" style="border-bottom: 1px solid #f1f3f5;">
                          <td class="ps-4 py-2 fw-semibold">{{ m.numero }}</td>
                          <td class="py-2">{{ m.fvc }}</td>
                          <td class="py-2">{{ m.fev1 }}</td>
                          <td class="py-2">{{ m.ratio }}</td>
                          <td class="py-2">{{ m.fef }}</td>
                          <td class="py-2">{{ m.pef }}</td>
                          <td class="py-2">{{ m.fet }}</td>
                          <td class="py-2">{{ m.fivc }}</td>
                          <td class="py-2">{{ m.pif }}</td>
                          <td class="py-2">{{ m.eotv }}</td>
                          <td class="py-2">{{ m.bev }}</td>
                          <td class="text-start pe-4 py-2 small text-muted">{{ m.marcas || '—' }}</td>
                        </tr>
                        <!-- Fila Mejor -->
                        <tr style="background: #e8f0fe; border-top: 2px solid var(--marca-accion);">
                          <td class="ps-4 py-2 fw-bold text-dark">Mejor</td>
                          <td class="py-2 fw-bold">{{ mejorManiobra(resumenBorrador).fvc }}</td>
                          <td class="py-2 fw-bold">{{ mejorManiobra(resumenBorrador).fev1 }}</td>
                          <td class="py-2 fw-bold">{{ mejorManiobra(resumenBorrador).ratio }}</td>
                          <td class="py-2 fw-bold">{{ mejorManiobra(resumenBorrador).fef }}</td>
                          <td class="py-2 fw-bold">{{ mejorManiobra(resumenBorrador).pef }}</td>
                          <td class="py-2 fw-bold">{{ mejorManiobra(resumenBorrador).fet }}</td>
                          <td class="py-2 fw-bold">{{ mejorManiobra(resumenBorrador).fivc }}</td>
                          <td class="py-2 fw-bold">{{ mejorManiobra(resumenBorrador).pif }}</td>
                          <td class="py-2 fw-bold">{{ mejorManiobra(resumenBorrador).eotv }}</td>
                          <td class="py-2 fw-bold">—</td>
                          <td class="text-start pe-4 py-2 fw-bold">—</td>
                        </tr>
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>

              <!-- ========== DICTAMEN / DIAGNÓSTICO IA ========== -->
              <div class="card border-0 shadow-sm mb-3" style="border-radius: 12px; border-left: 4px solid var(--marca-accion) !important;">
                <div class="card-body p-4">
                  <div class="d-flex align-items-start">
                    <div class="rounded-3 d-flex align-items-center justify-content-center me-3 flex-shrink-0"
                        style="width: 40px; height: 40px; background: #e8f0fe;">
                      <i class="fas fa-clipboard-list text-primary" style="font-size: 1.1rem;"></i>
                    </div>
                    <div class="flex-grow-1">
                      <h6 class="fw-bold mb-2" style="color: var(--marca-accion); font-size: 0.95rem;">Diagnóstico</h6>
                      <div v-for="d in dictamenVisible(resumenBorrador).filter(x => x.etiqueta !== 'Recomendaciones' && x.etiqueta !== 'Restricciones')" :key="d.etiqueta" class="mb-2">
                        <strong class="text-dark">{{ d.etiqueta }}: </strong>
                        <span class="text-muted">{{ d.valor }}</span>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <!-- ========== RESTRICCIONES Y RECOMENDACIONES ========== -->
              <div class="card border-0 shadow-sm mb-3" style="border-radius: 12px; border-left: 4px solid #f59e0b !important;"
                  v-if="advertenciasIA(resumenBorrador).length || dictamenVisible(resumenBorrador).some(d => d.etiqueta === 'Recomendaciones' || d.etiqueta === 'Restricciones')">
                <div class="card-body p-4">
                  <div class="d-flex align-items-start">
                    <div class="rounded-3 d-flex align-items-center justify-content-center me-3 flex-shrink-0"
                        style="width: 40px; height: 40px; background: #fef3c7;">
                      <i class="fas fa-exclamation-triangle text-warning" style="font-size: 1.1rem;"></i>
                    </div>
                    <div class="flex-grow-1">
                      <h6 class="fw-bold mb-2" style="color: #d97706; font-size: 0.95rem;">Restricciones y recomendaciones</h6>
                      <div v-for="d in dictamenVisible(resumenBorrador).filter(x => x.etiqueta === 'Restricciones' || x.etiqueta === 'Recomendaciones')" :key="d.etiqueta" class="mb-2">
                        <strong class="text-dark">{{ d.etiqueta }}: </strong>
                        <span class="text-muted" style="font-size: 0.88rem;">{{ d.valor }}</span>
                      </div>
                      <ul class="mb-0 mt-2 ps-3" v-if="advertenciasIA(resumenBorrador).length">
                        <li v-for="(a, i) in advertenciasIA(resumenBorrador)" :key="i" class="text-muted" style="font-size: 0.85rem;">
                          {{ a }}
                        </li>
                      </ul>
                    </div>
                  </div>
                </div>
              </div>

            </div>

            <!-- ========== PIE / FOOTER ========== -->
            <div class="modal-footer bg-white border-0 px-4 py-3" style="border-top: 1px solid #e9ecef;">
              <button type="button" class="btn btn-outline-secondary rounded-pill px-4" @click="cerrarResumen"
                      style="font-size: 0.88rem;">
                <i class="fas fa-times me-1"></i> Cerrar
              </button>
              <div class="ms-auto d-flex gap-2">
                <button
                  type="button"
                  v-if="resumenBorrador.valoracion_id"
                  class="btn btn-outline-primary rounded-pill px-4"
                  @click="imprimirDesdeResumen"
                  style="font-size: 0.88rem;">
                  <i class="fas fa-print me-1"></i> Imprimir
                </button>
                <button type="button" v-if="resumenBorrador.estado !== 'guardado'" class="btn rounded-pill px-4 text-white" @click="revisarDesdeResumen"
                        style="background: #dc3545; font-size: 0.88rem;">
                  <i class="fas fa-pen me-1"></i> Editar
                </button>
                <button type="button" v-if="resumenBorrador.estado !== 'guardado'" class="btn rounded-pill px-4 text-white" @click="confirmarDesdeResumen"
                        style="background: #1a7a4c; font-size: 0.88rem;">
                  <i class="fas fa-check me-1"></i> Confirmar IA
                </button>
              </div>
            </div>

          </div>
        </div>
      </div>
    </div>
    <!--AQUI TERMINA EL MODAL DE LOS DETALLES DEL REPORTE-->
  </div>
</template>

<script>
import Swal from 'sweetalert2'
import clinicaTrabajo from '@/services/ApiServiceClinicaTrabajo'
import { abrirSplashAnillo, actualizarSplashAnillo, cerrarSplashAnillo } from '@/utils/splashAnillo'

// Mapa de la tabla de parámetros. Si los nombres de campo de datos_ia.parametrosFVL
// son distintos, cambia solo los valores de este arreglo.
const CAMPOS_PARAM = [
  { etiqueta: 'FVC', sigla: 'FVC', valor: 'mejor_fvc', pct: 'fvc_porcentaje_predicho', lln: 'fvc_lln', z: 'fvc_z' },
  { etiqueta: 'FEV1', sigla: 'FEV1', valor: 'mejor_fev1', pct: 'fev1_porcentaje_predicho', lln: 'fev1_lln', z: 'fev1_z' },
  { etiqueta: 'FEV1/FVC', sigla: 'RATIO', valor: 'mejor_fev1_fvc', pct: 'fev1_fvc_porcentaje_predicho', lln: 'fev1_fvc_lln', z: 'fev1_fvc_z' },
]

const ETIQUETAS_GENERALES = {
  edad: 'Edad',
  sexo: 'Sexo',
  fecha_nacimiento: 'Fecha de nacimiento',
  fecha_prueba: 'Fecha de la prueba',
  tipo_evaluacion: 'Tipo de evaluación',
  puesto: 'Puesto',
  altura_cm: 'Altura (cm)',
  peso_kg: 'Peso (kg)',
  imc: 'IMC',
  superficie_corporal: 'Superficie corporal (m²)',
  fumador: 'Antecedente de tabaquismo',
  fumador_detalle: 'Detalle de tabaquismo',
  fumador_estado: 'Estado de tabaquismo',
  cigarrillos_dia: 'Cigarrillos al día',
  anos_fumador: 'Años fumador',
  asma: 'Asma',
  epoc: 'EPOC',
  instrumento: 'Instrumento',
}

const ETIQUETAS_DICTAMEN = {
  interpretacion_sistema: 'Interpretación',
  interpretacion_equipo: 'Interpretación del equipo',
  diagnostico_medico: 'Diagnóstico',
  recomendaciones: 'Recomendaciones',
  restricciones: 'Restricciones',
  seguimiento_requerido: 'Seguimiento requerido',
  plazo_proximo_seguimiento: 'Plazo de seguimiento',
  observaciones: 'Observaciones',
}

const decimales = (v, d = 2) => (v != null && v !== '' && !isNaN(Number(v)) ? Number(v).toFixed(d) : 'N/D')

export default {
  name: 'RevisionLoteEspirometria',
  props: {
    loteId: { type: String, required: true }
  },
  data() {
    return {
      borradores: [],
      resumenBorrador: null,
      cargando: false,
      seleccionadoId: null,
      filtroSemaforo: '',
      filtroAptitud: '',
      opcionesSemaforo: [
        { valor: '', etiqueta: 'Todos' },
        { valor: 'rojo', etiqueta: 'Revisar' },
        { valor: 'amarillo', etiqueta: 'Listos' },
        { valor: 'verde', etiqueta: 'Guardados' },
        { valor: 'gris', etiqueta: 'Descartados' }
      ],
      opcionesAptitud: [
        { valor: '', etiqueta: 'Todas' },
        { valor: 'Apto', etiqueta: 'Apto' },
        { valor: 'Apto con restricciones', etiqueta: 'Apto con restricciones' },
        { valor: 'No apto', etiqueta: 'No apto' },
        { valor: 'sin', etiqueta: 'Sin aptitud' }
      ]
    }
  },
  computed: {
    seleccionado() {
      return this.borradores.find(b => b.id === this.seleccionadoId) || null
    },
    esPendientes() {
      return this.loteId === 'pendientes'
    },
    borradoresFiltrados() {
      return this.borradores.filter(b => {
        if (this.filtroSemaforo && this.semaforo(b) !== this.filtroSemaforo) return false
        if (this.filtroAptitud) {
          const aptitud = this.aptitudDe(b)
          if (this.filtroAptitud === 'sin' ? aptitud !== '' : aptitud !== this.filtroAptitud) return false
        }
        return true
      })
    }
  },
  mounted() {
    this.cargar()
  },
  methods: {
    async cargar() {
      this.cargando = true
      try {
        const esPendientes = this.loteId === 'pendientes'
        const params = esPendientes ? { pendientes: 1 } : { lote_id: this.loteId }
        const { data } = await clinicaTrabajo.get('/espirometria-borradores', { params })
        this.borradores = data.data || []

        // Si el reporte seleccionado ya no existe en la lista, se limpia la selección
        if (this.seleccionadoId && !this.seleccionado) {
          this.seleccionadoId = null
        }
      } catch (error) {
        console.error('Error cargando el lote:', error)
        await Swal.fire({
          icon: 'error',
          title: 'No se pudo cargar el lote',
          text: error.response?.data?.message || error.message,
          confirmButtonColor: 'var(--marca-accion)'
        })
      } finally {
        this.cargando = false
      }
    },

    contar(estado) {
      return this.borradores.filter(b => b.estado === estado).length
    },

    contarSemaforo(color) {
      return this.borradores.filter(b => this.semaforo(b) === color).length
    },

    contarAptitud(valor) {
      return this.borradores.filter(b => {
        if (valor === '') return true
        const aptitud = this.aptitudDe(b)
        if (valor === 'sin') return aptitud === ''
        return aptitud === valor
      }).length
    },

    accionDe(borrador, tipo) {
      return borrador.duplicados?.[tipo]?.accion || null
    },

    nombrePaciente(borrador) {
      return borrador.datos_ia?.datosGenerales?.nombre || '—'
    },

    nombreEmpresa(borrador) {
      return borrador.datos_ia?.datosGenerales?.empresa || '—'
    },

    iniciales(borrador) {
      const partes = this.nombrePaciente(borrador).trim().split(/\s+/).filter(Boolean)
      if (!partes.length || partes[0] === '—') return '?'
      return ((partes[0][0] || '') + (partes[1]?.[0] || '')).toUpperCase()
    },

    claseAptitudRl(aptitud) {
      const clases = {
        'Apto': 'rl-apt-ok',
        'Apto con restricciones': 'rl-apt-rest',
        'No apto': 'rl-apt-no'
      }
      return clases[aptitud] || 'rl-apt-otro'
    },

    // Aptitud que propuso la IA al generar el dictamen
    aptitudIA(borrador) {
      return borrador.datos_ia?.dictamen?.campos_completados?.interpretacion?.aptitud || ''
    },

    // Guardados: la aptitud confirmada; borradores: la sugerida por la IA
    aptitudDe(borrador) {
      return borrador.estado === 'guardado'
        ? (borrador.aptitud_confirmada || '')
        : this.aptitudIA(borrador)
    },

    claseAptitud(aptitud) {
      const clases = {
        'Apto': 'badge-success',
        'Apto con restricciones': 'badge-warning',
        'No apto': 'badge-danger'
      }
      return clases[aptitud] || 'badge-light border'
    },

    iconoAptitud(valor) {
      const iconos = {
        'Apto': 'fas fa-check-circle',
        'Apto con restricciones': 'fas fa-exclamation-circle',
        'No apto': 'fas fa-times-circle',
        'sin': 'fas fa-minus-circle'
      }
      return iconos[valor] || 'fas fa-circle'
    },

    colorAptitud(valor) {
      const colores = {
        'Apto': 'rl-fico-ok',
        'Apto con restricciones': 'rl-fico-rest',
        'No apto': 'rl-fico-no',
        'sin': 'rl-fico-sin'
      }
      return colores[valor] || ''
    },

    // Espejo de coincidenciaUnica del servidor: coincidencia exacta, única y activa
    coincidenciaUnica(borrador, tipo) {
      const candidatos = borrador.duplicados?.[tipo]?.candidatos || []
      if (candidatos.length !== 1) return null
      const candidato = candidatos[0]
      if (candidato.nivel !== 'coincidencia') return null
      if (tipo === 'paciente' && candidato.eliminado) return null
      if (tipo === 'empresa' && candidato.inactiva) return null
      return candidato
    },

    motivosRojos(borrador) {
      const motivos = []
      if (borrador.estado === 'guardado' || borrador.estado === 'descartado') return motivos
      if (borrador.estado === 'error') {
        motivos.push('Error de lectura')
        return motivos
      }

      const general = borrador.datos_ia?.datosGenerales || {}
      const parametros = borrador.datos_ia?.parametrosFVL || {}
      const dictamen = borrador.datos_ia?.dictamen || null

      if (this.accionDe(borrador, 'paciente') === 'revision' && !this.coincidenciaUnica(borrador, 'paciente')) motivos.push('Paciente posible duplicado')
      if (this.accionDe(borrador, 'empresa') === 'revision' && !this.coincidenciaUnica(borrador, 'empresa')) motivos.push('Empresa posible duplicada')
      if (!general.nombre) motivos.push('Sin nombre de paciente')
      if (!general.empresa) motivos.push('Sin empresa')
      if (parametros.mejor_fvc == null && parametros.mejor_fev1 == null) motivos.push('Sin parámetros FVL')
      if (!dictamen) {
        motivos.push('Sin dictamen de la IA')
      } else if (dictamen.advertencias?.length) {
        motivos.push('Advertencias de la IA')
      }
      if (!this.aptitudIA(borrador)) motivos.push('Sin aptitud sugerida')

      return motivos
    },

    semaforo(borrador) {
      if (borrador.estado === 'guardado') return 'verde'
      if (borrador.estado === 'descartado') return 'gris'
      return this.motivosRojos(borrador).length ? 'rojo' : 'amarillo'
    },

    claseSemaforo(color) {
      const clases = { rojo: 'badge-danger', amarillo: 'badge-warning', verde: 'badge-success', gris: 'badge-secondary' }
      return clases[color] || 'badge-secondary'
    },

    etiquetaSemaforo(color) {
      const etiquetas = { rojo: 'Revisar', amarillo: 'Listo para confirmar', verde: 'Guardado', gris: 'Descartado' }
      return etiquetas[color] || color
    },

    seleccionar(borrador) {
      this.seleccionadoId = borrador.id
    },

    // Guarda el borrador con el dictamen de la IA. Con silencioso no muestra alertas de error
    async guardarSegunIA(borrador, silencioso = false) {
      try {
        await clinicaTrabajo.post(`/espirometria-borradores/${borrador.id}/confirmar-ia`)
        return true
      } catch (error) {
        console.error('Error al confirmar según IA:', error)
        if (!silencioso) {
          await Swal.fire({
            icon: 'error',
            title: 'No se pudo guardar',
            text: `${this.nombrePaciente(borrador)}: ${error.response?.data?.message || error.message}`,
            confirmButtonColor: 'var(--marca-accion)'
          })
        }
        return false
      }
    },

     // Splash con barra de progreso; se actualiza con cada reporte que termina de guardarse
    mostrarProgreso(titulo, actual, total) {
      const pct = total ? Math.round((actual / total) * 100) : 0
      const html = `
        <div style="height:10px;background:#e2e8f0;border-radius:999px;overflow:hidden;margin:8px 0;">
          <div style="height:100%;width:${pct}%;background:linear-gradient(90deg,#16a34a,#22c55e);transition:width .3s ease;"></div>
        </div>
        <div style="font-size:.8rem;color:#475569;">${actual} de ${total} reportes · ${pct}%</div>`
      if (Swal.isVisible()) {
        Swal.update({ title: titulo, html })
      } else {
        Swal.fire({
          title: titulo,
          html,
          allowOutsideClick: false,
          allowEscapeKey: false,
          showConfirmButton: false
        })
      }
    },

    // Confirma todos los reportes amarillos del lote, con el anillo de progreso real
    async confirmarAmarillos() {
      const amarillos = this.borradores.filter(b => this.semaforo(b) === 'amarillo')
      if (!amarillos.length) return

      const confirmacion = await Swal.fire({
        icon: 'question',
        title: `¿Guardar ${amarillos.length} reporte(s) según IA?`,
        text: 'Solo se guardan los reportes listos (amarillos). Los rojos no se tocan.',
        showCancelButton: true,
        confirmButtonText: 'Sí, guardar',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: '#28a745',
        cancelButtonColor: '#6c757d'
      })
      if (!confirmacion.isConfirmed) return

      const total = amarillos.length
      const inicio = Date.now()
      let guardados = 0
      let hechos = 0
      abrirSplashAnillo({ titulo: 'Guardando reportes según IA', texto: 'reportes procesados', total })

      for (const borrador of amarillos) {
        if (await this.guardarSegunIA(borrador, true)) guardados++
        hechos++
        actualizarSplashAnillo(hechos, total)
      }

      await cerrarSplashAnillo(inicio)
      await this.cargar()

      await Swal.fire({
        icon: guardados === total ? 'success' : 'warning',
        title: 'Listo',
        text: `Guardados: ${guardados} de ${total}.`,
        confirmButtonColor: 'var(--marca-accion)'
      })
    },

    descargarReporte(borrador) {
      window.open(`/espirometria-imprimir/${borrador.valoracion_id}?download=1`, '_blank')
    },

    async descartar(borrador) {
      const confirmacion = await Swal.fire({
        icon: 'warning',
        title: '¿Descartar este reporte?',
        text: 'Se marcará como descartado y no se guardará en el expediente.',
        showCancelButton: true,
        confirmButtonText: 'Sí, descartar',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d'
      })
      if (!confirmacion.isConfirmed) return

      try {
        await clinicaTrabajo.delete(`/espirometria-borradores/${borrador.id}`)
        if (this.seleccionadoId === borrador.id) this.seleccionadoId = null
        await this.cargar()
      } catch (error) {
        console.error('Error al descartar el borrador:', error)
        await Swal.fire({
          icon: 'error',
          title: 'No se pudo descartar',
          text: error.response?.data?.message || error.message,
          confirmButtonColor: 'var(--marca-accion)'
        })
      }
    },

    // Master emite este evento cuando la valoración ya quedó guardada
    async alGuardarBorrador() {
      this.seleccionadoId = null
      await this.cargar()
    },

    etiquetaEstado(estado) {
      const etiquetas = {
        pendiente: 'Pendiente',
        en_revision: 'En revisión',
        guardado: 'Guardado',
        descartado: 'Descartado',
        error: 'Error'
      }
      return etiquetas[estado] || estado
    },

    claseEstado(estado) {
      const clases = {
        pendiente: 'badge-secondary',
        en_revision: 'badge-warning',
        guardado: 'badge-success',
        descartado: 'badge-dark',
        error: 'badge-danger'
      }
      return clases[estado] || 'badge-secondary'
    },

    abrirResumen(b) {
      this.resumenBorrador = b
    },
    cerrarResumen() {
      this.resumenBorrador = null
    },

    // Confirma el reporte abierto en el resumen, con el mismo anillo del lote
    async confirmarDesdeResumen() {
      const b = this.resumenBorrador
      this.cerrarResumen()
      const inicio = Date.now()
      abrirSplashAnillo({ titulo: 'Guardando valoración', texto: 'reporte procesado', total: 1 })

      const guardado = await this.guardarSegunIA(b, true)
      actualizarSplashAnillo(1, 1)
      await cerrarSplashAnillo(inicio)

      if (guardado) {
        await this.cargar()
      } else {
        await Swal.fire({
          icon: 'error',
          title: 'No se pudo guardar',
          text: this.nombrePaciente(b),
          confirmButtonColor: 'var(--marca-accion)'
        })
      }
    },
    
    revisarDesdeResumen() {
      const b = this.resumenBorrador
      this.cerrarResumen()
      this.seleccionar(b)
    },
    imprimirDesdeResumen() {
      if (!this.resumenBorrador?.valoracion_id) return
      window.open(`/espirometria-imprimir/${this.resumenBorrador.valoracion_id}`, '_blank')
    },
    interpretacionIA(b) {
      // El archivo tiene prioridad, igual que en confirmarIA del servidor
      const dictamen = b.datos_ia?.dictamen?.campos_completados?.interpretacion || {}
      return { ...dictamen, ...(b.datos_ia?.interpretacion || {}) }
    },
    advertenciasIA(b) {
      return b.datos_ia?.dictamen?.advertencias || []
    },
    filasParametros(b) {
      const p = b.datos_ia?.parametrosFVL || {}
      return CAMPOS_PARAM.map((c) => {
        const v = p[c.valor]
        const lln = p[c.lln]
        let estado = 'N/D'
        let clase = 'text-muted'
        if (v != null && lln != null) {
          const bajo = Number(v) < Number(lln)
          estado = bajo ? 'Bajo LLN' : 'Normal'
          clase = bajo ? 'text-danger' : 'text-success'
        }
        return {
          ...c,
          valorShow: v == null ? 'N/D' : (c.sigla === 'RATIO' ? `${v}%` : v),
          predShow: p[c.pct] != null ? `${p[c.pct]}%` : 'N/D',
          llnShow: lln ?? 'N/D',
          zShow: p[c.z] ?? 'N/D',
          estado,
          clase,
        }
      })
    },
    calculosGenerales(b) {
      const g = b.datos_ia?.datosGenerales || {}
      const salida = []
      if (g.fecha_nacimiento && g.fecha_prueba) {
        const [ny, nm, nd] = String(g.fecha_nacimiento).split('-').map(Number)
        const [py, pm, pd] = String(g.fecha_prueba).split('-').map(Number)
        let edad = py - ny
        if (pm < nm || (pm === nm && pd < nd)) edad--
        salida.push({ etiqueta: 'Edad', valor: `${edad} años` })
      }
      const peso = Number(g.peso_kg)
      const altura = Number(g.altura_cm)
      if (peso > 0 && altura > 0) {
        salida.push({ etiqueta: 'IMC', valor: (peso / ((altura / 100) ** 2)).toFixed(1) })
      }
      return salida
    },
    formatearFechaCorta(valor) {
      const partes = String(valor).split('-')
      return partes.length === 3 ? `${partes[2]}/${partes[1]}/${partes[0]}` : valor
    },
    formatearValorGeneral(k, v) {
      if (typeof v === 'boolean') return v ? 'Sí' : 'No'
      if (k === 'fecha_nacimiento' || k === 'fecha_prueba') return this.formatearFechaCorta(v)
      return v
    },
    // Antecedente: sale del estado (Exfumador o Activo = Sí). Sin estado, usa el flag guardado
    antecedenteTabaquismo(g) {
      const estado = g.fumador_estado
      if (estado === 'Exfumador' || estado === 'Activo') return 'Sí'
      if (estado === 'Nunca fumó') return 'No'
      if (typeof g.fumador === 'boolean') return g.fumador ? 'Sí' : 'No'
      return null
    },
    datosGeneralesVisibles(b) {
      const g = b.datos_ia?.datosGenerales || {}
      const excluir = ['nombre', 'empresa', 'remitido_por', 'prescrito_por', 'edad', 'imc', 'fumador']
      const crudos = Object.entries(g)
        .filter(([k, v]) => !excluir.includes(k) && v !== null && v !== '' && typeof v !== 'object')
        .map(([k, v]) => ({
          etiqueta: ETIQUETAS_GENERALES[k] || k.replace(/_/g, ' '),
          valor: this.formatearValorGeneral(k, v),
        }))
      const antecedente = this.antecedenteTabaquismo(g)
      return [
        ...this.calculosGenerales(b),
        ...crudos,
        ...(antecedente ? [{ etiqueta: ETIQUETAS_GENERALES.fumador, valor: antecedente }] : []),
      ]
    },
    dictamenVisible(b) {
      const excluir = ['aptitud', 'calidad_sesion']
      return Object.entries(this.interpretacionIA(b))
        .filter(([k, v]) => !excluir.includes(k) && v !== null && v !== '' && typeof v !== 'object')
        .map(([k, v]) => ({
          etiqueta: ETIQUETAS_DICTAMEN[k] || k.replace(/_/g, ' '),
          valor: typeof v === 'boolean' ? (v ? 'Sí' : 'No') : v,
        }))
    },
    maniobrasVisibles(b) {
      return (b.datos_ia?.parametrosFVL?.maniobras || []).map((m) => ({
        numero: m.numero,
        fvc: decimales(m.fvc_l),
        fev1: decimales(m.fev1_l),
        ratio: m.fev1_fvc_ratio != null ? `${m.fev1_fvc_ratio}%` : 'N/D',
        fef: decimales(m.fef25_75),
        pef: decimales(m.pef_l_s),
        fet: decimales(m.fet_s, 1),
        fivc: decimales(m.fivc_l),
        pif: decimales(m.pif_l_s),
        eotv: decimales(m.eotv_l),
        bev: decimales(m.bev_l),
        marcas: Array.isArray(m.marcados) && m.marcados.length ? m.marcados.join(', ') : '—',
      }))
    },
    mejorManiobra(b) {
      const p = b.datos_ia?.parametrosFVL || {}
      return {
        fvc: decimales(p.mejor_fvc),
        fev1: decimales(p.mejor_fev1),
        ratio: p.mejor_fev1_fvc != null ? `${p.mejor_fev1_fvc}%` : 'N/D',
        fef: decimales(p.mejor_fef25_75),
        pef: decimales(p.mejor_pef),
        fet: decimales(p.mejor_fet, 1),
        fivc: decimales(p.mejor_fivc),
        pif: decimales(p.mejor_pif),
        eotv: decimales(p.mejor_eotv),
        bev: '—',
      }
    },
    variabilidadIA(b) {
      const p = b.datos_ia?.parametrosFVL || {}
      return {
        fvc: p.fvc_var_l ?? 'N/D',
        fev1: p.fev1_var_l ?? 'N/D',
      }
    },
    
    // ✅ NUEVO: helper que convierte CUALQUIER valor a string seguro
    normalizarTexto(valor) {
      if (valor === null || valor === undefined) return '';
      if (typeof valor === 'string') return valor.toLowerCase().trim();
      if (typeof valor === 'number' || typeof valor === 'boolean') return String(valor).toLowerCase();
      if (Array.isArray(valor)) return valor.map(v => this.normalizarTexto(v)).join(' ');
      if (typeof valor === 'object') {
        return this.normalizarTexto(valor.texto || valor.valor || valor.nombre || valor.label || '');
      }
      return '';
    },

    // ✅ REEMPLAZA este método
    badgeColorParametro(sigla) {
      const texto = this.normalizarTexto(sigla);
      const colores = {
        'fvc': 'badge-fvc',
        'fev1': 'badge-fev1',
        'ratio': 'badge-ratio',
        'fef25-75': 'badge-fef',
        'pef': 'badge-fvc',
      };
      return colores[texto] || 'badge-primary';
    },

    // ✅ REEMPLAZA este método
    iconoClase(etiqueta, valor) {
      const iconos = {
        'Edad': 'fas fa-birthday-cake text-primary',
        'IMC': 'fas fa-weight text-info',
        'Fecha de nacimiento': 'far fa-calendar-alt text-primary',
        'Fecha de la prueba': 'far fa-calendar-check text-success',
        'Sexo': this.iconoSexo(valor),
        'Altura (cm)': 'fas fa-ruler-vertical text-info',
        'Peso (kg)': 'fas fa-weight-hanging text-warning',
        'Asma': 'fas fa-lungs-virus text-danger',
        'EPOC': 'fas fa-lungs text-danger',
        'Detalle de tabaquismo': 'fas fa-smoking text-secondary',
        'Antecedente de tabaquismo': 'fas fa-history text-secondary',
      };
      return iconos[etiqueta] || 'fas fa-info-circle text-muted';
    },

    // ✅ REEMPLAZA este método (usa normalizarTexto)
    iconoSexo(valor) {
      const texto = this.normalizarTexto(valor);
      if (!texto) return 'fas fa-user text-muted';

      if (
        texto.includes('femenino') ||
        texto.includes('mujer') ||
        texto.includes('female') ||
        texto === 'f'
      ) {
        return 'fas fa-venus text-pink';
      }
      if (
        texto.includes('masculino') ||
        texto.includes('hombre') ||
        texto.includes('male') ||
        texto === 'm'
      ) {
        return 'fas fa-mars text-blue';
      }
      return 'fas fa-user text-muted';
    },

    // ✅ REEMPLAZA este método (usa normalizarTexto)
    iconoColor(etiqueta, valor) {
      const colores = {
        'Edad': 'var(--marca-claro)',
        'IMC': '#e0f2fe',
        'Fecha de nacimiento': 'var(--marca-claro)',
        'Fecha de la prueba': '#d1fae5',
        'Sexo': this.colorSexo(valor),
        'Altura (cm)': '#e0f2fe',
        'Peso (kg)': '#fef3c7',
        'Asma': '#fee2e2',
        'EPOC': '#fee2e2',
        'Detalle de tabaquismo': '#f3f4f6',
        'Antecedente de tabaquismo': '#f3f4f6',
      };
      return colores[etiqueta] || '#f3f4f6';
    },

    // ✅ REEMPLAZA este método (usa normalizarTexto) — este es el que te crasheaba
    colorSexo(valor) {
      const texto = this.normalizarTexto(valor);
      if (!texto) return '#f3f4f6';

      if (
        texto.includes('femenino') ||
        texto.includes('mujer') ||
        texto.includes('female') ||
        texto === 'f'
      ) {
        return '#fce7f3'; // Rosa claro
      }
      if (
        texto.includes('masculino') ||
        texto.includes('hombre') ||
        texto.includes('male') ||
        texto === 'm'
      ) {
        return 'var(--marca-claro)'; // Azul claro
      }
      return '#f3f4f6'; // Gris claro por defecto
    },

    volverBuscador() {
      window.location.href = '/buscador-pacientes-clinicaTrabajo'
    },

  }
}
</script>

<style scoped>
.revision-lote-espirometria {
  background: #f4f6f9;
  min-height: 100vh;
  padding: 15px;
}
.badge {
  font-size: 0.75rem;
  padding: 0.35rem 0.65rem;
  font-weight: 600;
}

/* Badges de colores por parámetro */
.badge-fvc {
  background-color: var(--marca-claro) !important;
  color: var(--marca-accion) !important;
}

.badge-fev1 {
  background-color: #e0f2fe !important;
  color: #0369a1 !important;
}

.badge-ratio {
  background-color: #d1fae5 !important;
  color: #065f46 !important;
}

.badge-fef {
  background-color: #fef3c7 !important;
  color: #92400e !important;
}

/* Scrollbar personalizado para el modal */
.modal-dialog-scrollable .modal-body::-webkit-scrollbar {
  width: 6px;
}

.modal-dialog-scrollable .modal-body::-webkit-scrollbar-track {
  background: #f1f3f5;
  border-radius: 3px;
}

.modal-dialog-scrollable .modal-body::-webkit-scrollbar-thumb {
  background: #adb5bd;
  border-radius: 3px;
}

/* Transición suave en las tarjetas */
.card {
  transition: box-shadow 0.2s ease;
}

.card:hover {
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08) !important;
}

.text-pink {
  color: #ec4899 !important;
}

.text-blue {
  color: var(--marca-accion) !important;
}

.rl-card { border-radius: 14px; overflow: hidden; border: 1px solid #e2e8f0; }

.rl-hdr { background: var(--marca-accion); color: #fff; padding: 14px 18px; gap: 12px; }
.rl-hdr-ic { width: 40px; height: 40px; border-radius: 10px; background: rgba(255,255,255,.18); display: flex; align-items: center; justify-content: center; margin-right: 12px; }
.rl-hdr-title { font-weight: 700; font-size: 1.05rem; }
.rl-hdr-sub { font-size: .75rem; opacity: .85; }
.rl-pills { display: flex; gap: 8px; flex-wrap: wrap; }
.rl-pill { background: rgba(255,255,255,.14); border: 1px solid rgba(255,255,255,.22); border-radius: 10px; padding: 5px 10px; min-width: 84px; }
.rl-pill strong { display: block; font-size: 1rem; line-height: 1.1; }
.rl-pill small { font-size: .62rem; text-transform: uppercase; letter-spacing: .4px; opacity: .9; }
.rl-pill-rojo { background: rgba(220,38,38,.22); }
.rl-pill-amar { background: rgba(217,119,6,.22); }
.rl-pill-verde { background: rgba(22,163,74,.22); }

.rl-bar { display: flex; align-items: center; gap: 14px; flex-wrap: wrap; padding: 10px 14px; background: #fafbfc; border-bottom: 1px solid #e2e8f0; }
.rl-flt { display: flex; align-items: center; gap: 6px; }
.rl-flt-lbl { font-size: .7rem; color: #475569; font-weight: 700; text-transform: uppercase; letter-spacing: .4px; }
.rl-seg { display: inline-flex; background: #f1f5f9; border-radius: 9px; padding: 3px; }
.rl-seg button { border: 0; background: transparent; color: #475569; font-size: .76rem; padding: 5px 9px; border-radius: 7px; cursor: pointer; font-weight: 500; }
.rl-seg button.on { background: var(--marca-accion); color: #fff; }
.rl-btn-ok { margin-left: auto; background: #16a34a; color: #fff; border: 0; border-radius: 9px; padding: 7px 14px; font-size: .8rem; font-weight: 600; }

.rl-table th { background: #f8fafc; color: #475569; font-size: .66rem; text-transform: uppercase; letter-spacing: .5px; font-weight: 700; white-space: nowrap; border-bottom: 1px solid #e2e8f0; }
.rl-row.rl-sel { background: var(--marca-claro-suave); box-shadow: inset 3px 0 0 var(--marca-accion); }
.rl-idx { display: inline-flex; align-items: center; justify-content: center; width: 24px; height: 24px; border-radius: 7px; background: #f1f5f9; color: #64748b; font-weight: 700; font-size: .72rem; }
.rl-row.rl-sel .rl-idx { background: var(--marca-accion); color: #fff; }
.rl-file .rl-pdf { color: #dc2626; margin-right: 4px; }
.rl-pac { display: flex; align-items: center; gap: 8px; }
.rl-av { width: 30px; height: 30px; border-radius: 50%; background: var(--marca-accion); color: #fff; font-size: .66rem; font-weight: 700; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; }
.rl-pac-nombre { font-weight: 600; }
.rl-emp { display: flex; align-items: center; gap: 8px; }
.rl-emp-ic { width: 30px; height: 30px; border-radius: 8px; background: #e6f9f0; color: #16a34a; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: .8rem; }
.rl-emp-nombre { font-weight: 500; color: #334155; }

.rl-flt-lbl i { color: var(--marca-accion); margin-right: 3px; }
.rl-seg button { display: inline-flex; align-items: center; gap: 5px; }
.rl-fdot { font-size: .45rem; }
.rl-fdot-rojo { color: #dc2626; }
.rl-fdot-amarillo { color: #d97706; }
.rl-fdot-verde { color: #16a34a; }
.rl-fdot-gris { color: #6b7280; }
.rl-fico { font-size: .7rem; color: #64748b; }
.rl-seg button.on .rl-fdot,
.rl-seg button.on .rl-fico { color: #fff; }
.rl-match { color: #16a34a; font-size: .68rem; display: block; margin-top: 2px; }
.rl-dup { display: inline-block; font-size: .65rem; background: #fef3c7; color: #92400e; padding: 1px 6px; border-radius: 4px; font-weight: 700; margin-top: 2px; }

.rl-sem { display: inline-flex; align-items: center; gap: 6px; padding: 3px 9px; border-radius: 20px; font-size: .7rem; font-weight: 700; white-space: nowrap; }
.rl-dot { font-size: .45rem; }
.rl-sem-rojo { background: #fee2e2; color: #991b1b; }
.rl-sem-rojo .rl-dot { color: #dc2626; }
.rl-sem-amarillo { background: #fef3c7; color: #92400e; }
.rl-sem-amarillo .rl-dot { color: #d97706; }
.rl-sem-verde { background: #dcfce7; color: #166534; }
.rl-sem-verde .rl-dot { color: #16a34a; }
.rl-sem-gris { background: #e5e7eb; color: #374151; }
.rl-sem-gris .rl-dot { color: #6b7280; }
.rl-motivo { display: inline-block; font-size: .64rem; background: #fff; color: #991b1b; border: 1px solid #fecaca; padding: 1px 6px; border-radius: 4px; margin: 4px 3px 0 0; }

.rl-apt { display: inline-block; padding: 3px 9px; border-radius: 6px; font-size: .7rem; font-weight: 700; color: #fff; }
.rl-apt-ok { background: #16a34a; }
.rl-apt-rest { background: #d97706; }
.rl-apt-no { background: #dc2626; }
.rl-apt-otro { background: #64748b; }
.rl-ia { color: var(--marca-accion); font-size: .64rem; display: block; margin-top: 3px; }

.rl-acts { display: inline-flex; gap: 5px; align-items: center; }
.rl-act { border: 0; border-radius: 7px; font-size: .74rem; padding: 5px 9px; cursor: pointer; font-weight: 500; display: inline-flex; align-items: center; gap: 5px; }
.rl-act:disabled { opacity: .4; cursor: not-allowed; }
.rl-act-ok { background: #16a34a; color: #fff; }
.rl-act-rev { background: #fff; color: var(--marca-accion); border: 1px solid #bfdbfe; }
.rl-act-dl { background: #fff; color: #0284c7; border: 1px solid #bae6fd; width: 30px; justify-content: center; }
.rl-act-des { background: #fff; color: #dc2626; border: 1px solid #fecaca; width: 30px; justify-content: center; }

.rl-fico-ok { color: #16a34a; }
.rl-fico-rest { color: #d97706; }
.rl-fico-no { color: #dc2626; }
.rl-fico-sin { color: #6b7280; }

.rl-det-card { border-radius: 14px; overflow: hidden; }
.rl-det-hdr { display: flex; align-items: center; gap: 12px; padding: 14px 18px; background: #f8fafc; border-bottom: 1px solid #e2e8f0; }
.rl-det-ic { width: 40px; height: 40px; border-radius: 10px; background: #e8f0fe; color: var(--marca-accion); display: inline-flex; align-items: center; justify-content: center; font-size: 1rem; flex-shrink: 0; }
.rl-det-titulo { font-weight: 700; color: #0f172a; font-size: .95rem; }
.rl-det-sub { font-size: .75rem; color: #64748b; }

.rl-dup-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; padding: 14px 18px; }
.rl-dup-box { border: 1px solid #e2e8f0; border-radius: 10px; padding: 12px 14px; background: #fff; }
.rl-dup-lbl { font-size: .66rem; text-transform: uppercase; letter-spacing: .5px; font-weight: 700; color: #475569; margin-bottom: 8px; }
.rl-dup-lbl i { color: var(--marca-accion); margin-right: 4px; }
.rl-dup-ok { color: #16a34a; font-weight: 600; font-size: .88rem; }
.rl-dup-aviso { color: #d97706; font-weight: 600; font-size: .82rem; margin-bottom: 6px; }
.rl-dup-aviso i { margin-right: 3px; }
.rl-cand { display: flex; align-items: center; gap: 10px; background: #fffbeb; border: 1px solid #fde68a; border-radius: 8px; padding: 8px 10px; margin-bottom: 6px; }
.rl-cand-txt { flex: 1; min-width: 0; }
.rl-cand-nombre { font-weight: 600; color: #0f172a; font-size: .86rem; }
.rl-cand-meta { font-size: .74rem; color: #64748b; }
.rl-cand-sim { background: #d97706; color: #fff; border-radius: 6px; padding: 2px 7px; font-size: .7rem; font-weight: 700; }

.rl-vacio { display: flex; align-items: center; gap: 12px; background: #ecfeff; border: 1px solid #a5f3fc; border-radius: 12px; padding: 14px 18px; }
.rl-vacio-ic { width: 40px; height: 40px; border-radius: 10px; background: #cffafe; color: #0e7490; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; }
.rl-vacio-tit { font-weight: 700; color: #0f172a; font-size: .9rem; }
.rl-vacio-sub { font-size: .8rem; color: #475569; }

@media (max-width: 768px) {
  .rl-dup-grid { grid-template-columns: 1fr; }
}

.rl-volver-wrap {
  display: flex;
  justify-content: flex-end;
  margin-top: -66px;
  margin-bottom: 18px;
}

.rl-volver {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  background: #fff;
  border: 1.5px solid var(--marca-accion);
  color: var(--marca-accion);
  border-radius: 999px;
  padding: 8px 20px;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
  transition: background .2s ease;
}
.rl-volver:hover {
  background: #e3f2fd;
}

</style>