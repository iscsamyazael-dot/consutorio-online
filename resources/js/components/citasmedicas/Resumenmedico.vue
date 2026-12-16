<template>
  <div class="sidebar-card">

    <div class="sidebar-title">
      Resumen de citas
    </div>

    <div class="stats-box">

      <div class="stat-item stat-blue">
        <div class="stat-icon">
          <i class="fas fa-calendar-check"></i>
        </div>
        <div class="stat-info">
          <h5>{{ totalCitas }}</h5>
          <span>Total Citas</span>
        </div>
      </div>

      <div class="stat-item stat-purple">
        <div class="stat-icon">
          <i class="fas fa-check-double"></i>
        </div>
        <div class="stat-info">
          <h5>{{ citasConfirmadas }}</h5>
          <span>Confirmadas</span>
        </div>
      </div>

      <div class="stat-item stat-green">
        <div class="stat-icon">
          <i class="fas fa-check-circle"></i>
        </div>
        <div class="stat-info">
          <h5>{{ citasCompletadas }}</h5>
          <span>Completadas</span>
        </div>
      </div>

      <div class="stat-item stat-orange">
        <div class="stat-icon">
          <i class="fas fa-clock"></i>
        </div>
        <div class="stat-info">
          <h5>{{ citasPendientesCount }}</h5>
          <span>Pendientes</span>
        </div>
      </div>

      <div class="stat-item stat-red">
        <div class="stat-icon">
          <i class="fas fa-times-circle"></i>
        </div>
        <div class="stat-info">
          <h5>{{ citasCanceladas }}</h5>
          <span>Canceladas</span>
        </div>
      </div>
      <div class="stat-item stat-amber">
          <div class="stat-icon">
            <i class="fas fa-user-slash"></i>
          </div>
          <div class="stat-info">
            <h5>{{ citasInasistencia }}</h5>
            <span>Inasistencia</span>
          </div>
        </div>
    </div>
  </div>
</template>

<script>
export default {
  name: 'ResumenMedico',

  props: {
    citas: {
      type: Array,
      default: () => []
    }
  },

  computed: {
    totalCitas() {
      return this.citas.length
    },
// Confirmadas: citas con estado "confirmada" o "confirmado"
    citasConfirmadas() {
      return this.citas.filter(c => this.normalizarEstado(c.estado).includes('confirmad')).length
    },
// Completadas: citas con estado "finalizada", "completada" o "atendida"
    citasCompletadas() {
      return this.citas.filter(c => this.normalizarEstado(c.estado).includes('final')
        || this.normalizarEstado(c.estado).includes('completad')
        || this.normalizarEstado(c.estado).includes('atendid')).length
    },
// Pendientes: citas con estado "agendada" o "programada"
    citasPendientesCount() {
      return this.citas.filter(c => this.normalizarEstado(c.estado).includes('agendad')
        || this.normalizarEstado(c.estado).includes('programad')).length
    },
// Canceladas: citas con estado "cancelada" o "anulada"
    citasCanceladas() {
      return this.citas.filter(c => this.normalizarEstado(c.estado).includes('cancelad')).length
    },
// Inasistencia: citas con estado "inasistencia", "ausente" o "no asistio"
    citasInasistencia() {
      return this.citas.filter(c => this.normalizarEstado(c.estado).includes('inasistencia')
    || this.normalizarEstado(c.estado).includes('ausente')
    || this.normalizarEstado(c.estado).includes('no asistio')).length
},
  },

  methods: {
    normalizarEstado(estado) {
      if (!estado) return ''
      return estado
        .toString()
        .trim()
        .toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
    }
  }
}
</script>

<style scoped>
.sidebar-card {
  background: #ffffff;
  border: 1px solid #e5e7eb;
  border-radius: 12px;
  padding: 1.25rem;
}

.sidebar-title {
  font-size: 1rem;
  font-weight: 700;
  color: #1a3c5e;
  margin-bottom: 1rem;
  padding-bottom: 0.75rem;
  border-bottom: 1px solid #e5e7eb;
}

.stats-box {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.stat-item {
  display: flex;
  align-items: center;
  gap: 14px;
  padding: 12px 14px;
  border-radius: 10px;
}

.stat-icon {
  width: 42px;
  height: 42px;
  border-radius: 10px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 18px;
  flex-shrink: 0;
}

.stat-info h5 {
  margin: 0 0 2px;
  font-size: 1.4rem;
  font-weight: 700;
  line-height: 1;
}

.stat-info span {
  font-size: 0.8rem;
  font-weight: 500;
}

/* Azul */
.stat-blue {
  background: var(--marca-claro-suave);
}
.stat-blue .stat-icon {
  background: var(--marca-claro);
  color: var(--marca-accion);
}
.stat-blue .stat-info h5  { color: var(--marca-accion); }
.stat-blue .stat-info span { color: var(--marca-accion); }

/* Morado (Confirmadas) */
.stat-purple {
  background: #f5f3ff;
}
.stat-purple .stat-icon {
  background: #ede9fe;
  color: #7c3aed;
}
.stat-purple .stat-info h5  { color: #6d28d9; }
.stat-purple .stat-info span { color: #8b5cf6; }

/* Verde */
.stat-green {
  background: #f0fdf4;
}
.stat-green .stat-icon {
  background: #dcfce7;
  color: #16a34a;
}
.stat-green .stat-info h5  { color: #15803d; }
.stat-green .stat-info span { color: #22c55e; }

/* Naranja */
.stat-orange {
  background: #fff7ed;
}
.stat-orange .stat-icon {
  background: #ffedd5;
  color: #ea580c;
}
.stat-orange .stat-info h5  { color: #c2410c; }
.stat-orange .stat-info span { color: #f97316; }

/* Rojo */
.stat-red {
  background: #fef2f2;
}
.stat-red .stat-icon {
  background: #fee2e2;
  color: #dc2626;
}
.stat-red .stat-info h5  { color: #b91c1c; }
.stat-red .stat-info span { color: #ef4444; }


/* Ámbar (Inasistencia) */
.stat-amber {
  background: #fffbeb;
}
.stat-amber .stat-icon {
  background: #fef3c7;
  color: #d97706;
}
.stat-amber .stat-info h5  { color: #b45309; }
.stat-amber .stat-info span { color: #f59e0b; }
</style>