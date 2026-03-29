<?php
/**
 * calcular.php - Endpoint AJAX para procesar cálculos de impuestos
 * 
 * Mejoras aplicadas:
 * - Uso de PDO con prepared statements (protección contra SQL Injection)
 * - Lógica de cálculo centralizada (sin duplicación)
 * - Manejo adecuado de excepciones y errores
 * - Validaciones robustas
 * - Respuestas JSON limpias y seguras
 * - No expone información sensible
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *'); // Ajustar en producción según necesites
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/config.php';

class CalculoHandler {
    
    private $pdo;

    public function __construct() {
        $this->pdo = Database::getInstance();
    }

    /**
     * Procesa el cálculo y guarda en base de datos
     */
    public function procesar() {
        try {
            // Obtener y validar datos de entrada
            $input = $this->obtenerDatosEntrada();
            
            // Realizar cálculos (lógica centralizada)
            $resultado = $this->calcularImpuestos($input);

            // Guardar en base de datos
            $id = $this->guardarEnBaseDeDatos($input, $resultado);

            // Respuesta exitosa
            echo json_encode([
                'success' => true,
                'id'      => $id,
                'message' => 'Cálculo guardado correctamente'
            ], JSON_UNESCAPED_UNICODE);

        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error'   => $e->getMessage()
            ], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * Obtiene y valida los datos enviados por POST
     */
    private function obtenerDatosEntrada() {
        $data = $_POST;

        $precio    = filter_var($data['precio'] ?? 0, FILTER_VALIDATE_FLOAT);
        $cantidad  = filter_var($data['cantidad'] ?? 1, FILTER_VALIDATE_INT);
        $tipo      = $data['tipoImpuesto'] ?? 'iva';
        $temporada = $data['temporada'] ?? 'normal';

        if ($precio === false || $precio <= 0) {
            throw new Exception('Ingresa un precio válido mayor a 0');
        }

        if ($cantidad === false || $cantidad < 1) {
            throw new Exception('La cantidad debe ser al menos 1');
        }

        // Validar valores permitidos
        $tiposPermitidos = ['iva', 'lujo', 'importacion', 'ninguno'];
        $temporadasPermitidas = ['normal', 'navidad', 'blackfriday', 'liquidacion'];

        if (!in_array($tipo, $tiposPermitidos)) {
            throw new Exception('Tipo de impuesto no válido');
        }

        if (!in_array($temporada, $temporadasPermitidas)) {
            throw new Exception('Temporada no válida');
        }

        return [
            'precio'    => $precio,
            'cantidad'  => $cantidad,
            'tipo'      => $tipo,
            'temporada' => $temporada
        ];
    }

    /**
     * Lógica centralizada de cálculos (misma que en app.js)
     */
    private function calcularImpuestos($data) {
        $precio    = $data['precio'];
        $cantidad  = $data['cantidad'];
        $tipo      = $data['tipo'];
        $temporada = $data['temporada'];

        $subtotal = $precio * $cantidad;

        // Descuento por cantidad
        $descPorCantidad = 0;
        if ($cantidad >= 100)      $descPorCantidad = $subtotal * 0.15;
        elseif ($cantidad >= 50)   $descPorCantidad = $subtotal * 0.10;
        elseif ($cantidad >= 20)   $descPorCantidad = $subtotal * 0.05;
        elseif ($cantidad >= 10)   $descPorCantidad = $subtotal * 0.02;

        // Descuento por temporada
        $descPorTemporada = 0;
        $nombreTemporada  = 'Normal';
        $porcTemporada    = 0;

        if ($temporada === 'navidad') {
            $nombreTemporada  = 'Navidad';
            $porcTemporada    = 10;
            $descPorTemporada = ($subtotal - $descPorCantidad) * 0.10;
        } elseif ($temporada === 'blackfriday') {
            $nombreTemporada  = 'Black Friday';
            $porcTemporada    = 20;
            $descPorTemporada = ($subtotal - $descPorCantidad) * 0.20;
        } elseif ($temporada === 'liquidacion') {
            $nombreTemporada  = 'Liquidación';
            $porcTemporada    = 30;
            $descPorTemporada = ($subtotal - $descPorCantidad) * 0.30;
        }

        $totalDescuentos = $descPorCantidad + $descPorTemporada;
        $baseImponible   = $subtotal - $totalDescuentos;

        // Impuesto
        $impuestoConfig = $this->getImpuestoConfig($tipo);
        $montoImpuesto  = $baseImponible * $impuestoConfig['tasa'];

        $totalFinal = $baseImponible + $montoImpuesto;

        return [
            'subtotal'           => $subtotal,
            'descuento_cantidad' => $descPorCantidad,
            'descuento_temporada'=> $descPorTemporada,
            'total_descuentos'   => $totalDescuentos,
            'base_imponible'     => $baseImponible,
            'monto_impuesto'     => $montoImpuesto,
            'total_final'        => $totalFinal,
            'nombre_temporada'   => $nombreTemporada,
            'porcentaje_temporada'=> $porcTemporada,
            'nombre_impuesto'    => $impuestoConfig['nombre'],
            'porcentaje_impuesto'=> $impuestoConfig['porcentaje']
        ];
    }

    /**
     * Configuración de impuestos (centralizada)
     */
    private function getImpuestoConfig($tipo) {
        $configs = [
            'iva'         => ['nombre' => 'IVA',          'porcentaje' => 19, 'tasa' => 0.19],
            'lujo'        => ['nombre' => 'Lujo',         'porcentaje' => 8,  'tasa' => 0.08],
            'importacion' => ['nombre' => 'Importación',  'porcentaje' => 15, 'tasa' => 0.15],
            'ninguno'     => ['nombre' => 'Ninguno',      'porcentaje' => 0,  'tasa' => 0.00]
        ];

        return $configs[$tipo] ?? $configs['ninguno'];
    }

    /**
     * Guarda el cálculo en la base de datos usando Prepared Statements
     */
    private function guardarEnBaseDeDatos($input, $resultado) {
        $sql = "INSERT INTO historial_calculos (
            precio_unitario, cantidad, subtotal_bruto,
            tipo_impuesto, porcentaje_impuesto,
            nombre_temporada, porcentaje_temporada,
            descuento_cantidad, descuento_temporada, total_descuentos,
            base_imponible, monto_impuesto, total_final
        ) VALUES (
            :precio, :cantidad, :subtotal,
            :tipo_impuesto, :porcentaje_impuesto,
            :nombre_temporada, :porcentaje_temporada,
            :descuento_cantidad, :descuento_temporada, :total_descuentos,
            :base_imponible, :monto_impuesto, :total_final
        )";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            ':precio'               => $input['precio'],
            ':cantidad'             => $input['cantidad'],
            ':subtotal'             => $resultado['subtotal'],
            ':tipo_impuesto'        => $resultado['nombre_impuesto'],
            ':porcentaje_impuesto'  => $resultado['porcentaje_impuesto'],
            ':nombre_temporada'     => $resultado['nombre_temporada'],
            ':porcentaje_temporada' => $resultado['porcentaje_temporada'],
            ':descuento_cantidad'   => $resultado['descuento_cantidad'],
            ':descuento_temporada'  => $resultado['descuento_temporada'],
            ':total_descuentos'     => $resultado['total_descuentos'],
            ':base_imponible'       => $resultado['base_imponible'],
            ':monto_impuesto'       => $resultado['monto_impuesto'],
            ':total_final'          => $resultado['total_final']
        ]);

        return $this->pdo->lastInsertId();
    }
}

// ====================== EJECUCIÓN ======================
$handler = new CalculoHandler();
$handler->procesar();