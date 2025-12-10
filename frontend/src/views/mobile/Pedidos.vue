<template>
  <div class="mobile-layout">
    <main class="mobile-page">
      <div class="page-header">
        <h1><i class="bi bi-bag-check"></i> Pedidos</h1>
        <div class="header-actions">
          <button class="btn-add" @click="openModal()">
            <i class="bi bi-plus-circle"></i> Nuevo
          </button>
          <button class="btn-add" @click="exportToPdf()" aria-label="Exportar PDF">
            <i class="bi bi-filetype-pdf"></i>
          </button>
        </div>
      </div>

      <section class="list-section">
        <div class="search-box" v-if="pedidos.length > 0">
          <i class="bi bi-search"></i>
          <input v-model="searchQuery" placeholder="Buscar pedido..." />
        </div>

        <div v-if="filtered.length === 0" class="empty-body">
          <i class="bi bi-bag-check"></i>
          <div class="empty-title">Sé el primero en registrar un pedido</div>
          <div class="empty-sub">Crea tu primer pedido para comenzar</div>
        </div>

        <div v-else class="orders-list">
          <div v-for="p in filtered" :key="p.id" class="order-card">
            <div class="order-header">
              <div class="order-title">
                <i class="bi bi-box"></i>
                <div>
                  <div class="service-name">{{ p.servicio }}</div>
                  <div class="service-code">Código: {{ p.codigoServicio }}</div>
                </div>
              </div>
            </div>
            <div class="order-body">
              <div class="row"><span class="label">Cliente:</span><span class="value">{{ p.cliente || '&#8203;' }}</span></div>
              <div class="row"><span class="label">Proveedor:</span><span class="value">{{ p.proveedor || '&#8203;' }}</span></div>
              <div class="row"><span class="label">Pedido:</span><span class="value">{{ p.fechaPedido || '&#8203;' }}</span></div>
              <div class="row"><span class="label">Entrega:</span><span class="value">{{ p.fechaEntrega || '&#8203;' }}</span></div>
              <div class="row"><span class="label">Tipo:</span><span class="value">{{ p.tipoNombre || '&#8203;' }}</span></div>
              <div class="row"><span class="label">Precio:</span><span class="value price">${{ Number(p.precioUnitario || 0).toFixed(2) }}</span></div>
            </div>
            <div class="order-actions">
              <button class="btn-edit" @click="openModal(p)"><i class="bi bi-pencil"></i> Editar</button>
              <button class="btn-delete" @click="confirmDelete(p)"><i class="bi bi-trash"></i> Eliminar</button>
            </div>
          </div>
        </div>
      </section>

      <!-- Modal Crear/Editar -->
      <div v-if="showModal" class="modal-overlay" @click.self="closeModal">
        <div class="modal">
          <div class="modal-header">
            <h3>{{ editMode ? 'Editar Pedido' : 'Nuevo Pedido' }}</h3>
            <button class="btn-close" @click="closeModal"><i class="bi bi-x"></i></button>
          </div>
          <div class="modal-body">
            <form @submit.prevent="save">
              <div class="form-group">
                <label>Servicio *</label>
                <select v-model="form.serviceId" @change="onServiceChange" required>
                  <option disabled value="">Selecciona un servicio</option>
                  <option v-for="s in services" :key="s.id" :value="s.id">{{ s.nombre }}</option>
                </select>
              </div>
              <div class="form-group">
                <label>Cdigo de Servicio</label>
                <input type="text" v-model="form.codigoServicio" readonly />
              </div>
              <div class="form-group">
                <label>Cliente</label>
                <select v-model="form.clienteId" @change="onClienteChange">
                  <option disabled value="">Selecciona un cliente</option>
                  <option v-for="c in customers" :key="c.id" :value="c.id">
                    {{ c.nombre }} {{ c.apellido }} - {{ c.cedula }}
                  </option>
                </select>
              </div>
              <div class="form-group">
                <label>Proveedor</label>
                <select v-model="form.proveedorId" @change="onProveedorChange">
                  <option disabled value="">Selecciona un proveedor</option>
                  <option v-for="p in providers" :key="p.id" :value="p.id">
                    {{ p.nombre }}
                  </option>
                </select>
              </div>
              <div class="form-row">
                <div class="form-group">
                  <label>Fecha Pedido</label>
                  <input type="date" v-model="form.fechaPedido" />
                </div>
                <div class="form-group">
                  <label>Fecha Entrega</label>
                  <input type="date" v-model="form.fechaEntrega" />
                </div>
              </div>
              <div class="form-group">
                <label>Tipo</label>
                <select v-model="form.tipoId">
                  <option disabled value="">Selecciona un tipo</option>
                  <option v-for="t in tipos" :key="t.id" :value="t.id">
                    {{ t.nombre }}
                  </option>
                </select>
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
          <div class="modal-header danger"><h3>Confirmar Eliminacin</h3></div>
          <div class="modal-body">
            <p>1Eliminar el pedido de <strong>{{ toDelete?.servicio }}</strong>?</p>
            <p class="warning-text">Esta accin no se puede deshacer.</p>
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
import { reactive, ref, computed, onMounted } from 'vue'
import apiClient from '@/apiClient'

const pedidos = ref([])
const services = ref([])
const providers = ref([])
const customers = ref([])
const tipos = ref([])
const searchQuery = ref('')
const showModal = ref(false)
const showDeleteModal = ref(false)
const editMode = ref(false)
const toDelete = ref(null)

const form = reactive({
  id: null,
  tipoId: null,
  tipoNombre: '',
  serviceId: '',
  clienteId: '',
  proveedorId: '',
  codigoServicio: '',
  servicio: '',
  fechaPedido: '',
  precioUnitario: 0,
  cliente: '',
  proveedor: '',
  fechaEntrega: '',
})

const filtered = computed(() => {
  if (!searchQuery.value) return pedidos.value
  const q = searchQuery.value.toLowerCase()
  return pedidos.value.filter(p =>
    (p.servicio || '').toLowerCase().includes(q) ||
    (p.cliente || '').toLowerCase().includes(q) ||
    (p.proveedor || '').toLowerCase().includes(q) ||
    (p.codigoServicio || '').toLowerCase().includes(q)
  )
})

const load = async () => {
  try {
    const { data } = await apiClient.get('/pedidos')
    const rows = data && data.success ? (data.data || []) : []
    pedidos.value = rows.map(r => {
      // Precio base desde la BD
      let precio = Number(r.precio_unitario || 0)
      // Si ya tenemos servicios cargados, forzamos el precio desde products/services
      const svc = services.value.find(s => s.id === r.service_id)
      if (svc && typeof svc.precio !== 'undefined') {
        precio = Number(svc.precio || 0)
      }
      return {
        id: r.id,
        tipoId: r.tipo_id ?? null,
        tipoNombre: r.tipo_nombre || '',
        serviceId: r.service_id,
        codigoServicio: r.service_codigo || '',
        servicio: r.service_nombre || '',
        fechaPedido: r.fecha_pedido || '',
        precioUnitario: precio,
        cliente: r.cliente_nombre || '',
        proveedor: r.proveedor_nombre || '',
        fechaEntrega: r.fecha_entrega || '',
      }
    })
  } catch {
    pedidos.value = []
  }
}

const loadLookups = async () => {
  try {
    const [servicesRes, providersRes, customersRes, tiposRes] = await Promise.all([
      apiClient.get('/services'),
      apiClient.get('/providers'),
      apiClient.get('/clientes'),
      apiClient.get('/tipos_movimiento'),
    ])

    const servicesRows = servicesRes.data && servicesRes.data.success ? (servicesRes.data.data || []) : []
    services.value = servicesRows.map(r => ({ id: r.id, codigo: r.codigo, nombre: r.nombre, precio: r.precio }))

    const providersRows = providersRes.data && providersRes.data.success ? (providersRes.data.data || []) : []
    providers.value = providersRows.map(r => ({ id: r.id, nombre: r.name }))

    const customersRows = customersRes.data && customersRes.data.success ? (customersRes.data.data || []) : []
    customers.value = customersRows.map(r => ({ id: r.id, nombre: r.nombre, apellido: r.apellido, cedula: r.cedula }))
    const tiposRows = tiposRes.data && tiposRes.data.success ? (tiposRes.data.data || []) : []
    tipos.value = tiposRows.map(r => ({ id: r.id, nombre: r.nombre }))
  } catch {
    services.value = []
    providers.value = []
    customers.value = []
  }
}

const onServiceChange = () => {
  const selected = services.value.find(s => s.id === form.serviceId)
  if (selected) {
    form.codigoServicio = selected.codigo || ''
    form.servicio = selected.nombre || ''
    form.precioUnitario = Number(selected.precio || 0)
  } else {
    form.codigoServicio = ''
    form.servicio = ''
    form.precioUnitario = 0
  }
}

const onClienteChange = () => {
  const selected = customers.value.find(c => c.id === form.clienteId)
  form.cliente = selected ? `${selected.nombre} ${selected.apellido} - ${selected.cedula}` : ''
}

const onProveedorChange = () => {
  const selected = providers.value.find(p => p.id === form.proveedorId)
  form.proveedor = selected ? selected.nombre : ''
}

const prefillClienteProveedorFromNames = () => {
  if (!form.clienteId && form.cliente) {
    const foundCliente = customers.value.find(c => {
      const label = `${c.nombre} ${c.apellido} - ${c.cedula}`
      return label === form.cliente
    })
    if (foundCliente) {
      form.clienteId = foundCliente.id
    }
  }

  if (!form.proveedorId && form.proveedor) {
    const foundProv = providers.value.find(p => p.nombre === form.proveedor)
    if (foundProv) {
      form.proveedorId = foundProv.id
    }
  }
}

const openModal = (p = null) => {
  if (p) {
    editMode.value = true
    Object.assign(form, { ...p, clienteId: '', proveedorId: '' })
    prefillClienteProveedorFromNames()
    // Recalcular precioUnitario a partir del servicio seleccionado
    onServiceChange()
  } else {
    editMode.value = false
    Object.assign(form, {
      id: null,
      tipoId: null,
      tipoNombre: '',
      serviceId: '',
      clienteId: '',
      proveedorId: '',
      codigoServicio: '',
      servicio: '',
      fechaPedido: '',
      precioUnitario: 0,
      cliente: '',
      proveedor: '',
      fechaEntrega: '',
    })
    // Asegurar que el precioUnitario quede en 0 hasta seleccionar servicio
    onServiceChange()
  }
  showModal.value = true
}

const closeModal = () => { showModal.value = false }

const save = async () => {
  const payload = {
    company_id: 1,
    service_id: form.serviceId,
    tipo_id: form.tipoId || null,
    cliente_nombre: form.cliente,
    proveedor_nombre: form.proveedor,
    fecha_pedido: form.fechaPedido || null,
    fecha_entrega: form.fechaEntrega || null,
    precio_unitario: form.precioUnitario || 0,
    notas: null,
  }

  try {
    if (editMode.value && form.id) {
      await apiClient.post('/pedidos/update.php', payload, { params: { id: form.id } })
    } else {
      await apiClient.post('/pedidos/create.php', payload)
    }
    await load()
    closeModal()
  } catch {}
}

const confirmDelete = (p) => { toDelete.value = p; showDeleteModal.value = true }
const remove = async () => {
  try {
    await apiClient.delete('/pedidos/delete.php', { params: { id: toDelete.value.id } })
    await load()
  } catch {} finally {
    showDeleteModal.value = false
  }
}

onMounted(async () => {
  // Primero cargamos los servicios para tener sus precios
  await loadLookups()
  // Luego cargamos pedidos y recalculamos precioUnitario desde el servicio
  await load()
})

const exportToPdf = () => {
  window.print()
}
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
  padding-bottom: 100px; /* espacio para la downbar */
  overflow-y: auto;
  -webkit-overflow-scrolling: touch;
  flex: 1;
  width: 100%;
  max-width: 100%;
  box-sizing: border-box;
}

.page-header { display:flex; justify-content: space-between; align-items:center; margin-bottom: 16px; }
.page-header h1 { margin: 0; font-family:'Orbitron', monospace; font-size: 1.5rem; color:#fff; display:flex; align-items:center; gap:8px; }

.btn-add { background: linear-gradient(135deg, #4B0082, #6B1FA8); color:#fff; border:none; padding:10px 16px; border-radius:10px; font-weight:600; cursor:pointer; display:flex; align-items:center; gap:6px; }

.search-box { position: relative; display:flex; align-items:center; margin-bottom: 12px; }
.search-box i { position:absolute; left:10px; color:#a89bb9 }
.search-box input { width:100%; padding:8px 10px 8px 32px; border:1px solid rgba(189,147,255,0.25); background:rgba(255,255,255,0.05); color:#fff; border-radius:8px; }

.orders-list { display:flex; flex-direction:column; gap:12px; }
.order-card { background: rgba(18,0,30,0.9); border:1px solid rgba(138,43,226,0.35); border-radius:12px; padding:10px; }
.order-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:8px; }
.order-title { display:flex; gap:8px; align-items:center; color:#fff; }
.order-title i { color:#bd93ff; }
.service-name { font-weight:600; }
.service-code { font-size:0.8rem; color:#a89bb9; }

.order-body { display:flex; flex-direction:column; gap:4px; margin-bottom:8px; }
.row { display:flex; justify-content:space-between; font-size:0.8rem; }
.label { color:#bd93ff; font-weight:600; }
.value { color:#fff; }
.price { color:#a0ff8f; font-weight:600; }
.delay { color:#ff8074; font-weight:600; }

.order-actions { display:grid; grid-template-columns: 1fr 1fr; gap:8px; }
.btn-edit, .btn-delete { padding:8px; border:none; border-radius:8px; font-weight:600; font-size:0.85rem; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:6px; }
.btn-edit { background: rgba(138,43,226,0.2); color:#bd93ff; }
.btn-delete { background: rgba(255,128,116,0.15); color:#ff8074; }

.empty-body { display:flex; flex-direction:column; align-items:center; justify-content:center; gap:12px; padding: 60px 20px; border: 2px dashed rgba(138,43,226,0.35); border-radius: 16px; background: rgba(189,147,255,0.08); min-height: 50vh; text-align:center }
.empty-body i { font-size: 2.6rem; color:#bd93ff }
.empty-title { font-weight: 800; color: #ffffff; font-size: 1.3rem; }
.empty-sub { font-size: 1rem; color: #c7b8e6; }

.modal-overlay { position: fixed; inset:0; background: rgba(0,0,0,0.75); display:flex; align-items:center; justify-content:center; z-index:1000; padding:16px; }
.modal { background: rgba(18,0,30,0.98); border:1px solid rgba(138,43,226,0.35); border-radius:16px; width:100%; max-width:min(560px, 96vw); max-height:90vh; overflow:hidden; }
.modal-small { max-width: 420px; }
.modal-header { padding:14px; border-bottom:1px solid rgba(138,43,226,0.35); display:flex; justify-content:space-between; align-items:center; }
.modal-header.danger { background: linear-gradient(135deg, rgba(255,128,116,0.15), rgba(255,80,60,0.15)); }
.btn-close { background:none; border:none; color:#fff; font-size:1.4rem; cursor:pointer; }
.modal-body { padding:16px; max-height:calc(90vh - 120px); overflow-y:auto; }

.form-group { margin-bottom:12px; display:flex; flex-direction:column; gap:6px; }
.form-row { display:grid; grid-template-columns: 1fr 1fr; gap:12px; }
.form-group label { color:#f0e1ff; font-size:0.9rem; font-weight:600; }
.form-group input, .form-group select { width:100%; padding:10px 12px; border:1px solid rgba(189,147,255,0.25); background:rgba(255,255,255,0.05); color:#fff; border-radius:8px; font-size:0.9rem; box-sizing:border-box; }

.modal-actions { display:flex; gap:10px; margin-top:16px; }
.btn-cancel, .btn-save, .btn-delete { flex:1; padding:10px; border-radius:8px; font-weight:600; cursor:pointer; }
.btn-cancel { border:1px solid rgba(189,147,255,0.35); background:transparent; color:#fff; }
.btn-save { border:none; background: linear-gradient(135deg, #4B0082, #6B1FA8); color:#fff; }
.btn-delete { border:none; background: linear-gradient(135deg, #ff5040, #ff8074); color:#fff; }

.warning-text { color:#ff8074; font-size:0.85rem; margin-top:8px; }

@media print {
  body {
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
  }

  /* Ocultar controles interactivos en impresión */
  .header-actions,
  .btn-add,
  .search-box,
  .order-actions,
  .modal-overlay {
    display: none !important;
  }

  .mobile-layout,
  .mobile-page {
    background: #ffffff !important;
    color: #000000 !important;
  }

  .page-header h1,
  .label,
  .value,
  .price,
  .service-name,
  .service-code,
  .empty-title,
  .empty-sub {
    color: #000000 !important;
    text-shadow: none !important;
  }

  .orders-list,
  .order-card,
  .order-header,
  .order-body {
    background: #ffffff !important;
    border-color: #000000 !important;
    box-shadow: none !important;
  }

  .empty-body {
    background: #ffffff !important;
    border-color: #000000 !important;
  }
}

</style>
