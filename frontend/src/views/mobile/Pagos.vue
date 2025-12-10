<template>
  <div class="mobile-layout">
    <main class="mobile-page">
      <div class="page-header">
        <h1><i class="bi bi-credit-card"></i> Pagos</h1>
        <button class="btn-add" @click="openModal()">
          <i class="bi bi-plus-circle"></i> Nuevo
        </button>
      </div>

      <section class="list-section">
        <div class="search-box" v-if="pagos.length > 0">
          <i class="bi bi-search"></i>
          <input v-model="searchQuery" placeholder="Buscar pago..." />
        </div>

        <div v-if="filtered.length === 0" class="empty-body">
          <i class="bi bi-credit-card"></i>
          <div class="empty-title">Todavía no hay pagos registrados</div>
          <div class="empty-sub">Registra tu primer pago para comenzar</div>
        </div>

        <div v-else class="payments-list">
          <div v-for="p in filtered" :key="p.id" class="payment-card">
            <div class="card-header-row">
              <div class="title">
                <i class="bi bi-receipt"></i>
                <div>
                  <div class="primary">{{ getClienteLabel(p.cliente_id) }}</div>
                  <div class="secondary">Pedido: {{ getPedidoLabel(p.pedido_id) }}</div>
                </div>
              </div>
              <span class="estado-badge" :class="estadoBadgeClass(p.estado, p.numero_cuota, p.total_cuotas)">
                {{ mapEstadoLabel(p.estado, p.numero_cuota, p.total_cuotas) }}
              </span>
            </div>
            <div class="card-body">
              <div class="row">
                <span class="label">Monto:</span>
                <span class="value price">${{ Number(p.monto).toFixed(2) }}</span>
              </div>
              <div class="row">
                <span class="label">Tipo:</span>
                <span class="value">{{ getTipoLabel(p.tipo_id) }}</span>
              </div>
              <div class="row">
                <span class="label">Método:</span>
                <span class="value">{{ mapMetodoLabel(p.metodo_pago) }}</span>
              </div>
              <div class="row">
                <span class="label">Detalle:</span>
                <span class="value detalle">{{ getMetodoDetalle(p) }}</span>
              </div>
              <div class="row">
                <span class="label">Cuota:</span>
                <span class="value">{{ formatCuota(p.numero_cuota, p.total_cuotas) }}</span>
              </div>
              <div class="row">
                <span class="label">Fecha:</span>
                <span class="value">{{ p.fecha_pago }}</span>
              </div>
            </div>
            <div class="card-actions">
              <button class="btn-edit" @click="openModal(p)"><i class="bi bi-pencil"></i> Editar</button>
              <button class="btn-delete" @click="confirmDelete(p)"><i class="bi bi-trash"></i> Eliminar</button>
            </div>
          </div>
        </div>
      </section>

      <!-- Modal Crear/Editar Pago -->
      <div v-if="showModal" class="modal-overlay" @click.self="closeModal">
        <div class="modal">
          <div class="modal-header">
            <h3>{{ editMode ? 'Editar Pago' : 'Nuevo Pago' }}</h3>
            <button class="btn-close" @click="closeModal"><i class="bi bi-x"></i></button>
          </div>
          <div class="modal-body">
            <form @submit.prevent="save">
              <div class="form-group">
                <label>Pedido</label>
                <select v-model.number="form.pedido_id">
                  <option value="">Sin pedido</option>
                  <option
                    v-for="ped in pedidosOptions"
                    :key="ped.id"
                    :value="ped.id"
                  >
                    #{{ ped.id }} - {{ ped.cliente_nombre || 'Sin cliente' }} - {{ ped.fecha_pedido || '' }}
                  </option>
                </select>
              </div>
              <div class="form-group">
                <label>Cliente</label>
                <select v-model.number="form.cliente_id">
                  <option value="">Sin cliente</option>
                  <option
                    v-for="c in clientesOptions"
                    :key="c.id"
                    :value="c.id"
                  >
                    {{ c.nombre }} {{ c.apellido }} - {{ c.cedula }}
                  </option>
                </select>
              </div>
              <div class="form-row">
                <div class="form-group">
                  <label>Monto *</label>
                  <input type="number" step="0.01" v-model.number="form.monto" required />
                </div>
                <div class="form-group">
                  <label>Método de Pago</label>
                  <select v-model="form.metodo_pago">
                    <option value="">Seleccionar...</option>
                    <option value="efectivo">Efectivo</option>
                    <option value="tarjeta_credito">Tarjeta de crédito</option>
                    <option value="tarjeta_debito">Tarjeta de débito</option>
                    <option value="pago_movil">Pago móvil</option>
                    <option value="transferencia">Transferencia bancaria</option>
                    <option value="otro">Otro</option>
                  </select>
                </div>
              </div>
              <div class="form-row">
                <div class="form-group">
                  <label>Número de cuota</label>
                  <input type="number" min="1" v-model.number="form.numero_cuota" />
                </div>
                <div class="form-group">
                  <label>Total de cuotas</label>
                  <input type="number" min="1" v-model.number="form.total_cuotas" />
                </div>
              </div>

              <!-- Detalles Tarjeta -->
              <div class="form-row" v-if="form.metodo_pago === 'tarjeta_credito' || form.metodo_pago === 'tarjeta_debito'">
                <div class="form-group">
                  <label>Banco de la tarjeta</label>
                  <input type="text" v-model="tarjeta.banco" placeholder="Banco emisor" />
                </div>
                <div class="form-group">
                  <label>Tipo de tarjeta</label>
                  <select v-model="tarjeta.tipo">
                    <option value="">Seleccionar...</option>
                    <option value="Visa">Visa</option>
                    <option value="Mastercard">Mastercard</option>
                    <option value="American Express">American Express</option>
                    <option value="Discover">Discover</option>
                    <option value="Otra">Otra</option>
                  </select>
                </div>
              </div>
              <div class="form-group" v-if="form.metodo_pago === 'tarjeta_credito' || form.metodo_pago === 'tarjeta_debito'">
                <label>Últimos 4 dígitos</label>
                <input type="text" v-model="tarjeta.ultimos4" maxlength="4" placeholder="1234" />
              </div>

              <!-- Detalles Pago Móvil -->
              <div class="form-row" v-else-if="form.metodo_pago === 'pago_movil'">
                <div class="form-group">
                  <label>Banco</label>
                  <input type="text" v-model="pagoMovil.banco" placeholder="Banco" />
                </div>
                <div class="form-group">
                  <label>Teléfono</label>
                  <input type="text" v-model="pagoMovil.telefono" placeholder="Teléfono asociado" />
                </div>
              </div>
              <div class="form-row" v-if="form.metodo_pago === 'pago_movil'">
                <div class="form-group">
                  <label>Cédula</label>
                  <input type="text" v-model="pagoMovil.cedula" placeholder="V-12345678" />
                </div>
                <div class="form-group">
                  <label>Referencia</label>
                  <input type="text" v-model="pagoMovil.referencia" placeholder="Referencia del pago" />
                </div>
              </div>

              <!-- Detalles Transferencia -->
              <div class="form-row" v-else-if="form.metodo_pago === 'transferencia'">
                <div class="form-group">
                  <label>Banco origen</label>
                  <input type="text" v-model="transferencia.banco_origen" placeholder="Banco origen" />
                </div>
                <div class="form-group">
                  <label>Banco destino</label>
                  <input type="text" v-model="transferencia.banco_destino" placeholder="Banco destino" />
                </div>
              </div>
              <div class="form-group" v-if="form.metodo_pago === 'transferencia'">
                <label>Referencia</label>
                <input type="text" v-model="transferencia.referencia" placeholder="Referencia de la transferencia" />
              </div>

              <!-- Detalles Otro -->
              <div class="form-group" v-else-if="form.metodo_pago === 'otro'">
                <label>Descripción del método</label>
                <input type="text" v-model="otro.descripcion" placeholder="Describe el método utilizado" />
              </div>

              <div class="form-group">
                <label>Estado</label>
                <div class="readonly-field">
                  <span
                    class="estado-badge"
                    :class="estadoBadgeClass(form.estado, form.numero_cuota, form.total_cuotas)"
                  >
                    {{ mapEstadoLabel(form.estado, form.numero_cuota, form.total_cuotas) }}
                  </span>
                </div>
              </div>
              <div class="form-group">
                <label>Observaciones</label>
                <input type="text" v-model="form.observaciones" />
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
            <p>¿Eliminar el pago de <strong>{{ getClienteLabel(toDelete?.cliente_id) }}</strong>?</p>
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
import { ref, reactive, computed, onMounted } from 'vue'
import apiClient from '@/apiClient'

const pagos = ref([])
const pedidosOptions = ref([])
const clientesOptions = ref([])
const tipos = ref([])
const searchQuery = ref('')
const showModal = ref(false)
const showDeleteModal = ref(false)
const editMode = ref(false)
const toDelete = ref(null)

const tarjeta = reactive({ banco: '', tipo: '', ultimos4: '' })
const pagoMovil = reactive({ banco: '', telefono: '', cedula: '', referencia: '' })
const transferencia = reactive({ banco_origen: '', banco_destino: '', referencia: '' })
const otro = reactive({ descripcion: '' })

const form = reactive({
  id: null,
  pedido_id: null,
  cliente_id: null,
  tipo_id: null,
  monto: 0,
  metodo_pago: '',
  detalles_pago: '',
  tarjeta_banco: '',
  tarjeta_info: '',
  numero_cuota: null,
  total_cuotas: null,
  estado: 'exitoso',
  observaciones: ''
})

const filtered = computed(() => {
  if (!searchQuery.value) return pagos.value
  const q = searchQuery.value.toLowerCase()
  return pagos.value.filter(p => {
    return (
      String(getClienteLabel(p.cliente_id)).toLowerCase().includes(q) ||
      String(getPedidoLabel(p.pedido_id)).toLowerCase().includes(q) ||
      String(p.metodo_pago || '').toLowerCase().includes(q)
    )
  })
})

const load = async () => {
  try {
    const { data } = await apiClient.get('/pagos')
    const rows = data && data.success ? (data.data || []) : []
    pagos.value = rows
  } catch {
    pagos.value = []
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

const loadPedidos = async () => {
  try {
    const { data } = await apiClient.get('/pedidos')
    const rows = data && data.success ? (data.data || []) : []
    pedidosOptions.value = rows
  } catch {
    pedidosOptions.value = []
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

const getClienteLabel = (id) => {
  if (!id) return '—'
  const match = clientesOptions.value.find(c => Number(c.id) === Number(id))
  if (!match) return id
  return `${match.nombre} ${match.apellido ?? ''} - ${match.cedula ?? ''}`.trim()
}

const getPedidoLabel = (id) => {
  if (!id) return '—'
  const match = pedidosOptions.value.find(p => Number(p.id) === Number(id))
  if (!match) return `#${id}`
  return `#${match.id} - ${match.cliente_nombre || 'Sin cliente'}`
}

const getTipoLabel = (id) => {
  if (!id) return '—'
  const match = tipos.value.find(t => Number(t.id) === Number(id))
  return match ? match.nombre : id
}

const getMetodoDetalle = (p) => {
  const metodo = (p.metodo_pago || '').toLowerCase()

  if (metodo === 'efectivo') {
    return 'El cliente pagó en efectivo'
  }

  if (metodo === 'tarjeta_credito' || metodo === 'tarjeta_debito') {
    if (p.tarjeta_banco || p.tarjeta_info) {
      return `${p.tarjeta_banco || ''} ${p.tarjeta_info || ''}`.trim()
    }
  }

  return p.detalles_pago || '—'
}

const formatCuota = (numero, total) => {
  if (!numero || !total) return '—'
  const pct = Math.round((Number(numero) / Number(total)) * 100)
  return `${numero}/${total} (${pct}%)`
}

const mapMetodoLabel = (value) => {
  switch (value) {
    case 'efectivo':
      return 'Efectivo'
    case 'tarjeta_credito':
      return 'Tarjeta de crédito'
    case 'tarjeta_debito':
      return 'Tarjeta de débito'
    case 'pago_movil':
      return 'Pago móvil'
    case 'transferencia':
      return 'Transferencia bancaria'
    case 'otro':
      return 'Otro'
    default:
      return value || '—'
  }
}

const mapEstadoLabel = (estado, numeroCuota, totalCuotas) => {
  if (numeroCuota && totalCuotas) {
    if (Number(numeroCuota) >= Number(totalCuotas)) {
      estado = 'exitoso'
    } else if (estado !== 'fallido') {
      estado = 'pendiente'
    }
  }

  switch (estado) {
    case 'exitoso':
      return 'Solvente'
    case 'pendiente':
      return 'Pendiente'
    case 'fallido':
      return 'Atrasado'
    default:
      return estado || '—'
  }
}

const estadoBadgeClass = (estado, numeroCuota, totalCuotas) => {
  const label = mapEstadoLabel(estado, numeroCuota, totalCuotas)
  if (label === 'Solvente') return 'estado-solvente'
  if (label === 'Pendiente') return 'estado-pendiente'
  if (label === 'Atrasado') return 'estado-atrasado'
  return ''
}

const openModal = (pago = null) => {
  if (pago) {
    editMode.value = true
    Object.assign(form, {
      id: pago.id,
      pedido_id: pago.pedido_id,
      cliente_id: pago.cliente_id,
      tipo_id: pago.tipo_id ?? null,
      monto: pago.monto,
      metodo_pago: pago.metodo_pago,
      detalles_pago: pago.detalles_pago ?? '',
      tarjeta_banco: pago.tarjeta_banco ?? '',
      tarjeta_info: pago.tarjeta_info ?? '',
      numero_cuota: pago.numero_cuota ?? null,
      total_cuotas: pago.total_cuotas ?? null,
      estado: pago.estado,
      observaciones: pago.observaciones
    })
    const parts = (form.tarjeta_info || '').split('|')
    Object.assign(tarjeta, {
      banco: form.tarjeta_banco,
      tipo: parts[0] || '',
      ultimos4: parts[1] || ''
    })
  } else {
    editMode.value = false
    Object.assign(form, {
      id: null,
      pedido_id: null,
      cliente_id: null,
      tipo_id: null,
      monto: 0,
      metodo_pago: '',
      detalles_pago: '',
      tarjeta_banco: '',
      tarjeta_info: '',
      numero_cuota: null,
      total_cuotas: null,
      estado: 'exitoso',
      observaciones: ''
    })
    Object.assign(tarjeta, { banco: '', tipo: '', ultimos4: '' })
    Object.assign(pagoMovil, { banco: '', telefono: '', cedula: '', referencia: '' })
    Object.assign(transferencia, { banco_origen: '', banco_destino: '', referencia: '' })
    Object.assign(otro, { descripcion: '' })
  }
  showModal.value = true
}

const closeModal = () => {
  showModal.value = false
}

const save = async () => {
  if (form.numero_cuota && !form.total_cuotas) {
    alert('Debes indicar el total de cuotas si especificas el número de cuota.')
    return
  }
  if (form.total_cuotas && !form.numero_cuota) {
    alert('Debes indicar el número de cuota si especificas el total de cuotas.')
    return
  }
  if (form.numero_cuota && form.total_cuotas && form.numero_cuota > form.total_cuotas) {
    alert('El número de cuota no puede ser mayor que el total de cuotas.')
    return
  }

  if (form.numero_cuota && form.total_cuotas) {
    if (form.numero_cuota >= form.total_cuotas) {
      form.estado = 'exitoso'
    } else if (form.estado !== 'fallido') {
      form.estado = 'pendiente'
    }
  }

  let detalles = ''
  form.tarjeta_banco = ''
  form.tarjeta_info = ''

  switch (form.metodo_pago) {
    case 'tarjeta_credito':
    case 'tarjeta_debito': {
      form.tarjeta_banco = tarjeta.banco
      const tipo = tarjeta.tipo || ''
      const ultimos4 = tarjeta.ultimos4 || ''
      form.tarjeta_info = tipo || ultimos4 ? `${tipo}|${ultimos4}` : ''
      if (form.tarjeta_banco || form.tarjeta_info) {
        const tipoLabel = tipo
        const ultimosLabel = ultimos4 ? `••••${ultimos4}` : ''
        const tarjetaDetalle = `${tipoLabel} ${ultimosLabel}`.trim()
        detalles = `${mapMetodoLabel(form.metodo_pago)} - ${form.tarjeta_banco || ''} ${tarjetaDetalle}`.trim()
      }
      break
    }
    case 'pago_movil':
      if (pagoMovil.banco || pagoMovil.telefono || pagoMovil.cedula || pagoMovil.referencia) {
        detalles = `Pago móvil ${pagoMovil.banco || ''} - Tlf ${pagoMovil.telefono || ''} - CI ${pagoMovil.cedula || ''} - Ref ${pagoMovil.referencia || ''}`.trim()
      }
      break
    case 'transferencia':
      if (transferencia.banco_origen || transferencia.banco_destino || transferencia.referencia) {
        detalles = `Transf. ${transferencia.banco_origen || ''} → ${transferencia.banco_destino || ''} - Ref ${transferencia.referencia || ''}`.trim()
      }
      break
    case 'efectivo':
      detalles = 'Pago en efectivo'
      break
    case 'otro':
      detalles = otro.descripcion || ''
      break
    default:
      detalles = form.detalles_pago || ''
  }

  form.detalles_pago = detalles

  const payload = {
    pedido_id: form.pedido_id,
    cliente_id: form.cliente_id,
    tipo_id: form.tipo_id,
    monto: form.monto,
    metodo_pago: form.metodo_pago,
    detalles_pago: form.detalles_pago,
    tarjeta_banco: form.tarjeta_banco,
    tarjeta_info: form.tarjeta_info,
    numero_cuota: form.numero_cuota,
    total_cuotas: form.total_cuotas,
    estado: form.estado,
    observaciones: form.observaciones
  }

  try {
    if (editMode.value && form.id) {
      await apiClient.put(`/pagos?id=${form.id}`, payload)
    } else {
      await apiClient.post('/pagos', payload)
    }
    await load()
  } catch (e) {}

  closeModal()
}

const confirmDelete = (pago) => {
  toDelete.value = pago
  showDeleteModal.value = true
}

const remove = async () => {
  if (!toDelete.value) return
  try {
    await apiClient.delete('/pagos', { params: { id: toDelete.value.id } })
    await load()
  } catch (e) {} finally {
    showDeleteModal.value = false
    toDelete.value = null
  }
}

onMounted(async () => {
  await load()
  await loadPedidos()
  await loadClientes()
  await loadTipos()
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

.payments-list {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.payment-card {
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

.value.price {
  color: #a0ff8f;
  font-weight: 600;
}

.value.detalle {
  max-width: 180px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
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
  padding: 4px 10px;
  border-radius: 999px;
  font-size: 0.8rem;
  font-weight: 600;
}

.estado-solvente {
  background: rgba(160, 255, 143, 0.15);
  color: #a0ff8f;
}

.estado-pendiente {
  background: rgba(255, 215, 128, 0.15);
  color: #ffd780;
}

.estado-atrasado {
  background: rgba(255, 128, 116, 0.15);
  color: #ff8074;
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
