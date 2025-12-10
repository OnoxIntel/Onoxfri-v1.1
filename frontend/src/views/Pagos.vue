<template>
  <component :is="currentComponent" v-if="isMobile" />
  <div v-else class="layout">
    <Sidebar />
    <main class="page">
      <div class="page-header">
        <h1 class="page-title"><i class="bi bi-credit-card"></i> Pagos</h1>
        <div class="header-actions">
          <button class="btn-add" @click="openModal()">
            <i class="bi bi-plus-circle"></i> Nuevo Pago
          </button>
        </div>
      </div>

      <section class="table-section">
        <div v-if="pagos.length > 0" class="card">
          <div class="card-header">
            <h3><i class="bi bi-table"></i> Lista de Pagos</h3>
          </div>
          <div class="card-body">
            <div class="table-container">
              <table class="providers-table">
                <thead>
                  <tr>
                    <th>Pedido</th>
                    <th>Cliente</th>
                    <th>Tipo</th>
                    <th>Cuota</th>
                    <th>Monto</th>
                    <th>Método</th>
                    <th>Detalle</th>
                    <th>Estado</th>
                    <th>Fecha</th>
                    <th>Acciones</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="p in pagos" :key="p.id">
                    <td>{{ getPedidoLabel(p.pedido_id) }}</td>
                    <td>{{ getClienteLabel(p.cliente_id) }}</td>
                    <td>{{ getTipoLabel(p.tipo_id) }}</td>
                    <td>{{ formatCuota(p.numero_cuota, p.total_cuotas) }}</td>
                    <td>{{ Number(p.monto).toFixed(2) }}</td>
                    <td>{{ mapMetodoLabel(p.metodo_pago) }}</td>
                    <td class="detalle-cell" :title="getMetodoDetalle(p)">{{ getMetodoDetalle(p) }}</td>
                    <td>
                      <span
                        class="estado-badge"
                        :class="estadoBadgeClass(p.estado, p.numero_cuota, p.total_cuotas)"
                      >
                        {{ mapEstadoLabel(p.estado, p.numero_cuota, p.total_cuotas) }}
                      </span>
                    </td>
                    <td>{{ p.fecha_pago }}</td>
                    <td class="actions">
                      <button class="btn-icon edit" @click="openModal(p)"><i class="bi bi-pencil"></i></button>
                      <button class="btn-icon delete" @click="confirmDelete(p)"><i class="bi bi-trash"></i></button>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
        <div v-else class="empty-body">
          <i class="bi bi-credit-card"></i>
          <div class="empty-title">Todavía no hay pagos registrados</div>
          <div class="empty-sub">Registra tu primer pago para comenzar</div>
        </div>
      </section>

      <!-- Modal Crear/Editar Pago -->
      <div v-if="showModal" class="modal-overlay" @click.self="closeModal">
        <div class="modal">
          <div class="modal-header">
            <h3><i :class="editMode ? 'bi bi-pencil' : 'bi bi-plus-circle'"></i> {{ editMode ? 'Editar Pago' : 'Nuevo Pago' }}</h3>
            <button class="btn-close" @click="closeModal"><i class="bi bi-x"></i></button>
          </div>
          <div class="modal-body">
            <form @submit.prevent="save">
              <div class="form-row">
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
              </div>
              <div class="form-row">
                <div class="form-group">
                  <label>Monto *</label>
                  <input type="number" step="0.01" v-model.number="form.monto" required />
                </div>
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

              <!-- Detalles según método de pago -->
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
              <div class="form-row" v-if="form.metodo_pago === 'tarjeta_credito' || form.metodo_pago === 'tarjeta_debito'">
                <div class="form-group">
                  <label>Últimos 4 dígitos</label>
                  <input type="text" v-model="tarjeta.ultimos4" maxlength="4" placeholder="1234" />
                </div>
              </div>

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
              <div class="form-row" v-if="form.metodo_pago === 'transferencia'">
                <div class="form-group">
                  <label>Referencia</label>
                  <input type="text" v-model="transferencia.referencia" placeholder="Referencia de la transferencia" />
                </div>
              </div>

              <div class="form-row" v-else-if="form.metodo_pago === 'otro'">
                <div class="form-group">
                  <label>Descripción del método</label>
                  <input type="text" v-model="otro.descripcion" placeholder="Describe el método utilizado" />
                </div>
              </div>

              <div class="form-row">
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
              </div>
              <div class="modal-actions">
                <button type="button" class="btn-cancel" @click="closeModal">Cancelar</button>
                <button type="submit" class="btn-save"><i class="bi bi-check-circle"></i> {{ editMode ? 'Actualizar' : 'Guardar' }}</button>
              </div>
            </form>
          </div>
        </div>
      </div>

      <!-- Modal Eliminar Pago -->
      <div v-if="showDeleteModal" class="modal-overlay" @click.self="showDeleteModal = false">
        <div class="modal modal-small">
          <div class="modal-header danger">
            <h3><i class="bi bi-exclamation-triangle"></i> Confirmar Eliminación</h3>
          </div>
          <div class="modal-body">
            <p>¿Eliminar el pago #{{ toDelete?.id }}?</p>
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
import { ref, reactive, computed, defineAsyncComponent, onMounted } from 'vue';
import Sidebar from '@/components/Sidebar.vue';
import { pagosService } from '@/services/pagos.service';
import apiClient from '@/apiClient';

const MobilePagos = defineAsyncComponent(() => import('./mobile/Pagos.vue'));

const isMobile = ref(window.innerWidth <= 992);
const currentComponent = computed(() => isMobile.value ? MobilePagos : null);
window.addEventListener('resize', () => { isMobile.value = window.innerWidth <= 992; });

const pagos = ref([]);
const tipos = ref([]);
const showModal = ref(false);
const showDeleteModal = ref(false);
const editMode = ref(false);
const toDelete = ref(null);

const pedidosOptions = ref([]);
const clientesOptions = ref([]);

// Detalles específicos por método de pago
const tarjeta = reactive({ banco: '', tipo: '', ultimos4: '' });
const pagoMovil = reactive({ banco: '', telefono: '', cedula: '', referencia: '' });
const transferencia = reactive({ banco_origen: '', banco_destino: '', referencia: '' });
const otro = reactive({ descripcion: '' });

const form = reactive({
  id: null,
  pedido_id: null,
  cliente_id: null,
  monto: 0,
  metodo_pago: '',
  detalles_pago: '',
  tarjeta_banco: '',
  tarjeta_info: '', // aquí guardaremos "tipo - ultimos4" o formato similar
  numero_cuota: null,
  total_cuotas: null,
  estado: 'exitoso',
  observaciones: ''
});

const load = async () => {
  try {
    const resp = await pagosService.getAllPagos();
    const data = resp?.data || resp || [];
    pagos.value = Array.isArray(data) ? data : [];
  } catch (e) {
    pagos.value = [];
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

const getMetodoDetalle = (p) => {
  const metodo = (p.metodo_pago || '').toLowerCase();

  // Para efectivo mostramos un texto fijo
  if (metodo === 'efectivo') {
    return 'El cliente pagó en efectivo';
  }

  if (metodo === 'tarjeta_credito' || metodo === 'tarjeta_debito') {
    if (p.tarjeta_banco || p.tarjeta_info) {
      return `${p.tarjeta_banco || ''} ${p.tarjeta_info || ''}`.trim();
    }
  }

  return p.detalles_pago || '—';
};

const formatCuota = (numero, total) => {
  if (!numero || !total) return '—';
  const pct = Math.round((Number(numero) / Number(total)) * 100);
  return `${numero}/${total} (${pct}%)`;
};

const mapMetodoLabel = (value) => {
  switch (value) {
    case 'efectivo':
      return 'Efectivo';
    case 'tarjeta_credito':
      return 'Tarjeta de crédito';
    case 'tarjeta_debito':
      return 'Tarjeta de débito';
    case 'pago_movil':
      return 'Pago móvil';
    case 'transferencia':
      return 'Transferencia bancaria';
    case 'otro':
      return 'Otro';
    default:
      return value || '—';
  }
};

const metodoPlaceholder = computed(() => {
  switch (form.metodo_pago) {
    case 'efectivo':
      return 'Ej: Pago en efectivo en caja principal';
    case 'tarjeta_credito':
      return 'Ej: Visa Banco X, últimos 4 dígitos 1234';
    case 'tarjeta_debito':
      return 'Ej: Débito Banco X, últimos 4 dígitos 5678';
    case 'pago_movil':
      return 'Ej: Pago móvil Banco X, tlf 0412-0000000, ref 123456';
    case 'transferencia':
      return 'Ej: Transferencia Banco X → Banco Y, ref 123456';
    case 'otro':
      return 'Describe brevemente el método utilizado';
    default:
      return 'Describe el método de pago: banco, referencia, tarjeta, etc.';
  }
});

const loadPedidos = async () => {
  try {
    const { data } = await apiClient.get('/pedidos');
    const rows = data && data.success ? (data.data || []) : [];
    pedidosOptions.value = rows;
  } catch (e) {
    pedidosOptions.value = [];
  }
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

const getClienteLabel = (id) => {
  if (!id) return '—';
  const match = clientesOptions.value.find(c => Number(c.id) === Number(id));
  if (!match) return id;
  return `${match.nombre} ${match.apellido ?? ''} - ${match.cedula ?? ''}`.trim();
};

const getPedidoLabel = (id) => {
  if (!id) return '—';
  const match = pedidosOptions.value.find(p => Number(p.id) === Number(id));
  if (!match) return id;
  return match.cliente_nombre || 'Sin cliente';
};

const getTipoLabel = (id) => {
  if (!id) return '—';
  const match = tipos.value.find(t => Number(t.id) === Number(id));
  return match ? match.nombre : id;
};

const mapEstadoLabel = (estado, numeroCuota, totalCuotas) => {
  // Si hay cuotas, sugerimos un estado en función del avance
  if (numeroCuota && totalCuotas) {
    if (Number(numeroCuota) >= Number(totalCuotas)) {
      estado = 'exitoso';
    } else if (estado !== 'fallido') {
      // Si no está marcado explícitamente como fallido, lo tratamos como pendiente
      estado = 'pendiente';
    }
  }

  switch (estado) {
    case 'exitoso':
      return 'Solvente';
    case 'pendiente':
      return 'Pendiente';
    case 'fallido':
      return 'Atrasado';
    default:
      return estado || '—';
  }
};

const estadoBadgeClass = (estado, numeroCuota, totalCuotas) => {
  const label = mapEstadoLabel(estado, numeroCuota, totalCuotas);
  if (label === 'Solvente') return 'estado-solvente';
  if (label === 'Pendiente') return 'estado-pendiente';
  if (label === 'Atrasado') return 'estado-atrasado';
  return '';
};

const openModal = (pago = null) => {
  if (pago) {
    editMode.value = true;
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
    });
    // Sincronizar helpers de tarjeta con los valores existentes
    // Intentar separar tarjeta_info en tipo y últimos 4 si viene en un formato conocido
    const parts = (form.tarjeta_info || '').split('|');
    Object.assign(tarjeta, {
      banco: form.tarjeta_banco,
      tipo: parts[0] || '',
      ultimos4: parts[1] || ''
    });
  } else {
    editMode.value = false;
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
    });
    Object.assign(tarjeta, { banco: '', tipo: '', ultimos4: '' });
    Object.assign(pagoMovil, { banco: '', telefono: '', cedula: '', referencia: '' });
    Object.assign(transferencia, { banco_origen: '', banco_destino: '', referencia: '' });
    Object.assign(otro, { descripcion: '' });
  }
  showModal.value = true;
};

const closeModal = () => {
  showModal.value = false;
};

const save = async () => {
  // Validaciones lógicas de cuotas
  if (form.numero_cuota && !form.total_cuotas) {
    alert('Debes indicar el total de cuotas si especificas el número de cuota.');
    return;
  }
  if (form.total_cuotas && !form.numero_cuota) {
    alert('Debes indicar el número de cuota si especificas el total de cuotas.');
    return;
  }
  if (form.numero_cuota && form.total_cuotas && form.numero_cuota > form.total_cuotas) {
    alert('El número de cuota no puede ser mayor que el total de cuotas.');
    return;
  }

  // Ajustar automáticamente el estado según las cuotas si existen
  if (form.numero_cuota && form.total_cuotas) {
    if (form.numero_cuota >= form.total_cuotas) {
      form.estado = 'exitoso'; // Solvente
    } else if (form.estado !== 'fallido') {
      form.estado = 'pendiente'; // Pendiente mientras no sea fallido
    }
  }

  // Construir detalles_pago a partir de los campos específicos del método
  let detalles = '';
  // Por defecto, limpiamos datos de tarjeta; solo se llenan si el método es tarjeta
  form.tarjeta_banco = '';
  form.tarjeta_info = '';

  switch (form.metodo_pago) {
    case 'tarjeta_credito':
    case 'tarjeta_debito':
      // Sincronizar campos planos para backend/tabla
      form.tarjeta_banco = tarjeta.banco;
      // Guardamos tipo y últimos 4 en un solo campo separado por |
      const tipo = tarjeta.tipo || '';
      const ultimos4 = tarjeta.ultimos4 || '';
      form.tarjeta_info = tipo || ultimos4 ? `${tipo}|${ultimos4}` : '';

      if (form.tarjeta_banco || form.tarjeta_info) {
        // Para el detalle legible mostramos algo como: BancoX Visa ••••1234
        const tipoLabel = tipo;
        const ultimosLabel = ultimos4 ? `••••${ultimos4}` : '';
        const tarjetaDetalle = `${tipoLabel} ${ultimosLabel}`.trim();
        detalles = `${mapMetodoLabel(form.metodo_pago)} - ${form.tarjeta_banco || ''} ${tarjetaDetalle}`.trim();
      }
      break;
    case 'pago_movil':
      if (pagoMovil.banco || pagoMovil.telefono || pagoMovil.cedula || pagoMovil.referencia) {
        detalles = `Pago móvil ${pagoMovil.banco || ''} - Tlf ${pagoMovil.telefono || ''} - CI ${pagoMovil.cedula || ''} - Ref ${pagoMovil.referencia || ''}`.trim();
      }
      break;
    case 'transferencia':
      if (transferencia.banco_origen || transferencia.banco_destino || transferencia.referencia) {
        detalles = `Transf. ${transferencia.banco_origen || ''} → ${transferencia.banco_destino || ''} - Ref ${transferencia.referencia || ''}`.trim();
      }
      break;
    case 'efectivo':
      detalles = 'Pago en efectivo';
      break;
    case 'otro':
      detalles = otro.descripcion || '';
      break;
    default:
      detalles = form.detalles_pago || '';
  }

  form.detalles_pago = detalles;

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
  };

  try {
    if (editMode.value && form.id) {
      await pagosService.updatePago(form.id, payload);
    } else {
      await pagosService.createPago(payload);
    }
    await load();
  } catch (e) {
    // manejar error si quieres
  }

  closeModal();
};

const confirmDelete = (pago) => {
  toDelete.value = pago;
  showDeleteModal.value = true;
};

const remove = async () => {
  if (!toDelete.value) return;
  try {
    await pagosService.deletePago(toDelete.value.id);
    await load();
  } catch (e) {
    // manejar error si quieres
  }
  showDeleteModal.value = false;
  toDelete.value = null;
};

onMounted(() => {
  load();
  loadPedidos();
  loadClientes();
  loadTipos();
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
.detalle-cell {
  max-width: 220px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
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

.readonly-field {
  padding: 10px 14px;
  border: 1px solid rgba(189,147,255,0.25);
  background: rgba(20,0,35,0.6);
  border-radius: 8px;
  color: #ffffff;
  font-size: 0.9rem;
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
  background: rgba(160,255,143,0.15);
  color: #a0ff8f;
}

.estado-pendiente {
  background: rgba(255,215,128,0.15);
  color: #ffd780;
}

.estado-atrasado {
  background: rgba(255,128,116,0.15);
  color: #ff8074;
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

  .detalle-cell {
    max-width: 140px;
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
