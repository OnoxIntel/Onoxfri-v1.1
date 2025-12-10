<template>
  <div class="mobile-layout">
    <main class="mobile-page">
      <div class="page-header">
        <h1><i class="bi bi-badge-hd"></i> Suscripciones</h1>
        <button class="btn-add" @click="openModal()">
          <i class="bi bi-plus-circle"></i> Nueva
        </button>
      </div>

      <section class="list-section">
        <div class="search-box" v-if="suscripciones.length > 0">
          <i class="bi bi-search"></i>
          <input v-model="searchQuery" placeholder="Buscar suscripción..." />
        </div>

        <div v-if="filtered.length === 0" class="empty-body">
          <i class="bi bi-badge-hd"></i>
          <div class="empty-title">Todavía no hay suscripciones</div>
          <div class="empty-sub">Crea tu primera suscripción para comenzar</div>
        </div>

        <div v-else class="subs-list">
          <div v-for="s in filtered" :key="s.id" class="sub-card">
            <div class="card-header-row">
              <div class="title">
                <i class="bi bi-person-badge"></i>
                <div>
                  <div class="primary">{{ s.cliente_nombre_completo || 'Sin cliente' }}</div>
                  <div class="secondary">{{ s.servicio_nombre || 'Sin servicio' }}</div>
                </div>
              </div>
              <span class="estado-badge" :class="estadoSuscripcionClass(s)">
                {{ estadoSuscripcionLabel(s) }}
              </span>
            </div>
            <div class="card-body">
              <div class="row">
                <span class="label">Plan:</span>
                <span class="value">{{ mapPlanLabel(s.tipo_plan) }}</span>
              </div>
              <div class="row">
                <span class="label">Tipo:</span>
                <span class="value">{{ getTipoLabel(s.tipo_id) }}</span>
              </div>
              <div class="row">
                <span class="label">Inicio:</span>
                <span class="value">{{ s.fecha_inicio || '—' }}</span>
              </div>
              <div class="row">
                <span class="label">Fin:</span>
                <span class="value">{{ s.fecha_fin || '—' }}</span>
              </div>
              <div class="row">
                <span class="label">Tiempo restante:</span>
                <span class="value">{{ tiempoRestanteLabel(s) }}</span>
              </div>
            </div>
            <div class="card-actions">
              <button class="btn-edit" @click="openModal(s)"><i class="bi bi-pencil"></i> Editar</button>
              <button class="btn-delete" @click="confirmDelete(s)"><i class="bi bi-trash"></i> Eliminar</button>
            </div>
          </div>
        </div>
      </section>

      <!-- Modal Crear/Editar Suscripción -->
      <div v-if="showModal" class="modal-overlay" @click.self="closeModal">
        <div class="modal">
          <div class="modal-header">
            <h3>{{ editMode ? 'Editar Suscripción' : 'Nueva Suscripción' }}</h3>
            <button class="btn-close" @click="closeModal"><i class="bi bi-x"></i></button>
          </div>
          <div class="modal-body">
            <form @submit.prevent="save">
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

              <div class="modal-actions">
                <button type="button" class="btn-cancel" @click="closeModal">Cancelar</button>
                <button type="submit" class="btn-save">{{ editMode ? 'Actualizar' : 'Guardar' }}</button>
              </div>
            </form>
          </div>
        </div>
      </div>

      <!-- Modal Eliminar -->
      <div v-if="showDeleteModal" class="modal-overlay" @click.self="showDeleteModal = false">
        <div class="modal modal-small">
          <div class="modal-header danger">
            <h3>Confirmar Eliminación</h3>
          </div>
          <div class="modal-body">
            <p>¿Eliminar la suscripción de <strong>{{ toDelete?.cliente_nombre_completo || 'cliente' }}</strong>?</p>
            <p class="warning-text">Esta acción no se puede deshacer.</p>
            <div class="modal-actions">
              <button class="btn-cancel" @click="showDeleteModal = false">Cancelar</button>
              <button class="btn-delete" @click="remove">Eliminar</button>
            </div>
          </div>
        </div>
      </div>
    </main>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted, onUnmounted } from 'vue'
import apiClient from '@/apiClient'
import { suscripcionesService } from '@/services/suscripciones.service'

const suscripciones = ref([])
const clientesOptions = ref([])
const serviciosOptions = ref([])
const tipos = ref([])

const searchQuery = ref('')
const showModal = ref(false)
const showDeleteModal = ref(false)
const editMode = ref(false)
const toDelete = ref(null)

const ahoraRef = ref(Date.now())
const loadedAt = ref(Date.now())
let timerId = null

const form = reactive({
  id: null,
  cliente_id: null,
  servicio_id: null,
  tipo_id: null,
  fecha_inicio: '',
  fecha_fin: '',
  estado: 'activa',
  tipo_plan: 'basico',
  tiempo_restante_segundos: null,
})

const filtered = computed(() => {
  const q = searchQuery.value.trim().toLowerCase()
  if (!q) return suscripciones.value
  return suscripciones.value.filter(s => {
    const cliente = String(s.cliente_nombre_completo || '').toLowerCase()
    const servicio = String(s.servicio_nombre || '').toLowerCase()
    return cliente.includes(q) || servicio.includes(q)
  })
})

const load = async () => {
  try {
    const resp = await suscripcionesService.getAllSuscripciones()
    const data = resp?.data || resp || []
    suscripciones.value = Array.isArray(data) ? data : []
    loadedAt.value = Date.now()
  } catch {
    suscripciones.value = []
  }
}

const loadClientes = async () => {
  try {
    const { data } = await apiClient.get('/clientes')
    const rows = data && data.success ? (data.data || []) : []
    clientesOptions.value = rows
  } catch {
    clientesOptions.value = []
  }
}

const loadServicios = async () => {
  try {
    const { data } = await apiClient.get('/services')
    if (data && data.success && Array.isArray(data.data)) {
      serviciosOptions.value = data.data
    } else {
      serviciosOptions.value = []
    }
  } catch {
    serviciosOptions.value = []
  }
}

const loadTipos = async () => {
  try {
    const { data } = await apiClient.get('/tipos_movimiento')
    const rows = data && data.success ? (data.data || []) : []
    tipos.value = rows
  } catch {
    tipos.value = []
  }
}

const mapPlanLabel = (value) => {
  switch (value) {
    case 'basico':
      return 'Básico'
    case 'estandar':
      return 'Estándar'
    case 'premium':
      return 'Premium'
    default:
      return value || '—'
  }
}

const getTipoLabel = (id) => {
  if (!id) return '—'
  const match = tipos.value.find(t => Number(t.id) === Number(id))
  return match ? match.nombre : id
}

const calcularEstadoPorFechas = (item) => {
  // Si tenemos tiempo_restante_segundos, lo usamos como primera referencia para el estado
  if (item && typeof item.tiempo_restante_segundos !== 'undefined' && item.tiempo_restante_segundos !== null) {
    const baseSeg = Number(item.tiempo_restante_segundos)
    if (!Number.isNaN(baseSeg)) {
      const elapsedSeg = Math.floor((ahoraRef.value - loadedAt.value) / 1000)
      const remaining = baseSeg - elapsedSeg
      if (remaining <= 0) {
        return 'vencida'
      }
      return 'vigente'
    }
  }

  const hoy = new Date()
  const inicio = item.fecha_inicio ? new Date(item.fecha_inicio) : null
  const fin = item.fecha_fin ? new Date(item.fecha_fin) : null

  if (inicio && hoy < inicio) {
    return 'programada'
  }

  if (fin && hoy > fin) {
    return 'vencida'
  }

  if (inicio && (!fin || (hoy >= inicio && hoy <= fin))) {
    return 'vigente'
  }

  return item.estado || 'sin_definir'
}

const tiempoRestanteLabel = (item) => {
  if (!item) {
    return '—'
  }

  const baseSeg = Number(item.tiempo_restante_segundos ?? 0)
  if (!baseSeg || Number.isNaN(baseSeg)) {
    return '—'
  }

  const elapsedSeg = Math.floor((ahoraRef.value - loadedAt.value) / 1000)
  const remaining = baseSeg - elapsedSeg

  if (remaining <= 0) {
    return 'Plan agotado'
  }

  const totalSeg = remaining
  const dias = Math.floor(totalSeg / (60 * 60 * 24))
  const horas = Math.floor((totalSeg % (60 * 60 * 24)) / (60 * 60))
  const minutos = Math.floor((totalSeg % (60 * 60)) / 60)
  const segundos = totalSeg % 60

  const pad2 = (n) => String(n).padStart(2, '0')

  return `${dias}:${pad2(horas)}:${pad2(minutos)}:${pad2(segundos)}`
}

const estadoSuscripcionLabel = (item) => {
  const estado = calcularEstadoPorFechas(item)
  switch (estado) {
    case 'vigente':
      return 'Vigente'
    case 'vencida':
      return 'Vencida'
    case 'programada':
      return 'Programada'
    default:
      return 'Sin definir'
  }
}

const estadoSuscripcionClass = (item) => {
  const estado = calcularEstadoPorFechas(item)
  if (estado === 'vigente') return 'estado-vigente'
  if (estado === 'programada') return 'estado-programada'
  if (estado === 'vencida') return 'estado-vencida'
  return ''
}

const openModal = (s = null) => {
  if (s) {
    editMode.value = true
    Object.assign(form, {
      id: s.id,
      cliente_id: s.cliente_id,
      servicio_id: s.servicio_id,
      tipo_id: s.tipo_id ?? null,
      fecha_inicio: s.fecha_inicio,
      fecha_fin: s.fecha_fin,
      estado: s.estado,
      tipo_plan: s.tipo_plan || 'basico',
      tiempo_restante_segundos: s.tiempo_restante_segundos ?? null,
    })
  } else {
    editMode.value = false
    Object.assign(form, {
      id: null,
      cliente_id: null,
      servicio_id: null,
      tipo_id: null,
      fecha_inicio: '',
      fecha_fin: '',
      estado: 'activa',
      tipo_plan: 'basico',
      tiempo_restante_segundos: null,
    })
  }
  showModal.value = true
}

const closeModal = () => {
  showModal.value = false
}

const save = async () => {
  // Calcular estado automáticamente según las fechas
  const estadoCalculado = calcularEstadoPorFechas(form)

  // Determinar tiempo_restante_segundos a partir de fecha_fin
  let tiempoRestanteSegundos = null
  if (form.fecha_fin) {
    const ahora = new Date()
    const fin = new Date(form.fecha_fin)
    const diffMs = fin.getTime() - ahora.getTime()
    if (!Number.isNaN(diffMs)) {
      const totalSeg = Math.floor(diffMs / 1000)
      tiempoRestanteSegundos = totalSeg > 0 ? totalSeg : 0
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
  }

  try {
    if (editMode.value && form.id) {
      await suscripcionesService.updateSuscripcion(form.id, payload)
    } else {
      await suscripcionesService.createSuscripcion(payload)
    }
    await load()
  } catch (e) {
    // manejar error si se desea
  }

  closeModal()
}

const confirmDelete = (s) => {
  toDelete.value = s
  showDeleteModal.value = true
}

const remove = async () => {
  if (!toDelete.value) return
  try {
    await suscripcionesService.deleteSuscripcion(toDelete.value.id)
    await load()
  } catch (e) {
    // manejar error si se desea
  }
  showDeleteModal.value = false
  toDelete.value = null
}

onMounted(async () => {
  await load()
  await loadClientes()
  await loadServicios()
  await loadTipos()
  timerId = setInterval(() => {
    ahoraRef.value = Date.now()
  }, 1000)
})

onUnmounted(() => {
  if (timerId) {
    clearInterval(timerId)
    timerId = null
  }
})
</script>

<style scoped>
.mobile-layout {
  display: flex;
  flex-direction: column;
  height: 100vh;
  width: 100%;
  max-width: 100vw;
  overflow: hidden;
}

.mobile-page {
  position: relative;
  padding: 16px;
  padding-bottom: 100px;
  overflow-y: auto;
  -webkit-overflow-scrolling: touch;
  flex: 1;
  width: 100%;
  max-width: 100%;
  box-sizing: border-box;
}

.page-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 16px;
}

.page-header h1 {
  margin: 0;
  font-family: 'Orbitron', monospace;
  font-size: 1.5rem;
  color: #fff;
  display: flex;
  align-items: center;
  gap: 8px;
}

.btn-add {
  background: linear-gradient(135deg, #4B0082, #6B1FA8);
  color: #fff;
  border: none;
  padding: 10px 16px;
  border-radius: 10px;
  font-weight: 600;
  cursor: pointer;
  display: flex;
  align-items: center;
  gap: 6px;
}

.search-box {
  position: relative;
  display: flex;
  align-items: center;
  margin-bottom: 12px;
}

.search-box i {
  position: absolute;
  left: 10px;
  color: #a89bb9;
}

.search-box input {
  width: 100%;
  padding: 8px 10px 8px 32px;
  border: 1px solid rgba(189, 147, 255, 0.25);
  background: rgba(255, 255, 255, 0.05);
  color: #fff;
  border-radius: 8px;
}

.subs-list {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.sub-card {
  background: rgba(18, 0, 30, 0.9);
  border: 1px solid rgba(138, 43, 226, 0.35);
  border-radius: 12px;
  padding: 12px;
}

.card-header-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 8px;
}

.card-header-row .title {
  display: flex;
  gap: 8px;
  align-items: center;
  color: #fff;
}

.card-header-row .title i {
  color: #bd93ff;
}

.primary {
  font-weight: 600;
}

.secondary {
  font-size: 0.8rem;
  color: #a89bb9;
}

.card-body {
  display: flex;
  flex-direction: column;
  gap: 6px;
  margin-bottom: 10px;
}

.row {
  display: flex;
  justify-content: space-between;
  font-size: 0.85rem;
}

.label {
  color: #bd93ff;
  font-weight: 600;
}

.value {
  color: #fff;
}

.card-actions {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 8px;
}

.btn-edit,
.btn-delete {
  padding: 8px;
  border: none;
  border-radius: 8px;
  font-weight: 600;
  font-size: 0.85rem;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
}

.btn-edit {
  background: rgba(138, 43, 226, 0.2);
  color: #bd93ff;
}

.btn-delete {
  background: rgba(255, 128, 116, 0.15);
  color: #ff8074;
}

.empty-body {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 12px;
  padding: 60px 20px;
  border: 2px dashed rgba(138, 43, 226, 0.35);
  border-radius: 16px;
  background: rgba(189, 147, 255, 0.08);
  min-height: 50vh;
  text-align: center;
}

.empty-body i {
  font-size: 2.6rem;
  color: #bd93ff;
}

.empty-title {
  font-weight: 800;
  color: #ffffff;
  font-size: 1.3rem;
}

.empty-sub {
  font-size: 1rem;
  color: #c7b8e6;
}

.modal-overlay {
  position: fixed;
  inset: 0;
  background: rgba(0, 0, 0, 0.75);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
  padding: 16px;
}

.modal {
  background: rgba(18, 0, 30, 0.98);
  border: 1px solid rgba(138, 43, 226, 0.35);
  border-radius: 16px;
  width: 100%;
  max-width: min(560px, 96vw);
  max-height: 90vh;
  overflow: hidden;
}

.modal-small {
  max-width: 420px;
}

.modal-header {
  padding: 14px;
  border-bottom: 1px solid rgba(138, 43, 226, 0.35);
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.modal-header.danger {
  background: linear-gradient(135deg, rgba(255, 128, 116, 0.15), rgba(255, 80, 60, 0.15));
}

.btn-close {
  background: none;
  border: none;
  color: #fff;
  font-size: 1.4rem;
  cursor: pointer;
}

.modal-body {
  padding: 16px;
  max-height: calc(90vh - 120px);
  overflow-y: auto;
}

.form-group {
  margin-bottom: 12px;
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.form-row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 12px;
}

.form-group label {
  color: #f0e1ff;
  font-size: 0.9rem;
  font-weight: 600;
}

.form-group input,
.form-group select {
  width: 100%;
  padding: 10px 12px;
  border: 1px solid rgba(189, 147, 255, 0.25);
  background: rgba(255, 255, 255, 0.05);
  color: #fff;
  border-radius: 8px;
  font-size: 0.9rem;
  box-sizing: border-box;
}

.readonly-field {
  padding: 10px 12px;
  border: 1px solid rgba(189, 147, 255, 0.25);
  background: rgba(20, 0, 35, 0.6);
  border-radius: 8px;
}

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

.modal-actions {
  display: flex;
  gap: 10px;
  margin-top: 16px;
}

.btn-cancel,
.btn-save,
.btn-delete {
  flex: 1;
  padding: 10px;
  border-radius: 8px;
  font-weight: 600;
  cursor: pointer;
}

.btn-cancel {
  border: 1px solid rgba(189, 147, 255, 0.35);
  background: transparent;
  color: #fff;
}

.btn-save {
  border: none;
  background: linear-gradient(135deg, #4B0082, #6B1FA8);
  color: #fff;
}

.btn-delete {
  border: none;
  background: linear-gradient(135deg, #ff5040, #ff8074);
  color: #fff;
}

.warning-text {
  color: #ff8074;
  font-size: 0.85rem;
  margin-top: 8px;
}
</style>
