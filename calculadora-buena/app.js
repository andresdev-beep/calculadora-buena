

class TaxCalculator {
  constructor() {
    this.historial = [];
    this.contador = 0;
    this.notifTimeout = null;

    this.initEventListeners();
    this.cargarHistorial();
  }

  // ====================== CONFIGURACIÓN ======================
  getImpuestoConfig(tipo) {
    const configs = {
      iva:        { nombre: 'IVA',          porcentaje: 19,  tasa: 0.19 },
      lujo:       { nombre: 'Lujo',         porcentaje: 8,   tasa: 0.08 },
      importacion:{ nombre: 'Importación',  porcentaje: 15,  tasa: 0.15 },
      ninguno:    { nombre: 'Sin impuesto', porcentaje: 0,   tasa: 0.00 }
    };
    return configs[tipo] || configs.ninguno;
  }

  getDescuentoTemporada(temporada) {
    const descuentos = {
      navidad:     { nombre: 'Navidad',     tasa: 0.10 },
      blackfriday: { nombre: 'Black Friday', tasa: 0.20 },
      liquidacion: { nombre: 'Liquidación', tasa: 0.30 },
      normal:      { nombre: 'Normal',      tasa: 0.00 }
    };
    return descuentos[temporada] || descuentos.normal;
  }

  getDescuentoPorCantidad(cantidad) {
    if (cantidad >= 100) return 0.15;
    if (cantidad >= 50)  return 0.10;
    if (cantidad >= 20)  return 0.05;
    if (cantidad >= 10)  return 0.02;
    return 0;
  }

  // ====================== CÁLCULOS ======================
  calcular(precio, cantidad, tipoImpuesto, temporada) {
    // Validaciones
    if (!precio || precio <= 0) {
      throw new Error('Ingresa un precio válido mayor a 0');
    }
    if (!cantidad || cantidad < 1) {
      throw new Error('La cantidad debe ser al menos 1');
    }

    const subtotal = precio * cantidad;

    // Descuentos
    const descPorCantidad = this.getDescuentoPorCantidad(cantidad) * subtotal;
    const descTemporadaConfig = this.getDescuentoTemporada(temporada);
    const descPorTemporada = descTemporadaConfig.tasa * (subtotal - descPorCantidad);

    const totalDescuentos = descPorCantidad + descPorTemporada;
    const baseImponible = subtotal - totalDescuentos;

    // Impuesto
    const impuestoConfig = this.getImpuestoConfig(tipoImpuesto);
    const montoImpuesto = baseImponible * impuestoConfig.tasa;

    const totalFinal = baseImponible + montoImpuesto;

    return {
      subtotal,
      descPorCantidad,
      descPorTemporada,
      totalDescuentos,
      nombreTemporada: descTemporadaConfig.nombre,
      nombreImpuesto: impuestoConfig.nombre,
      porcentajeImpuesto: impuestoConfig.porcentaje,
      montoImpuesto,
      totalFinal,
      baseImponible
    };
  }

  // ====================== RENDERIZADO ======================
  renderResultados(resultado, precio, cantidad) {
    const container = document.getElementById('resultados');

    let html = `
      <div class="result-line">
        <span class="result-label">Precio unitario</span>
        <span class="result-value">$${precio.toFixed(2)}</span>
      </div>
      <div class="result-line">
        <span class="result-label">Cantidad</span>
        <span class="result-value">${cantidad} uds</span>
      </div>
      <div class="result-line">
        <span class="result-label">Subtotal bruto</span>
        <span class="result-value">$${resultado.subtotal.toFixed(2)}</span>
      </div>`;

    if (resultado.descPorCantidad > 0) {
      html += `
        <div class="result-line result-discount">
          <span class="result-label">Desc. por cantidad</span>
          <span class="result-value">-$${resultado.descPorCantidad.toFixed(2)}</span>
        </div>`;
    }

    if (resultado.descPorTemporada > 0) {
      html += `
        <div class="result-line result-discount">
          <span class="result-label">Desc. ${resultado.nombreTemporada}</span>
          <span class="result-value">-$${resultado.descPorTemporada.toFixed(2)}</span>
        </div>`;
    }

    if (resultado.totalDescuentos > 0) {
      html += `
        <div class="result-line result-discount">
          <span class="result-label">Total descuentos</span>
          <span class="result-value">-$${resultado.totalDescuentos.toFixed(2)}</span>
        </div>`;
    }

    html += `
      <div class="result-line result-tax">
        <span class="result-label">${resultado.nombreImpuesto} (${resultado.porcentajeImpuesto}%)</span>
        <span class="result-value">+$${resultado.montoImpuesto.toFixed(2)}</span>
      </div>
      <div class="result-line result-total">
        <span class="result-label">TOTAL A PAGAR</span>
        <span class="result-value">$${resultado.totalFinal.toFixed(2)}</span>
      </div>`;

    container.innerHTML = html;
  }

  renderTabla() {
    const tbody = document.getElementById('reporteBody');

    if (this.historial.length === 0) {
      tbody.innerHTML = `
        <tr>
          <td colspan="7" style="color:var(--muted); text-align:center; padding:2rem;">
            Sin registros aún
          </td>
        </tr>`;
      return;
    }

    let html = '';
    this.historial.forEach(item => {
      html += `
        <tr>
          <td>${item.id}</td>
          <td>$${parseFloat(item.precio).toFixed(2)}</td>
          <td>${item.cantidad}</td>
          <td>${item.tipo}</td>
          <td style="color:var(--accent3)">-$${parseFloat(item.descuento).toFixed(2)}</td>
          <td style="color:var(--accent2)">+$${parseFloat(item.impuesto).toFixed(2)}</td>
          <td style="color:var(--accent); font-weight:600">$${parseFloat(item.total).toFixed(2)}</td>
        </tr>`;
    });

    tbody.innerHTML = html;
  }

  // ====================== GESTIÓN DE HISTORIAL ======================
  agregarAlHistorial(precio, cantidad, tipo, temporada, resultado) {
    this.contador++;
    
    const nuevoRegistro = {
      id: this.contador,
      precio: precio,
      cantidad: cantidad,
      tipo: `${resultado.nombreImpuesto} ${resultado.porcentajeImpuesto}%`,
      descuento: resultado.totalDescuentos,
      impuesto: resultado.montoImpuesto,
      total: resultado.totalFinal,
      fecha: new Date().toISOString()
    };

    this.historial.unshift(nuevoRegistro); // Añadir al inicio
    this.renderTabla();
  }

  // ====================== EVENTOS ======================
  initEventListeners() {
    const btnCalcular = document.getElementById('btnCalcular');
    const btnLimpiar = document.getElementById('btnLimpiar');
    const btnExportar = document.getElementById('btnExportar');
    const btnBorrar = document.getElementById('btnBorrarReporte');

    btnCalcular.addEventListener('click', () => this.calcularDesdeFormulario());
    btnLimpiar.addEventListener('click', () => this.limpiarFormulario());
    btnExportar.addEventListener('click', () => this.exportarPDF());
    btnBorrar.addEventListener('click', () => this.limpiarReporte());
  }

  async calcularDesdeFormulario() {
    try {
      const precio = parseFloat(document.getElementById('precio').value);
      const cantidad = parseInt(document.getElementById('cantidad').value);
      const tipoImpuesto = document.getElementById('tipoImpuesto').value;
      const temporada = document.getElementById('temporada').value;

      const resultado = this.calcular(precio, cantidad, tipoImpuesto, temporada);

      // Mostrar resultado
      this.renderResultados(resultado, precio, cantidad);

      // Guardar en historial local
      this.agregarAlHistorial(precio, cantidad, tipoImpuesto, temporada, resultado);

      // Guardar en backend (opcional)
      await this.guardarEnBackend(precio, cantidad, tipoImpuesto, temporada);

      this.mostrarNotificacion('✓ Cálculo realizado correctamente', 'success');

    } catch (error) {
      this.mostrarNotificacion(`⚠ ${error.message}`, 'error');
    }
  }

  async guardarEnBackend(precio, cantidad, tipoImpuesto, temporada) {
    try {
      const formData = new FormData();
      formData.append('precio', precio);
      formData.append('cantidad', cantidad);
      formData.append('tipoImpuesto', tipoImpuesto);
      formData.append('temporada', temporada);

      const response = await fetch('calcular.php', {
        method: 'POST',
        body: formData
      });

      const data = await response.json();
      
      if (data.error) {
        console.warn('Error en backend:', data.error);
      }
    } catch (err) {
      console.warn('No se pudo guardar en el backend:', err);
      // No bloqueamos la experiencia del usuario por error del backend
    }
  }

  // ====================== UTILIDADES ======================
  mostrarNotificacion(mensaje, tipo = 'info') {
    const notif = document.getElementById('notif');
    
    notif.textContent = mensaje;
    
    // Opcional: cambiar color según tipo
    if (tipo === 'success') notif.style.borderColor = '#4ae8b5';
    else if (tipo === 'error') notif.style.borderColor = '#e8644a';
    else notif.style.borderColor = 'var(--accent)';

    notif.classList.add('show');

    if (this.notifTimeout) clearTimeout(this.notifTimeout);

    this.notifTimeout = setTimeout(() => {
      notif.classList.remove('show');
    }, 3000);
  }

  limpiarFormulario() {
    document.getElementById('precio').value = '';
    document.getElementById('cantidad').value = '1';
    document.getElementById('tipoImpuesto').value = 'iva';
    document.getElementById('temporada').value = 'normal';
    
    document.getElementById('resultados').innerHTML = 
      'Ingresa los datos y presiona Calcular...';

    this.mostrarNotificacion('↺ Formulario limpiado');
  }

  limpiarReporte() {
    if (!confirm('¿Estás seguro de borrar todo el reporte?')) return;

    // Borrar en frontend
    this.historial = [];
    this.contador = 0;
    this.renderTabla();

    // Borrar en backend
    this.borrarReporteBackend();

    this.mostrarNotificacion('✕ Reporte borrado completamente');
  }

  async borrarReporteBackend() {
    try {
      const formData = new FormData();
      formData.append('accion', 'borrar_todo');

      await fetch('historial.php', {
        method: 'POST',
        body: formData
      });
    } catch (err) {
      console.warn('No se pudo borrar en el backend:', err);
    }
  }

  async cargarHistorial() {
    try {
      const response = await fetch('historial.php?accion=obtener');
      const data = await response.json();

      if (data.data && data.data.length > 0) {
        this.historial = data.data.map(r => ({
          id: r.id,
          precio: parseFloat(r.precio_unitario),
          cantidad: parseInt(r.cantidad),
          tipo: `${r.tipo_impuesto} ${r.porcentaje_impuesto}%`,
          descuento: parseFloat(r.total_descuentos),
          impuesto: parseFloat(r.monto_impuesto),
          total: parseFloat(r.total_final)
        }));

        this.contador = Math.max(0, ...this.historial.map(h => h.id));
        this.renderTabla();
      }
    } catch (err) {
      console.warn('No se pudo cargar el historial:', err);
    }
  }

  exportarPDF() {
    if (this.historial.length === 0) {
      this.mostrarNotificacion('⚠ No hay datos para exportar', 'error');
      return;
    }
    
    // Por ahora mantenemos el comportamiento original
    // Puedes mejorar esto más adelante con jsPDF
    window.open('exportar.php', '_blank');
    this.mostrarNotificacion('↓ Abriendo exportación PDF...');
  }
}

// ====================== INICIALIZACIÓN ======================
document.addEventListener('DOMContentLoaded', () => {
  new TaxCalculator();
});