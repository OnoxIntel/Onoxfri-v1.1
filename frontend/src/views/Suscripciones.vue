<template>
  <component :is="currentComponent" v-if="isMobile" />
  <div v-else class="layout">
    <Sidebar />
    <main class="page">
      <div class="page-header">
        <h1 class="page-title"><i class="bi bi-badge-hd"></i> Suscripciones</h1>
        <div class="header-actions">
          <button class="btn-add" @click="openModal()">
            <i class="bi bi-plus-circle"></i> Nueva Suscripción
          </button>
        </div>
      </div>

      <section class="table-section">
        <div v-if="suscripciones.length > 0" class="card">
          <div class="card-header">
            <h3><i class="bi bi-table"></i> Lista de Suscripciones</h3>
          </div>
          <div class="card-body">
            <div class="table-container">
              <table class="providers-table">
                <thead>
                  <tr>
                    <th>Cliente</th>
                    <th>Servicio</th>
                    <th>Tipo</th>
                    <th>Plan</th>
                    <th>Estado</th>
                    <th>Inicio</th>
                    <th>Fin</th>
                    <th>Tiempo restante</th>
                    <th>Acciones</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="s in suscripcionesFiltradas" :key="s.id">
                    <td>{{ s.cliente_nombre_completo || s.cliente_id }}</td>
                    <td>{{ s.servicio_nombre || s.servicio_id }}</td>
                    <td>{{ getTipoLabel(s.tipo_id) }}</td>
                    <td>{{ mapPlanLabel(s.tipo_plan) }}</td>
                    <td>
                      <span class="estado-badge" :class="estadoSuscripcionClass(s)">
                        {{ estadoSuscripcionLabel(s) }}
                      </span>
                    </td>
                    <td>{{ s.fecha_inicio || '—' }}</td>
                    <td>{{ s.fecha_fin || '—' }}</td>
                    <td>{{ tiempoRestanteLabel(s) }}</td>
                    <td class="actions">
                      <button class="btn-icon edit" @click="openModal(s)"><i class="bi bi-pencil"></i></button>
                      <button class="btn-icon delete" @click="confirmDelete(s)"><i class="bi bi-trash"></i></button>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
        <div v-else class="empty-body">
          <i class="bi bi-badge-hd"></i>
          <div class="empty-title">Todavía no hay suscripciones</div>
          <div class="empty-sub">Crea tu primera suscripción para comenzar</div>
        </div>
      </section>

      <!-- Modal Crear/Editar Suscripción -->
      <div v-if="showModal" class="modal-overlay" @click.self="closeModal">
        <div class="modal">
          <div class="modal-header">
            <h3><i :class="editMode ? 'bi bi-pencil' : 'bi bi-plus-circle'"></i> {{ editMode ? 'Editar Suscripción' : 'Nueva Suscripción' }}</h3>
            <button class="btn-close" @click="closeModal"><i class="bi bi-x"></i></button>
          </div>
          <div class="modal-body">
            <form @submit.prevent="save">
              <div class="form-row">
                <div class="form-group">
                  <label>Cliente *</label>
                  <select v-model.number="form.cliente_id" required>
                    <option value="">Seleccionar...</option>
                    <option
                      v-for="c in clientesOptions"
                      :key="c.id"
                      :value="c.id"
                    >
                      {{ c.nombre }} {{ c.apellido }} - {{ c.cedula }}
                    </option>
                  </select>
                </div>
                <div class="form-group">
                  <label>Servicio *</label>
                  <select v-model.number="form.servicio_id" required>
                    <option value="">Seleccionar...</option>
                    <option
                      v-for="s in serviciosOptions"
                      :key="s.id"
                      :value="s.id"
                    >
                      {{ s.nombre }} ({{ s.codigo }})
                    </option>
                  </select>
                </div>
              </div>
              <div class="form-row">
                <div class="form-group">
                  <label>Tipo</label>
                  <select v-model="form.tipo_id">
                    <option value="">Sin tipo</option>
                    <option v-for="t in tipos" :key="t.id" :value="t.id">
                      {{ t.nombre }}
                    </option>
                  </select>
                </div>
              </div>
              <div class="form-row">
                <div class="form-group">
                  <label>Plan</label>
                  <select v-model="form.tipo_plan">
                    <option value="basico">Básico</option>
                    <option value="estandar">Estándar</option>
                    <option value="premium">Premium</option>
                  </select>
                </div>
                <div class="form-group">
                  <label>Estado</label>
                  <div class="readonly-field">
                    <span class="estado-badge" :class="estadoSuscripcionClass(form)">
                      {{ estadoSuscripcionLabel(form) }}
                    </span>
                  </div>
                </div>
              </div>
              <div class="form-row">
                <div class="form-group">
                  <label>Fecha de Inicio</label>
                  <input type="date" v-model="form.fecha_inicio" />
                </div>
                <div class="form-group">
                  <label>Fecha de Fin</label>
                  <input type="date" v-model="form.fecha_fin" />
                </div>
              </div>
              <div class="form-row">
                <div class="form-group">
                  <label>Tiempo restante (vista previa)</label>
                  <div class="readonly-field">
                    {{ tiempoRestanteModalLabel(form) }}
                  </div>
                </div>
              </div>
              <div class="modal-actions">
                <button type="button" class="btn-cancel" @click="closeModal">Cancelar</button>
                <button type="submit" class="btn-save"><i class="bi bi-check-circle"></i> {{ editMode ? 'Actualizar' : 'Guardar' }}</button>
              </div>
            </form>
          </div>
        </div>
      </div>

      <!-- Modal Eliminar Suscripción -->
      <div v-if="showDeleteModal" class="modal-overlay" @click.self="showDeleteModal = false">
        <div class="modal modal-small">
          <div class="modal-header danger">
            <h3><i class="bi bi-exclamation-triangle"></i> Confirmar Eliminación</h3>
          </div>
          <div class="modal-body">
            <p>¿Eliminar la suscripción #{{ toDelete?.id }}?</p>
            <p class="warning-text">Esta acción no se puede deshacer.</p>
            <div class="modal-actions">
              <button class="btn-cancel" @click="showDeleteModal = false">Cancelar</button>
              <button class="btn-delete" @click="remove"><i class="bi bi-trash"></i> Eliminar</button>
            </div>
          </div>
        </div>
      </div>
    </main>
  </div>
</template>

<script setup>
import { ref, reactive, computed, defineAsyncComponent, onMounted, onUnmounted } from 'vue';
import Sidebar from '@/components/Sidebar.vue';
import { suscripcionesService } from '@/services/suscripciones.service';
import apiClient from '@/apiClient';

const MobileSuscripciones = defineAsyncComponent(() => import('./mobile/Suscripciones.vue'));

const isMobile = ref(window.innerWidth <= 992);
const currentComponent = computed(() => isMobile.value ? MobileSuscripciones : null);
window.addEventListener('resize', () => { isMobile.value = window.innerWidth <= 992; });

const suscripciones = ref([]);
const ahoraRef = ref(Date.now());
const loadedAt = ref(Date.now());
const filtroServicio = ref('');
const filtroEstado = ref('');
const showModal = ref(false);
const showDeleteModal = ref(false);
const editMode = ref(false);
const toDelete = ref(null);

const clientesOptions = ref([]);
const serviciosOptions = ref([]);
const tipos = ref([]);

const form = reactive({
  id: null,
  cliente_id: null,
  servicio_id: null,
  tipo_id: null,
  fecha_inicio: '',
  fecha_fin: '',
  estado: 'activa',
  tipo_plan: '',
  tiempo_restante_segundos: null,
});

const suscripcionesFiltradas = computed(() => {
  const servicio = filtroServicio.value;
  const estadoFiltro = filtroEstado.value;

  return suscripciones.value.filter((s) => {
    if (servicio && Number(s.servicio_id) !== Number(servicio)) return false;

    if (estadoFiltro) {
      const estadoCalc = calcularEstadoPorFechas(s);
      if (estadoCalc !== estadoFiltro) return false;
    }

    return true;
  });
});

const load = async () => {
  try {
    const resp = await suscripcionesService.getAllSuscripciones();
    const data = resp?.data || resp || [];
    suscripciones.value = Array.isArray(data) ? data : [];
    loadedAt.value = Date.now();
  } catch (e) {
    suscripciones.value = [];
  }
};

const loadTipos = async () => {
  try {
    const { data } = await apiClient.get('/tipos_movimiento');
    const rows = data && data.success ? (data.data || []) : [];
    tipos.value = rows;
  } catch (e) {
    tipos.value = [];
  }
};

const mapPlanLabel = (value) => {
  switch (value) {
    case 'basico':
      return 'Básico';
    case 'estandar':
      return 'Estándar';
    case 'premium':
      return 'Premium';
    default:
      return value || '—';
  }
};

const getTipoLabel = (id) => {
  if (!id) return '—';
  const match = tipos.value.find(t => Number(t.id) === Number(id));
  return match ? match.nombre : id;
};

const calcularEstadoPorFechas = (item) => {
  // Si tenemos tiempo_restante_segundos, lo usamos como primera referencia para el estado
  if (item && typeof item.tiempo_restante_segundos !== 'undefined' && item.tiempo_restante_segundos !== null) {
    const baseSeg = Number(item.tiempo_restante_segundos);
    if (!Number.isNaN(baseSeg)) {
      const elapsedSeg = Math.floor((ahoraRef.value - loadedAt.value) / 1000);
      const remaining = baseSeg - elapsedSeg;
      if (remaining <= 0) {
        return 'vencida';
      }
      // Mientras quede tiempo, consideramos la suscripción vigente
      return 'vigente';
    }
  }

  const hoy = new Date();
  const inicio = item.fecha_inicio ? new Date(item.fecha_inicio) : null;
  const fin = item.fecha_fin ? new Date(item.fecha_fin) : null;

  if (inicio && hoy < inicio) {
    return 'programada';
  }

  if (fin && hoy > fin) {
    return 'vencida';
  }

  if (inicio && (!fin || (hoy >= inicio && hoy <= fin))) {
    return 'vigente';
  }

  return item.estado || 'sin_definir';
};

const estadoSuscripcionLabel = (item) => {
  const estado = calcularEstadoPorFechas(item);
  switch (estado) {
    case 'vigente':
      return 'Vigente';
    case 'vencida':
      return 'Vencida';
    case 'programada':
      return 'Programada';
    default:
      return 'Sin definir';
  }
};

const estadoSuscripcionClass = (item) => {
  const estado = calcularEstadoPorFechas(item);
  if (estado === 'vigente') return 'estado-vigente';
  if (estado === 'programada') return 'estado-programada';
  if (estado === 'vencida') return 'estado-vencida';
  return '';
};

const tiempoRestanteLabel = (item) => {
  if (!item) {
    return '—';
  }

  const baseSeg = Number(item.tiempo_restante_segundos ?? 0);
  if (!baseSeg || Number.isNaN(baseSeg)) {
    return '—';
  }

  const elapsedSeg = Math.floor((ahoraRef.value - loadedAt.value) / 1000);
  const remaining = baseSeg - elapsedSeg;

  if (remaining <= 0) {
    return 'Plan agotado';
  }

  const totalSeg = remaining;
  const dias = Math.floor(totalSeg / (60 * 60 * 24));
  const horas = Math.floor((totalSeg % (60 * 60 * 24)) / (60 * 60));
  const minutos = Math.floor((totalSeg % (60 * 60)) / 60);
  const segundos = totalSeg % 60;

  const pad2 = (n) => String(n).padStart(2, '0');

  // Formato compacto: dias:horas:minutos:segundos
  return `${dias}:${pad2(horas)}:${pad2(minutos)}:${pad2(segundos)}`;
};

const tiempoRestanteModalLabel = (item) => {
  if (!item || !item.fecha_fin) {
    return '—';
  }

  const ahora = new Date();
  const fin = new Date(item.fecha_fin);
  const diffMs = fin.getTime() - ahora.getTime();

  if (Number.isNaN(diffMs)) {
    return '—';
  }

  if (diffMs <= 0) {
    return 'Plan agotado';
  }

  const totalSeg = Math.floor(diffMs / 1000);
  const dias = Math.floor(totalSeg / (60 * 60 * 24));
  const horas = Math.floor((totalSeg % (60 * 60 * 24)) / (60 * 60));
  const minutos = Math.floor((totalSeg % (60 * 60)) / 60);
  const segundos = totalSeg % 60;

  const pad2 = (n) => String(n).padStart(2, '0');
  return `${dias}:${pad2(horas)}:${pad2(minutos)}:${pad2(segundos)}`;
};

const loadClientes = async () => {
  try {
    const { data } = await apiClient.get('/clientes');
    const rows = data && data.success ? (data.data || []) : [];
    clientesOptions.value = rows;
  } catch (e) {
    clientesOptions.value = [];
  }
};

const loadServicios = async () => {
  try {
    const { data } = await apiClient.get('/services');
    if (data && data.success && Array.isArray(data.data)) {
      serviciosOptions.value = data.data;
    } else {
      serviciosOptions.value = [];
    }
  } catch (e) {
    serviciosOptions.value = [];
  }
};

const openModal = (s = null) => {
  if (s) {
    editMode.value = true;
    Object.assign(form, {
      id: s.id,
      cliente_id: s.cliente_id,
      servicio_id: s.servicio_id,
      tipo_id: s.tipo_id ?? null,
      fecha_inicio: s.fecha_inicio,
      fecha_fin: s.fecha_fin,
      estado: s.estado,
      tipo_plan: s.tipo_plan,
      tiempo_restante_segundos: s.tiempo_restante_segundos ?? null,
    });
  } else {
    editMode.value = false;
    Object.assign(form, {
      id: null,
      cliente_id: null,
      servicio_id: null,
      tipo_id: null,
      fecha_inicio: '',
      fecha_fin: '',
      estado: 'activa',
      tipo_plan: '',
      tiempo_restante_segundos: null,
    });
  }
  showModal.value = true;
};

const closeModal = () => {
  showModal.value = false;
};

const save = async () => {
  // Calcular estado automáticamente según las fechas antes de enviar
  const estadoCalculado = calcularEstadoPorFechas(form);

  // Determinar tiempo_restante_segundos automáticamente a partir de fecha_fin
  let tiempoRestanteSegundos = null;
  if (form.fecha_fin) {
    const ahora = new Date();
    const fin = new Date(form.fecha_fin);
    const diffMs = fin.getTime() - ahora.getTime();
    if (!Number.isNaN(diffMs)) {
      const totalSeg = Math.floor(diffMs / 1000);
      tiempoRestanteSegundos = totalSeg > 0 ? totalSeg : 0;
    }
  }

  const payload = {
    cliente_id: form.cliente_id,
    servicio_id: form.servicio_id,
    tipo_id: form.tipo_id,
    fecha_inicio: form.fecha_inicio,
    fecha_fin: form.fecha_fin,
    estado: estadoCalculado,
    tipo_plan: form.tipo_plan,
    tiempo_restante_segundos: tiempoRestanteSegundos,
  };

  try {
    if (editMode.value && form.id) {
      await suscripcionesService.updateSuscripcion(form.id, payload);
    } else {
      await suscripcionesService.createSuscripcion(payload);
    }
    await load();
  } catch (e) {
    // manejar error si quieres
  }

  closeModal();
};

const confirmDelete = (s) => {
  toDelete.value = s;
  showDeleteModal.value = true;
};

const remove = async () => {
  if (!toDelete.value) return;
  try {
    await suscripcionesService.deleteSuscripcion(toDelete.value.id);
    await load();
  } catch (e) {
    // manejar error si quieres
  }
  showDeleteModal.value = false;
  toDelete.value = null;
};
let timerId = null;

onMounted(() => {
  load();
  loadClientes();
  loadServicios();
  loadTipos();
  timerId = setInterval(() => {
    ahoraRef.value = Date.now();
  }, 1000);
});

onUnmounted(() => {
  if (timerId) {
    clearInterval(timerId);
    timerId = null;
  }
});
</script>

<style scoped>
:deep(main.app-main) {
  padding: 0;
  margin: 0;
}

.layout {
  width: 100%;
  height: 100vh;
  display: grid;
  grid-template-columns: 260px minmax(0, 1fr);
  overflow: hidden;
}

.page {
  position: relative;
  padding: 18px 20px;
  padding-bottom: 24px;
  min-height: 0;
  overflow-y: auto;
  box-sizing: border-box;
}

.page-header { display: flex; justify-content: space-between; align-items: center; gap: 16px; }
.page-title {
  margin: 0;
  font-family: 'Orbitron', monospace;
  font-size: 1.8rem;
  color: #ffffff;
  display: flex;
  align-items: center;
  gap: 12px;
}
.header-actions { display: flex; align-items: center; gap: 12px; }

.table-section { margin-top: 12px; }
.card { background: linear-gradient(180deg, rgba(18,0,30,0.9), rgba(10,0,20,0.9)); border: 1px solid rgba(138,43,226,0.35); border-radius: 14px; overflow: hidden; }
.card-header { padding: 10px 12px; background: linear-gradient(135deg, rgba(189,147,255,0.10), rgba(138,43,226,0.10)); border-bottom: 1px solid rgba(138,43,226,0.3); }
.card-header h3 { margin: 0; color: #ffffff; font-weight: 600; font-size: 1rem; display: flex; align-items: center; gap: 6px; }
.card-body { padding: 10px 12px; }

.table-container { overflow-x: auto; }
.providers-table { width: 100%; border-collapse: collapse; }
.providers-table thead { background: rgba(138,43,226,0.15); }
.providers-table th { padding: 8px 10px; text-align: left; color: #f0e1ff; font-weight: 600; font-size: 0.85rem; border-bottom: 1px solid rgba(138,43,226,0.3); }
.providers-table td { padding: 8px 10px; color: #ffffff; font-size: 0.85rem; border-bottom: 1px solid rgba(189,147,255,0.12); }
.actions { display: flex; gap: 8px; }
.btn-icon { width: 32px; height: 32px; border: none; border-radius: 8px; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: all .2s ease; }
.btn-icon.edit { background: rgba(138,43,226,0.2); color: #bd93ff; }
.btn-icon.delete { background: rgba(255,128,116,0.15); color: #ff8074; }

.modal-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.75); display: flex; align-items: center; justify-content: center; z-index: 1000; backdrop-filter: blur(4px); }
.modal { background: linear-gradient(180deg, rgba(18,0,30,0.95), rgba(10,0,20,0.95)); border: 2px solid rgba(138,43,226,0.35); border-radius: 18px; width: 90%; max-width: 640px; max-height: 90vh; overflow: hidden; }
.modal-small { max-width: 450px; }
.modal-header { padding: 20px; border-bottom: 1px solid rgba(138,43,226,0.3); display: flex; justify-content: space-between; align-items: center; }
.btn-close { background: none; border: none; color: #ffffff; font-size: 1.5rem; cursor: pointer; width: 32px; height: 32px; border-radius: 8px; }
.modal-body { padding: 24px; max-height: calc(90vh - 140px); overflow-y: auto; }

.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
.form-group { margin-bottom: 16px; display: flex; flex-direction: column; gap: 6px; }
.form-group label { color: #f0e1ff; font-size: 0.9rem; font-weight: 600; }
.form-group input, .form-group select { padding: 10px 14px; border: 1px solid rgba(189,147,255,0.25); background: rgba(20,0,35,0.85); border-radius: 8px; color: #ffffff; font-size: 0.9rem; }
.form-group input:focus, .form-group select:focus { outline: none; border-color: rgba(189,147,255,0.5); background: rgba(20,0,35,0.95); }

.tiempo-grid {
  display: flex;
  flex-wrap: nowrap;
  justify-content: space-between;
  align-items: center;
  gap: 8px;
  margin-top: 4px;
  width: 100%;
}

.tiempo-item {
  display: flex;
  flex-direction: column;
  gap: 2px;
  min-width: 70px;
}

.tiempo-item span {
  font-size: 0.75rem;
  color: #cbb5ff;
}

.tiempo-item input {
  padding: 6px 10px;
  text-align: center;
}

.helper-text {
  display: block;
  margin-top: 4px;
  font-size: 0.75rem;
  color: #b0a3d6;
}

.modal-actions { display: flex; gap: 12px; justify-content: flex-end; margin-top: 24px; }
.btn-cancel { padding: 10px 20px; border: 1px solid rgba(189,147,255,0.35); background: transparent; color: #ffffff; border-radius: 8px; cursor: pointer; font-weight: 600; }
.btn-save { padding: 10px 20px; border: none; background: linear-gradient(135deg, #4B0082, #6B1FA8); color: #ffffff; border-radius: 8px; cursor: pointer; font-weight: 600; display: flex; align-items: center; gap: 8px; }
.btn-add { padding: 10px 14px; border: none; background: linear-gradient(135deg, #4B0082, #6B1FA8); color: #ffffff; border-radius: 10px; cursor: pointer; font-weight: 700; display: flex; align-items: center; gap: 8px; box-shadow: 0 8px 20px rgba(138,43,226,0.25); transition: transform .12s ease, box-shadow .2s ease; }
.btn-add:hover { box-shadow: 0 10px 26px rgba(138,43,226,0.35); }
.btn-add:active { transform: translateY(1px); }
.btn-delete { padding: 10px 20px; border: none; background: linear-gradient(135deg, #ff5040, #ff8074); color: #ffffff; border-radius: 8px; cursor: pointer; font-weight: 600; display: flex; align-items: center; gap: 8px; }
.warning-text { color: #ff8074; font-size: 0.9rem; margin-top: 8px; }

.empty-body { display:flex; flex-direction:column; align-items:center; justify-content:center; gap:12px; padding: 60px 24px; border: 2px dashed rgba(138,43,226,0.35); border-radius: 18px; background: rgba(189,147,255,0.08); min-height: 45vh; text-align:center }
.empty-body i { font-size: 3rem; color:#bd93ff }

.estado-badge {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 2px 8px;
  border-radius: 999px;
  font-size: 0.75rem;
  font-weight: 600;
  letter-spacing: 0.02em;
}

.estado-vigente {
  background-color: rgba(76, 175, 80, 0.18);
  color: #7CFC98;
  border: 1px solid rgba(76, 175, 80, 0.5);
}

.estado-programada {
  background-color: rgba(255, 193, 7, 0.18);
  color: #FFE082;
  border: 1px solid rgba(255, 193, 7, 0.55);
}

.estado-vencida {
  background-color: rgba(244, 67, 54, 0.18);
  color: #FF8A80;
  border: 1px solid rgba(244, 67, 54, 0.55);
}

@media (max-width: 1100px) {
  .layout { grid-template-columns: 80px 1fr; }
  .form-row { grid-template-columns: 1fr; }
}

@media (max-width: 768px) {
  .layout {
    grid-template-columns: 64px 1fr;
  }

  .page {
    padding: 12px 12px;
  }

  .page-title {
    font-size: 1.4rem;
  }

  .card-body {
    padding: 8px;
  }

  .providers-table th,
  .providers-table td {
    padding: 6px 6px;
    font-size: 0.78rem;
  }

  .modal {
    width: 96%;
    max-width: 520px;
    max-height: 92vh;
  }

  .modal-body {
    padding: 16px;
  }

  .form-group label {
    font-size: 0.8rem;
  }

  .form-group input,
  .form-group select {
    font-size: 0.8rem;
    padding: 8px 10px;
  }

  .btn-add,
  .btn-save,
  .btn-cancel,
  .btn-delete {
    font-size: 0.8rem;
    padding: 8px 14px;
  }

  .btn-icon {
    width: 28px;
    height: 28px;
  }
}
</style>
