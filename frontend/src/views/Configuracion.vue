<template>
  <component :is="currentComponent" v-if="isMobile" />
  <div v-else class="layout">
    <Sidebar />
    <main class="page">
      <div class="page-header">
        <h1><i class="bi bi-question-circle"></i> Centro de ayuda ONOXFRI</h1>
      </div>

      <section class="help-section welcome-section">
        <div class="section-header">
          <h2><i class="bi bi-info-circle"></i> Bienvenido a ONOXFRI</h2>
        </div>
        <div class="content-block span-2">
          <p class="intro-text">
            ONOXFRI es un sistema de inventario inteligente pensado para negocios de
            <span class="glow-tag"><i class="bi bi-play-fill glow-icon"></i> streaming</span>, servicios y
            productos digitales. Centraliza el control de stock de cuentas, planes, perfiles, caja, pedidos,
            clientes y reportes para que tengas una vista clara de todo tu negocio en tiempo real.
          </p>
          <p class="intro-text">
            En este centro de ayuda encontrarás una explicación rápida de cada módulo y una guía de
            primeros pasos para que puedas empezar a usar el sistema sin complicaciones.
          </p>
        </div>
      </section>

      <section class="help-section steps-section">
        <div class="section-header">
          <h2><i class="bi bi-1-circle"></i> Primeros pasos en ONOXFRI</h2>
        </div>
        <div class="step-guide">
          <h3 class="step-guide-title"><i class="bi bi-lightning-charge"></i> ¿Cómo empiezo?</h3>
          <ol class="step-list">
            <li class="step-item">
              <span class="step-badge">1</span>
              <div class="step-content">
                <strong>Revisa el Dashboard:</strong>
                <p>Mira los KPIs principales (servicios, stock, valor de inventario) para entender el estado actual.</p>
              </div>
            </li>
            <li class="step-item">
              <span class="step-badge">2</span>
              <div class="step-content">
                <strong>Configura tus servicios:</strong>
                <p>Desde el módulo <em>Servicios</em> registra los servicios o planes que ofreces (plataformas, perfiles, combos), su precio y su stock mínimo.</p>
              </div>
            </li>
            <li class="step-item">
              <span class="step-badge">3</span>
              <div class="step-content">
                <strong>Organiza por categorías y proveedores:</strong>
                <p>Usa <em>Categorías</em> y <em>Proveedores</em> para mantener tu inventario ordenado.</p>
              </div>
            </li>
            <li class="step-item">
              <span class="step-badge">4</span>
              <div class="step-content">
                <strong>Registra tus primeros pedidos:</strong>
                <p>En <em>Pedidos</em> crea movimientos que afecten el inventario y relaciona clientes si corresponde.</p>
              </div>
            </li>
            <li class="step-item">
              <span class="step-badge">5</span>
              <div class="step-content">
                <strong>Consulta reportes:</strong>
                <p>En <em>Reportes</em> revisa el impacto de tus movimientos en inventario, pagos y 
                <span class="glow-tag mini"><i class="bi bi-badge-hd glow-icon"></i> suscripciones</span>.</p>
              </div>
            </li>
          </ol>
        </div>
      </section>

      <section class="help-section modules-section">
        <div class="section-header">
          <h2><i class="bi bi-grid-1x2-fill"></i> Guía de módulos principales</h2>
        </div>
        <div class="modules-grid">
          <div class="module-card">
            <div class="module-icon"><i class="bi bi-speedometer2"></i></div>
            <h3>Dashboard</h3>
            <ul>
              <li>Muestra un resumen del negocio en una sola pantalla.</li>
              <li>Incluye KPIs de servicios, stock total, valor de inventario y empresas.</li>
              <li>Ideal para ver el rendimiento de tus plataformas de streaming y planes más vendidos.</li>
            </ul>
          </div>
          <div class="module-card">
            <div class="module-icon"><i class="bi bi-box-seam"></i></div>
            <h3>Inventario</h3>
            <ul>
              <li>Permite ver el **stock actual** de todos tus servicios/productos.</li>
              <li>Te ayuda a detectar rápidamente **quiebres de stock** y exceso de inventario.</li>
              <li>Controla el estado de las cuentas y perfiles activos.</li>
            </ul>
          </div>
          <div class="module-card">
            <div class="module-icon"><i class="bi bi-broadcast"></i></div>
            <h3>Servicios</h3>
            <ul>
              <li>Administra el **catálogo de servicios**: cuentas, perfiles, planes y combos de streaming.</li>
              <li>Define precios, stock mínimo, categoría, proveedor o plataforma.</li>
              <li>Es la base de los cálculos de stock y valor de inventario de tus suscripciones.</li>
            </ul>
          </div>
          <div class="module-card">
            <div class="module-icon"><i class="bi bi-bag-check"></i></div>
            <h3>Pedidos</h3>
            <ul>
              <li>Registra movimientos que afectan el inventario (entradas/salidas).</li>
              <li>Te permite seguir el flujo de pedidos de **ventas** y **compras** a lo largo del tiempo.</li>
            </ul>
          </div>
        </div>
      </section>
      
      <section class="help-section modules-section">
        <div class="section-header">
          <h2><i class="bi bi-people"></i> Clientes, Proveedores y Empresas</h2>
        </div>
        <div class="modules-grid">
          <div class="module-card">
            <div class="module-icon"><i class="bi bi-person-lines-fill"></i></div>
            <h3>Clientes</h3>
            <ul>
              <li>Almacena los datos de tus clientes.</li>
              <li>Se relaciona con pedidos, pagos, renovaciones y reportes.</li>
            </ul>
          </div>
          <div class="module-card">
            <div class="module-icon"><i class="bi bi-truck"></i></div>
            <h3>Proveedores</h3>
            <ul>
              <li>Registra quién te suministra cada servicio/producto.</li>
              <li>Facilita la gestión de compras y reposiciones de stock.</li>
            </ul>
          </div>
          <div class="module-card">
            <div class="module-icon"><i class="bi bi-tags"></i></div>
            <h3>Categorías</h3>
            <ul>
              <li>Agrupa servicios en categorías lógicas (por tipo, línea de negocio, etc.).</li>
              <li>Ayuda a filtrar y analizar mejor la información en los reportes.</li>
            </ul>
          </div>
          <div class="module-card">
            <div class="module-icon"><i class="bi bi-building"></i></div>
            <h3>Empresas</h3>
            <ul>
              <li>Define la información de la empresa que usa ONOXFRI.</li>
              <li>Se utiliza en encabezados, reportes y otros módulos del sistema.</li>
            </ul>
          </div>
        </div>
      </section>

      <section class="help-section modules-section">
        <div class="section-header">
          <h2><i class="bi bi-cash-coin"></i> Caja, Pagos, Suscripciones y Usuarios</h2>
        </div>
        <div class="modules-grid">
          <div class="module-card">
            <div class="module-icon"><i class="bi bi-cash-coin"></i></div>
            <h3>Caja</h3>
            <ul>
              <li>Controla ingresos y egresos de dinero.</li>
              <li>Permite revisar rápidamente el estado de la caja del día y cierres.</li>
            </ul>
          </div>
          <div class="module-card">
            <div class="module-icon"><i class="bi bi-credit-card"></i></div>
            <h3>Pagos</h3>
            <ul>
              <li>Registra cobros a clientes y otros pagos relevantes (compras a proveedor).</li>
              <li>Se integra con reportes financieros y de movimientos de caja.</li>
            </ul>
          </div>
          <div class="module-card">
            <div class="module-icon"><i class="bi bi-badge-hd"></i></div>
            <h3>Suscripciones</h3>
            <ul>
              <li>Gestiona servicios que se cobran de forma recurrente.</li>
              <li>Ayuda a llevar control de renovaciones, vencimientos y cuentas activas.</li>
            </ul>
          </div>
          <div class="module-card">
            <div class="module-icon"><i class="bi bi-people"></i></div>
            <h3>Usuarios</h3>
            <ul>
              <li>Administra quién puede acceder al sistema.</li>
              <li>Permite asignar roles y delimitar responsabilidades por usuario.</li>
            </ul>
          </div>
        </div>
      </section>

      <section class="help-section reports-section">
        <div class="section-header">
          <h2><i class="bi bi-graph-up"></i> Reportes y buenas prácticas</h2>
        </div>
        <div class="reports-container">
          <div class="content-block item-reportes">
            <h3 class="block-title"><i class="bi bi-graph-up-arrow"></i> Reportes</h3>
            <p>
              En el módulo de reportes puedes generar informes de inventario, movimientos,
              suscripciones, pagos y más. Los reportes se pueden exportar a PDF con el branding de
              ONOXFRI.
            </p>
            <ul>
              <li>Usa los filtros de fecha para **comparar periodos** (día, semana, mes).</li>
              <li>Combina filtros por tipo de reporte para enfocarte en un área específica.</li>
              <li>**Exporta a PDF** para compartir los resultados con tu equipo o gerencia.</li>
            </ul>
          </div>
          <div class="content-block item-practices">
            <h3 class="block-title"><i class="bi bi-stars"></i> Buenas prácticas de uso</h3>
            <ul class="practices-list">
              <li>Registra siempre los movimientos (pedidos, pagos, suscripciones) **el mismo día**.</li>
              <li>Revisa el **Dashboard** al inicio y al final de tu jornada.</li>
              <li>Mantén actualizados tus servicios, categorías y proveedores.</li>
              <li>Usa los reportes para detectar servicios con mejor rendimiento o menor rotación.</li>
            </ul>
          </div>
        </div>
      </section>
    </main>
  </div>
</template>

<script setup>
import { ref, onMounted, onBeforeUnmount, computed, defineAsyncComponent } from 'vue'
import Sidebar from '@/components/Sidebar.vue'

const MobileConfiguracion = defineAsyncComponent(() => import('./mobile/Configuracion.vue'))

const isMobile = ref(window.innerWidth <= 992)
const currentComponent = computed(() => (isMobile.value ? MobileConfiguracion : null))
const handleResize = () => {
  isMobile.value = window.innerWidth <= 992
}

onMounted(() => {
  window.addEventListener('resize', handleResize)
})

onBeforeUnmount(() => {
  window.removeEventListener('resize', handleResize)
})
</script>

<style scoped>
/*
  ==================================================================
  AJUSTES GLOBALES Y BACKGROUND (Mantienen tu estilo base)
  ==================================================================
*/
.layout { display: grid; grid-template-columns: 260px 1fr; height: 100vh; overflow: hidden; }

.page { 
  position: relative; 
  padding: 26px;
  padding-bottom: 40px;
  height: 100vh;
  overflow-y: auto;
  overflow-x: hidden;
  box-sizing: border-box;
  scrollbar-width: thin;
  scrollbar-color: #4B0082 transparent;
}
.page::before {
  content: "";
  position: absolute;
  inset: 0;
  pointer-events: none;
  background:
    radial-gradient(1200px 600px at 10% 10%, rgba(138,43,226,0.10), transparent 60%),
    radial-gradient(900px 500px at 90% 20%, rgba(189,147,255,0.08), transparent 60%),
    linear-gradient(180deg, rgba(255,255,255,0.02), rgba(255,255,255,0.00));
  animation: background-pulse 12s infinite ease-in-out;
  z-index: 0;
}
@keyframes background-pulse {
  0%, 100% { transform: scale(1); opacity: 1; }
  50% { transform: scale(1.02); opacity: 0.85; }
}

/*
  ==================================================================
  SECCIONES Y ENCABEZADOS
  ==================================================================
*/

.page-header { position: relative; z-index: 1; margin-bottom: 30px; }
.page-header h1 { margin: 0; font-family: 'Orbitron', monospace; font-size: 2.2rem; color: #ffffff; display: flex; align-items: center; gap: 12px; text-shadow: 0 0 10px rgba(189,147,255,.55); }

.help-section { 
  position: relative; 
  z-index: 1; 
  background: linear-gradient(180deg, rgba(18,0,30,0.88), rgba(10,0,20,0.88)); 
  border: 1px solid rgba(138,43,226,0.25); 
  border-radius: 18px; 
  padding: 30px; 
  margin-bottom: 30px; 
  box-shadow: 0 10px 40px rgba(138,43,226,0.1); 
  transition: all 0.3s ease;
}

.section-header { margin-bottom: 24px; padding-bottom: 16px; border-bottom: 1px solid rgba(138,43,226,0.4); }
.section-header h2 { margin: 0; font-family: 'Space Grotesk', sans-serif; color: #ffffff; font-size: 1.5rem; display: flex; align-items: center; gap: 12px; font-weight: 700; text-shadow: 0 0 5px rgba(255,255,255,0.1); }

/*
  ==================================================================
  CONTENIDO GENERAL
  ==================================================================
*/
.intro-text { color: #d0c8e0; font-size: 1.05rem; line-height: 1.6; }
.content-block p, .content-block ul { color: #c3bbd1; line-height: 1.6; }

.block-title { 
  color: #f0e1ff; 
  font-size: 1.1rem; 
  font-weight: 600; 
  display: flex; 
  align-items: center; 
  gap: 8px; 
  margin-top: 0;
  margin-bottom: 12px;
}

/* --- Glow Tags --- */
.glow-tag {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 4px 10px;
  margin: 0 4px;
  border-radius: 999px;
  font-size: 0.85rem; 
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  background: radial-gradient(circle at 0 0, rgba(129, 140, 248, 0.8), rgba(59, 130, 246, 0.2));
  box-shadow: 0 0 16px rgba(129, 140, 248, 0.7);
  color: #fff;
}
.glow-tag.mini { font-size: 0.75rem; padding: 2px 8px; }
.glow-icon {
  color: #e5e7eb;
  text-shadow: 0 0 8px rgba(129, 140, 248, 0.9);
}


/*
  ==================================================================
  SECCIÓN: PRIMEROS PASOS (Timeline Style)
  ==================================================================
*/
.step-guide-title { margin: 0 0 20px; color: #bd93ff; font-size: 1.2rem; display: flex; align-items: center; gap: 10px; font-weight: 700; }
.step-list { 
  list-style: none; 
  padding: 0; 
  margin: 0;
  position: relative;
}

/* Línea de tiempo */
.step-list::before {
  content: '';
  position: absolute;
  top: 0;
  left: 20px; 
  width: 2px;
  height: 100%;
  background: rgba(189,147,255,0.3);
  z-index: 1;
}

.step-item {
  display: flex;
  align-items: flex-start;
  margin-bottom: 25px;
  position: relative;
  z-index: 2;
  padding-left: 50px; 
}

.step-badge {
  position: absolute;
  left: 0;
  top: 0;
  width: 42px;
  height: 42px;
  background: linear-gradient(135deg, #4B0082, #8B5CF6);
  border: 2px solid #bd93ff;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #ffffff;
  font-size: 1.1rem;
  font-weight: 700;
  box-shadow: 0 0 15px rgba(138,43,226,0.5);
}

.step-content {
  background: rgba(255,255,255,0.05);
  border-radius: 12px;
  padding: 15px 20px;
  flex-grow: 1;
  border-left: 4px solid #8B5CF6;
  transition: all 0.3s ease;
}

.step-content:hover {
  background: rgba(255,255,255,0.08);
  box-shadow: 0 0 10px rgba(189,147,255,0.3);
}

.step-content strong {
  display: block;
  color: #ffffff;
  font-size: 1rem;
  margin-bottom: 4px;
}
.step-content p {
  margin: 0;
  color: #d0c8e0;
  font-size: 0.95rem;
}


/*
  ==================================================================
  SECCIÓN: MÓDULOS (Cards)
  ==================================================================
*/

.modules-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; }

.module-card {
  background: rgba(255,255,255,0.03); 
  border: 1px solid rgba(189,147,255,0.15); 
  border-radius: 16px; 
  padding: 20px; 
  display: flex; 
  flex-direction: column; 
  gap: 12px; 
  transition: all .3s ease; 
  box-shadow: 0 4px 15px rgba(0,0,0,0.2);
}

.module-card:hover { 
  background: rgba(189,147,255,0.06); 
  border-color: rgba(189,147,255,0.3); 
  transform: translateY(-5px);
  box-shadow: 0 10px 30px rgba(138,43,226,0.3);
}

.module-icon { 
  width: 48px; 
  height: 48px; 
  background: linear-gradient(135deg, rgba(138,43,226,0.4), rgba(189,147,255,0.2)); 
  border-radius: 10px; 
  display: flex; 
  align-items: center; 
  justify-content: center; 
  font-size: 1.5rem; 
  color: #fff;
  border: 1px solid rgba(189,147,255,0.4);
}

.module-card h3 { 
  margin: 0; 
  color: #ffffff; 
  font-size: 1.15rem; 
  font-weight: 700; 
  border-bottom: 1px solid rgba(255,255,255,0.1); 
  padding-bottom: 8px; 
}

.module-card ul { 
  list-style: none; 
  padding: 0; 
  margin: 0; 
  font-size: 0.9rem; 
  color: #c3bbd1;
}

.module-card ul li { 
  margin-bottom: 6px; 
  padding-left: 15px; 
  position: relative;
}

.module-card ul li::before { 
  content: '•'; 
  color: #8B5CF6; 
  font-weight: 900; 
  position: absolute; 
  left: 0; 
  line-height: 1.5;
}


/*
  ==================================================================
  SECCIÓN: REPORTES Y PRÁCTICAS (Two Columns)
  ==================================================================
*/
.reports-container {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}
.item-reportes p {
    margin-bottom: 15px;
}

.practices-list li {
    font-size: 0.95rem;
    color: #c3bbd1;
}

/*
  ==================================================================
  MEDIA QUERIES (Responsividad)
  ==================================================================
*/
@media (max-width: 1300px) {
  .modules-grid { grid-template-columns: repeat(2, 1fr); }
  .reports-container { grid-template-columns: 1fr; }
}

@media (max-width: 1100px) {
  .layout { grid-template-columns: 80px 1fr; }
  .modules-grid { grid-template-columns: 1fr; }
  .reports-container { grid-template-columns: 1fr; }
}

@media (max-width: 768px) {
  .page-header h1 { font-size: 1.8rem; }
  .section-header h2 { font-size: 1.3rem; }
  .help-section { padding: 20px; }
  .step-item { padding-left: 40px; margin-bottom: 20px; }
  .step-badge { width: 32px; height: 32px; font-size: 1rem; }
  .step-list::before { left: 15px; }
}
</style>