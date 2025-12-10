<template>
  <div class="mobile-page">
    <div class="top-bar">
      <button class="back-btn" @click="$router.back()">
        <i class="bi bi-arrow-left"></i>
      </button>
      <h1><i class="bi bi-question-circle"></i> Ayuda</h1>
      <div style="width: 40px;"></div>
    </div>

    <div class="content-mobile">

      <section class="help-section">
        <div class="section-header-mobile">
          <i class="bi bi-info-circle"></i>
          <h2>Bienvenido a ONOXFRI</h2>
        </div>
        <div class="help-content-block">
          <p>
            ONOXFRI es un sistema de inventario inteligente pensado para negocios de
            <span class="glow-tag"><i class="bi bi-play-fill glow-icon"></i> streaming</span>, servicios y productos
            digitales. Centraliza el control de stock de cuentas, planes, perfiles, caja, pedidos, clientes y reportes
            para que tengas una vista clara de todo tu negocio en tiempo real.
          </p>
          <p>
            En este centro de ayuda encontrarás una explicación rápida de cada módulo y una guía de primeros pasos
            para que puedas empezar a usar el sistema sin complicaciones.
          </p>
        </div>
      </section>

      <section class="help-section">
        <div class="section-header-mobile">
          <i class="bi bi-1-circle"></i>
          <h2>Primeros pasos en ONOXFRI</h2>
        </div>
        <div class="help-content-block">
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
                <p>
                  Desde el módulo <em>Servicios</em> registra los servicios o planes que ofreces (plataformas, perfiles,
                  combos), su precio y su stock mínimo.
                </p>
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
                <p>
                  En <em>Reportes</em> revisa el impacto de tus movimientos en inventario, pagos y
                  <span class="glow-tag mini"><i class="bi bi-badge-hd glow-icon"></i> suscripciones</span>.
                </p>
              </div>
            </li>
          </ol>
        </div>
      </section>

      <section class="help-section">
        <div class="section-header-mobile">
          <i class="bi bi-grid-1x2-fill"></i>
          <h2>Guía de módulos principales</h2>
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
              <li>Permite ver el <strong>stock actual</strong> de todos tus servicios/productos.</li>
              <li>Te ayuda a detectar rápidamente <strong>quiebres de stock</strong> y exceso de inventario.</li>
              <li>Controla el estado de las cuentas y perfiles activos.</li>
            </ul>
          </div>
          <div class="module-card">
            <div class="module-icon"><i class="bi bi-broadcast"></i></div>
            <h3>Servicios</h3>
            <ul>
              <li>Administra el <strong>catálogo de servicios</strong>: cuentas, perfiles, planes y combos de streaming.</li>
              <li>Define precios, stock mínimo, categoría, proveedor o plataforma.</li>
              <li>Es la base de los cálculos de stock y valor de inventario de tus suscripciones.</li>
            </ul>
          </div>
          <div class="module-card">
            <div class="module-icon"><i class="bi bi-bag-check"></i></div>
            <h3>Pedidos</h3>
            <ul>
              <li>Registra movimientos que afectan el inventario (entradas/salidas).</li>
              <li>Te permite seguir el flujo de pedidos de <strong>ventas</strong> y <strong>compras</strong> a lo largo del tiempo.</li>
            </ul>
          </div>
        </div>
      </section>

      <section class="help-section">
        <div class="section-header-mobile">
          <i class="bi bi-people"></i>
          <h2>Clientes, Proveedores y Empresas</h2>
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

      <section class="help-section">
        <div class="section-header-mobile">
          <i class="bi bi-cash-coin"></i>
          <h2>Caja, Pagos, Suscripciones y Usuarios</h2>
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

      <section class="help-section">
        <div class="section-header-mobile">
          <i class="bi bi-graph-up"></i>
          <h2>Reportes y buenas prácticas</h2>
        </div>
        <div class="help-content-block">
          <h3 class="block-title"><i class="bi bi-graph-up-arrow"></i> Reportes</h3>
          <p>
            En el módulo de reportes puedes generar informes de inventario, movimientos, suscripciones, pagos y más.
            Los reportes se pueden exportar a PDF con el branding de ONOXFRI.
          </p>
          <ul>
            <li>Usa los filtros de fecha para <strong>comparar periodos</strong> (día, semana, mes).</li>
            <li>Combina filtros por tipo de reporte para enfocarte en un área específica.</li>
            <li><strong>Exporta a PDF</strong> para compartir los resultados con tu equipo o gerencia.</li>
          </ul>

          <h3 class="block-title"><i class="bi bi-stars"></i> Buenas prácticas de uso</h3>
          <ul>
            <li>Registra siempre los movimientos (pedidos, pagos, suscripciones) <strong>el mismo día</strong>.</li>
            <li>Revisa el <strong>Dashboard</strong> al inicio y al final de tu jornada.</li>
            <li>Mantén actualizados tus servicios, categorías y proveedores.</li>
            <li>Usa los reportes para detectar servicios con mejor rendimiento o menor rotación.</li>
          </ul>
        </div>
      </section>

      </div>
  </div>
</template>

<script setup>
</script>

<style scoped>
/*
  ==================================================================
  AJUSTES DE LAYOUT GENERALES
  ==================================================================
*/
.mobile-page {
  min-height: 100vh;
  height: 100vh;
  display: flex;
  flex-direction: column;
  background: radial-gradient(circle at 0 0, rgba(138,43,226,0.15), transparent 60%), #050010;
  overflow: hidden; 
}

.top-bar {
  position: sticky;
  top: 0;
  z-index: 100;
  background: linear-gradient(135deg, #1a0033 0%, #0a001a 100%);
  padding: 14px 16px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  border-bottom: 2px solid rgba(138,43,226,0.3);
  box-shadow: 0 4px 20px rgba(138,43,226,0.2);
}
.top-bar h1 {
  margin: 0;
  font-size: 1.3rem;
  color: #ffffff;
  font-family: 'Orbitron', monospace;
  display: flex;
  align-items: center;
  gap: 8px;
  flex-grow: 1; /* Permite centrar el texto entre los elementos fijos */
  justify-content: center;
  padding-left: 20px; /* Compensa el ancho del botón para centrar mejor */
}
.back-btn {
  background: rgba(138,43,226,0.2);
  border: 1px solid rgba(189,147,255,0.3);
  color: #ffffff;
  width: 40px;
  height: 40px;
  border-radius: 10px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.2rem;
  cursor: pointer;
  flex-shrink: 0;
}

.content-mobile {
  flex: 1;
  overflow-y: auto;
  padding: 12px 0 24px;
  -webkit-overflow-scrolling: touch; 
}

/*
  ==================================================================
  ESTILOS ESPECÍFICOS DE LA AYUDA
  ==================================================================
*/

/* Reemplaza .config-section */
.help-section { 
    background: linear-gradient(180deg, rgba(18,0,30,0.88), rgba(10,0,20,0.88)); 
    border: 1px solid rgba(138,43,226,0.25); 
    border-radius: 18px; 
    margin: 16px; 
    padding: 20px; 
    margin-bottom: 20px;
    box-shadow: 0 8px 30px rgba(138,43,226,0.1); 
}

/* Estilo para el header de cada sección */
.section-header-mobile {
  display: flex; 
  align-items: center; 
  gap: 12px;
  padding-bottom: 12px;
  border-bottom: 1px solid rgba(138,43,226,0.4);
  margin-bottom: 16px;
}
.section-header-mobile i {
    font-size: 1.5rem;
    color: #bd93ff;
    flex-shrink: 0;
}
.section-header-mobile h2 { 
  margin: 0; 
  color: #ffffff; 
  font-size: 1.2rem; 
  font-weight: 700;
  line-height: 1.2;
}

/* Reemplaza .config-form */
.help-content-block {
    /* Clases de texto internas de las secciones */
}
.help-content-block p {
    color: #d0c8e0; 
    font-size: 0.95rem; 
    line-height: 1.5;
    margin-bottom: 12px;
}

/*
  ==================================================================
  ELEMENTOS COMPARTIDOS (Se movieron estilos irrelevantes)
  ==================================================================
*/

/* Mantenidos desde el original ya que están bien diseñados */
.glow-tag {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 4px 10px;
  margin: 0 4px;
  border-radius: 999px;
  font-size: 0.8rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  background: radial-gradient(circle at 0 0, rgba(129, 140, 248, 0.8), rgba(59, 130, 246, 0.2));
  box-shadow: 0 0 14px rgba(129, 140, 248, 0.7);
  color: #fff;
}
.glow-tag.mini { font-size: 0.7rem; padding: 2px 8px; }
.glow-icon { color: #e5e7eb; text-shadow: 0 0 8px rgba(129, 140, 248, 0.9); }

.step-guide-title { margin: 12px 0 16px; color: #bd93ff; font-size: 1.1rem; display: flex; align-items: center; gap: 8px; font-weight: 700; }
.step-list { list-style: none; padding: 0; margin: 0; position: relative; }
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
  margin-bottom: 20px;
  position: relative;
  z-index: 2;
  padding-left: 48px;
}
.step-badge {
  position: absolute;
  left: 0;
  top: 0;
  width: 36px;
  height: 36px;
  background: linear-gradient(135deg, #4B0082, #8B5CF6);
  border: 2px solid #bd93ff;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #ffffff;
  font-size: 1rem;
  font-weight: 700;
  box-shadow: 0 0 12px rgba(138,43,226,0.5);
}
.step-content {
  background: rgba(255,255,255,0.04);
  border-radius: 10px;
  padding: 12px 16px;
  flex-grow: 1;
  border-left: 3px solid #8B5CF6;
}
.step-content strong { display: block; color: #ffffff; font-size: 0.95rem; margin-bottom: 4px; }
.step-content p { margin: 0; color: #d0c8e0; font-size: 0.9rem; }

.modules-grid { display: grid; grid-template-columns: 1fr; gap: 14px; }
.module-card {
  background: rgba(255,255,255,0.03);
  border: 1px solid rgba(189,147,255,0.15);
  border-radius: 14px;
  padding: 16px;
  display: flex;
  flex-direction: column;
  gap: 10px;
}
.module-icon {
  width: 40px;
  height: 40px;
  background: linear-gradient(135deg, rgba(138,43,226,0.4), rgba(189,147,255,0.2));
  border-radius: 10px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.3rem;
  color: #fff;
  border: 1px solid rgba(189,147,255,0.4);
}
.module-card h3 {
  margin: 0;
  color: #ffffff;
  font-size: 1.05rem;
  font-weight: 700;
  border-bottom: 1px solid rgba(255,255,255,0.08);
  padding-bottom: 6px;
}
.module-card ul { list-style: none; padding: 0; margin: 0; font-size: 0.88rem; color: #c3bbd1; }
.module-card ul li { margin-bottom: 4px; padding-left: 14px; position: relative; }
.module-card ul li::before { content: '•'; color: #8B5CF6; font-weight: 900; position: absolute; left: 0; }

.block-title {
  color: #f0e1ff;
  font-size: 1rem;
  font-weight: 600;
  display: flex;
  align-items: center;
  gap: 6px;
  margin-top: 16px;
  margin-bottom: 8px;
}

/* --- CLASES ELIMINADAS O INNECESARIAS EN ESTE CONTEXTO (Se mantienen si son usadas por el usuario pero se eliminan las no usadas) --- */
/* Se eliminó: .form-group, .toggle, .toast-saved, .toggles-list, .toggle-item-mobile, .toggle-switch-mobile, .slider-mobile, .integrations-list, .integration-card-mobile, .actions-mobile, etc. */
</style>