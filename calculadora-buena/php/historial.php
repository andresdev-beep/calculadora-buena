<?php
/**
 * historial.php - API para gestionar el historial de cálculos
 * 
 * Mejoras aplicadas:
 * - Separación clara de métodos (GET para obtener, POST para acciones)
 * - Uso de PDO + Prepared Statements (protección contra SQL Injection)
 * - Validaciones robustas
 * - Paginación básica (opcional pero recomendada)
 * - Respuestas JSON consistentes
 * - Manejo adecuado de errores
 * - Preparado para futuras mejoras de seguridad (autenticación)
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');        // Ajustar en producción
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/config.php';

class HistorialAPI {
    
    private $pdo;

    public function __construct() {
        $this->pdo = Database::getInstance();
    }

    /**
     * Maneja la solicitud según el método HTTP y la acción
     */
    public function manejarSolicitud() {
        $method = $_SERVER['REQUEST_METHOD'];

        try {
            if ($method === 'GET') {
                $this->obtenerHistorial();
            } 
            elseif ($method === 'POST') {
                $accion = $_POST['accion'] ?? '';
                
                if ($accion === 'borrar_todo') {
                    $this->borrarTodo();
                } 
                elseif ($accion === 'borrar_uno') {
                    $this->borrarUno();
                } 
                else {
                    throw new Exception('Acción no válida');
                }
            } 
            else {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Método no permitido']);
            }
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error'   => $e->getMessage()
            ], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * Obtiene el historial con paginación básica
     */
    private function obtenerHistorial() {
        $pagina = max(1, (int)($_GET['pagina'] ?? 1));
        $porPagina = max(10, min(100, (int)($_GET['por_pagina'] ?? 50))); // límite razonable

        $offset = ($pagina - 1) * $porPagina;

        $sql = "SELECT * FROM historial_calculos 
                ORDER BY id DESC 
                LIMIT :limit OFFSET :offset";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':limit', $porPagina, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $registros = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Total de registros para paginación
        $totalStmt = $this->pdo->query("SELECT COUNT(*) as total FROM historial_calculos");
        $total = $totalStmt->fetch(PDO::FETCH_ASSOC)['total'];

        echo json_encode([
            'success' => true,
            'data'    => $registros,
            'paginacion' => [
                'pagina_actual' => $pagina,
                'por_pagina'    => $porPagina,
                'total'         => (int)$total,
                'total_paginas' => ceil($total / $porPagina)
            ]
        ], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Borra todos los registros (con confirmación implícita)
     */
    private function borrarTodo() {
        // En producción deberías agregar autenticación + confirmación adicional
        $sql = "TRUNCATE TABLE historial_calculos";
        $this->pdo->exec($sql);

        echo json_encode([
            'success' => true,
            'mensaje' => 'Historial borrado completamente'
        ]);
    }

    /**
     * Borra un registro específico por ID
     */
    private function borrarUno() {
        $id = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT);

        if (!$id || $id <= 0) {
            throw new Exception('ID inválido');
        }

        $sql = "DELETE FROM historial_calculos WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);

        if ($stmt->rowCount() > 0) {
            echo json_encode([
                'success' => true,
                'mensaje' => 'Registro eliminado correctamente'
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'error'   => 'Registro no encontrado'
            ]);
        }
    }
}

// ====================== EJECUCIÓN ======================
$api = new HistorialAPI();
$api->manejarSolicitud();