<?php
/**
 * exportar.php - Generación profesional de reporte PDF
 * 
 * Mejoras aplicadas:
 * - Usa los datos guardados en la BD (no recalcula)
 * - Sin duplicación de lógica de impuestos/descuentos
 * - Uso correcto de PDO
 * - Mejor manejo de errores
 * - Código limpio y mantenible
 * - Formato profesional del PDF
 */

header('Content-Type: application/pdf');

require_once __DIR__ . '/config.php';

// Cargar librería FPDF (recomendado usar Composer en el futuro)
require_once __DIR__ . '/fpdf/fpdf.php';

class ReportePDF extends FPDF {
    
    private $pdo;

    public function __construct() {
        parent::__construct('P', 'mm', 'A4');
        $this->pdo = Database::getInstance();
    }

    /**
     * Genera el reporte completo
     */
    public function generarReporte() {
        $registros = $this->obtenerRegistros();

        if (empty($registros)) {
            $this->mostrarMensajeVacio();
            return;
        }

        $this->AddPage();
        $this->configurarCabecera();
        $this->tablaEncabezado();
        $this->tablaCuerpo($registros);
        $this->tablaTotales($registros);

        // Descargar PDF con nombre dinámico
        $nombreArchivo = 'reporte-impuestos-' . date('Ymd-His') . '.pdf';
        $this->Output('D', $nombreArchivo);
    }

    /**
     * Obtiene todos los registros desde la base de datos
     */
    private function obtenerRegistros() {
        $sql = "SELECT * FROM historial_calculos 
                ORDER BY id ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Cabecera profesional del documento
     */
    private function configurarCabecera() {
        $this->SetFont('Arial', 'B', 16);
        $this->SetTextColor(40, 40, 40);
        $this->Cell(0, 12, 'Reporte de Cálculos de Impuestos', 0, 1, 'L');
        
        $this->SetFont('Arial', '', 10);
        $this->SetTextColor(100, 100, 100);
        $this->Cell(0, 6, 'Generado el: ' . date('d/m/Y \a \l\a\s H:i:s'), 0, 1, 'L');
        $this->Ln(8);
    }

    /**
     * Encabezado de la tabla
     */
    private function tablaEncabezado() {
        $this->SetFont('Arial', 'B', 9);
        $this->SetFillColor(240, 240, 240);
        $this->SetTextColor(40, 40, 40);
        $this->SetDrawColor(180, 180, 180);

        $this->Cell(12, 8, '#',          1, 0, 'C', true);
        $this->Cell(32, 8, 'Precio Unit.', 1, 0, 'R', true);
        $this->Cell(18, 8, 'Cant.',      1, 0, 'C', true);
        $this->Cell(38, 8, 'Impuesto',   1, 0, 'C', true);
        $this->Cell(30, 8, 'Descuentos', 1, 0, 'R', true);
        $this->Cell(30, 8, 'Impuesto',   1, 0, 'R', true);
        $this->Cell(32, 8, 'Total Final',1, 1, 'R', true);
    }

    /**
     * Cuerpo de la tabla con los registros
     */
    private function tablaCuerpo($registros) {
        $this->SetFont('Arial', '', 8);
        $this->SetTextColor(50, 50, 50);

        foreach ($registros as $r) {
            $this->Cell(12, 7, $r['id'], 1, 0, 'C');
            $this->Cell(32, 7, '$' . number_format($r['precio_unitario'], 2, '.', ','), 1, 0, 'R');
            $this->Cell(18, 7, $r['cantidad'], 1, 0, 'C');
            $this->Cell(38, 7, $r['tipo_impuesto'] . ' ' . $r['porcentaje_impuesto'] . '%', 1, 0, 'C');
            $this->Cell(30, 7, '-$' . number_format($r['total_descuentos'], 2, '.', ','), 1, 0, 'R');
            $this->Cell(30, 7, '+$' . number_format($r['monto_impuesto'], 2, '.', ','), 1, 0, 'R');
            $this->Cell(32, 7, '$' . number_format($r['total_final'], 2, '.', ','), 1, 1, 'R');
        }
    }

    /**
     * Fila de totales finales
     */
    private function tablaTotales($registros) {
        $totalGeneral    = 0;
        $totalImpuestos  = 0;
        $totalDescuentos = 0;

        foreach ($registros as $r) {
            $totalGeneral    += (float) $r['total_final'];
            $totalImpuestos  += (float) $r['monto_impuesto'];
            $totalDescuentos += (float) $r['total_descuentos'];
        }

        $this->Ln(4);
        $this->SetFont('Arial', 'B', 10);
        $this->SetFillColor(230, 230, 230);
        $this->SetTextColor(30, 30, 30);

        $this->Cell(100, 9, 'TOTALES GENERALES', 1, 0, 'L', true);
        $this->Cell(30, 9, '-$' . number_format($totalDescuentos, 2, '.', ','), 1, 0, 'R', true);
        $this->Cell(30, 9, '+$' . number_format($totalImpuestos,  2, '.', ','), 1, 0, 'R', true);
        $this->Cell(32, 9, '$'  . number_format($totalGeneral,    2, '.', ','), 1, 1, 'R', true);
    }

    /**
     * Muestra mensaje cuando no hay registros
     */
    private function mostrarMensajeVacio() {
        $this->AddPage();
        $this->SetFont('Arial', 'B', 14);
        $this->SetTextColor(200, 50, 50);
        $this->Cell(0, 20, 'No hay registros para exportar.', 0, 1, 'C');
        
        $this->SetFont('Arial', '', 11);
        $this->SetTextColor(80, 80, 80);
        $this->Cell(0, 10, 'Realiza algunos cálculos antes de generar el reporte.', 0, 1, 'C');
        
        $this->Output('D', 'reporte-vacio.pdf');
    }
}

// ====================== EJECUCIÓN ======================
try {
    $reporte = new ReportePDF();
    $reporte->generarReporte();
} catch (Exception $e) {
    // En caso de error grave, mostrar mensaje amigable
    die('<h2 style="font-family:Arial;color:red;text-align:center;margin-top:50px;">
         Error al generar el PDF. Por favor, contacta al administrador.
         </h2>');
}