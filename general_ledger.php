<?php
// general_ledger.php - Obtención y procesamiento del Libro Mayor mediante el Servicio
require_once 'QuickBooksService.php'; // <--- Cargamos el motor de servicio centralizado

// Instanciamos el servicio (el constructor inicia la sesión automáticamente)
$qb = new QuickBooksService();

// Validamos la sesión. Si no hay tokens activos, frena la ejecución aquí mismo
$qb->verificarAutenticacion(); 

$startDate = "2026-01-01";
$endDate   = "2026-12-31";

// Consumimos el método del servicio pasándole los parámetros requeridos
$resultado = $qb->obtenerGeneralLedger($startDate, $endDate); 
$httpCode  = $resultado['code'];
$responseBody = $resultado['body']; // <--- Ya es un array de PHP listo gracias al servicio

echo "<div style='font-family: Arial, sans-serif; margin: 30px;'>";
echo "<h1>General Ledger</h1>";
echo "<hr>";

if ($httpCode === 200) {
    echo "<h2 style='color: #2CA01C;'>¡Reporte de General Ledger Obtenido!</h2>";
    echo "<p><strong>Rango de Fechas:</strong> {$startDate} al {$endDate}</p>";

    // =========================================================================
    // MAPEO DINÁMICO: Identificamos los índices de las columnas según el JSON real
    // =========================================================================

    $mapaColumnas = array();
    if (isset($responseBody['Columns']['Column'])) {
        foreach ($responseBody['Columns']['Column'] as $indice => $columna) {
            // Buscamos la llave real dentro del arreglo MetaData
            if (isset($columna['MetaData'])) {
                foreach ($columna['MetaData'] as $meta) {
                    if (isset($meta['Name']) && $meta['Name'] === 'ColKey') {
                        $mapaColumnas[$meta['Value']] = $indice;
                    }
                }
            }
            
            // Si no hay MetaData, usamos el título visual en minúsculas
            if (isset($columna['ColTitle'])) {
                $tituloLimpio = strtolower(trim($columna['ColTitle']));
                $mapaColumnas[$tituloLimpio] = $indice;
            }
        }
    }

    echo "<table border='1' cellpadding='8' style='border-collapse: collapse; width: 100%; text-align: left; font-size: 14px; margin-top: 20px;'>";
    echo "<tr style='background-color: #f2f2f2;'>
            <th>Fecha</th>
            <th>Tipo Transacción</th>
            <th>Num / Doc</th>
            <th>Descripción / Nombre</th>
            <th style='text-align: right;'>Monto / Saldo Corriente</th>
          </tr>";

    /**
     * PROCESAR DATOS: Función recursiva adaptada a las llaves reales del JSON
     */
    function procesarFilasLedger($rows, $mapa) {
        if (!isset($rows['Row'])) return;

        foreach ($rows['Row'] as $row) {
            
            // Caso 1: Cabecera de cuenta
            if (isset($row['Header']['ColData'][0]['value'])) {
                $nombreCuentaCabecera = $row['Header']['ColData'][0]['value'];
                echo "<tr style='background-color: #e6f2ff; font-weight: bold; color: #0077c5;'>";
                echo "<td colspan='5'>Cuenta: " . htmlspecialchars($nombreCuentaCabecera) . "</td>";
                echo "</tr>";
            }

            // Caso 2: Fila con transacción real usando los ColKeys exactos de tu Sandbox
            if (isset($row['ColData']) && !isset($row['Header'])) {
                           
                // Mapeo exacto basado en las llaves que me pasaste en tu JSON:
                $idxFecha  = isset($mapa['tx_date'])  ? $mapa['tx_date']  : -1;
                $idxTipo   = isset($mapa['txn_type']) ? $mapa['txn_type'] : -1;
                $idxNum    = isset($mapa['doc_num'])  ? $mapa['doc_num']  : -1;
                
                // Usamos 'memo' o el nombre del cliente para la columna descripción
                $idxDesc   = isset($mapa['memo'])     ? $mapa['memo']     : (isset($mapa['name']) ? $mapa['name'] : -1);

                $idxMonto  = isset($mapa['amount'])   ? $mapa['amount']   : (isset($mapa['col_amount']) ? $mapa['col_amount'] : -1);

                // Extraemos los datos validando los índices dinámicos
                $fecha       = ($idxFecha  !== -1 && isset($row['ColData'][$idxFecha]['value']))  ? $row['ColData'][$idxFecha]['value']  : '---';
                $tipoTx      = ($idxTipo   !== -1 && isset($row['ColData'][$idxTipo]['value']))   ? $row['ColData'][$idxTipo]['value']   : '---';
                $numDoc      = ($idxNum    !== -1 && isset($row['ColData'][$idxNum]['value']))    ? $row['ColData'][$idxNum]['value']    : '---';
                $descripcion = ($idxDesc   !== -1 && isset($row['ColData'][$idxDesc]['value']))   ? $row['ColData'][$idxDesc]['value']   : '---';
                $monto       = ($idxMonto  !== -1 && isset($row['ColData'][$idxMonto]['value']))  ? $row['ColData'][$idxMonto]['value']  : '0.00';

                $montoFormateado = is_numeric($monto) ? "$" . number_format((float)$monto, 2) : $monto;

                echo "<tr>";
                echo "<td>" . htmlspecialchars($fecha) . "</td>";
                echo "<td>" . htmlspecialchars($tipoTx) . "</td>";
                echo "<td>" . htmlspecialchars($numDoc) . "</td>";
                echo "<td>" . htmlspecialchars($descripcion) . "</td>";
                echo "<td style='text-align: right;'>{$montoFormateado}</td>";
                echo "</tr>";
            }

            // Caso 3: Anidación profunda (sub-filas)
            if (isset($row['Rows'])) {
                procesarFilasLedger($row['Rows'], $mapa);
            }

            // Caso 4: Total acumulado de la cuenta actual
            if (isset($row['Summary']['ColData'])) {
                $totalLabel = $row['Summary']['ColData'][0]['value'];
                
                $idxMonto = isset($mapa['amount']) ? $mapa['amount'] : (isset($mapa['col_amount']) ? $mapa['col_amount'] : -1);
                $totalVal = ($idxMonto !== -1 && isset($row['Summary']['ColData'][$idxMonto]['value'])) ? $row['Summary']['ColData'][$idxMonto]['value'] : '0.00';
                
                $totalFormated = is_numeric($totalVal) ? "$" . number_format((float)$totalVal, 2) : $totalVal;

                echo "<tr style='background-color: #f9f9f9; font-weight: bold; border-bottom: 2px solid #ccc;'>";
                echo "<td colspan='4' style='text-align: right;'> " . htmlspecialchars($totalLabel) . ":</td>";
                echo "<td style='text-align: right; color: green;'>{$totalFormated}</td>";
                echo "</tr>";
            }
        }
    }

    // Ejecución inicial pasándole el mapa corregido
    if (isset($responseBody['Rows'])) {
        procesarFilasLedger($responseBody['Rows'], $mapaColumnas);
    }

    echo "</table>";

    // Acordeón de auditoría
    echo "<br><details>";
    echo "<summary style='cursor: pointer; color: #0077c5; font-weight: bold;'>Ver JSON Completo</summary>";
    echo "<pre style='background-color: #282c34; color: #abb2bf; padding: 15px; border-radius: 5px; overflow-x: auto; font-family: monospace;'>";
    echo json_encode($responseBody, JSON_PRETTY_PRINT);
    echo "</pre>";
    echo "</details>";
} else {
    echo "<h2 style='color: red;'>Error en la consulta (HTTP {$httpCode})</h2>";
    echo "<pre style='background-color: #fee; padding: 15px;'>";
    print_r($responseBody);
    echo "</pre>";
}
echo "<br><a href='index.php' style='color: #0077c5; text-decoration: none;'>← Volver al Menú Principal</a>";
echo "</div>";


