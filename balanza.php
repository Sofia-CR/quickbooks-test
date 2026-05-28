<?php
// balance_sheet.php - Obtención y procesamiento de la Balanza General mediante el Servicio
require_once 'QuickBooksService.php'; 

// Instanciamos el servicio (el constructor inicia la sesión automáticamente)
$qb = new QuickBooksService();

// Validamos la sesión. Si no hay tokens activos, frena la ejecución aquí mismo
$qb->verificarAutenticacion(); 

// Consumimos el método semántico que acabamos de agregar al servicio
$resultado = $qb->obtenerBalanzaGeneral(); 
$httpCode  = $resultado['code'];
$responseBody = $resultado['body']; 

echo "<div style='font-family: Arial, sans-serif; margin: 30px;'>";
echo "<h1>Balanza General</h1>";
echo "<p style='color: gray;'>Reporte financiero estructurado (Activos, Pasivos y Capital)</p>";
echo "<hr>";

if ($httpCode === 200) {
    // Mostramos los metadatos del reporte usando el array decodificado por el servicio
    $reportName = $responseBody['Header']['ReportName'];
    $currency   = $responseBody['Header']['Currency'];
    echo "<p><strong>Reporte:</strong> {$reportName} | <strong>Moneda Base:</strong> {$currency}</p>";

    echo "<table border='1' cellpadding='10' style='border-collapse: collapse; width: 100%; text-align: left; margin-top: 20px;'>";
    echo "<tr style='background-color: #f2f2f2;'>
            <th>Concepto / Cuenta Contable</th>
            <th style='text-align: right;'>Saldo Final</th>
          </tr>";

    /**
     * PROCESAR DATOS: Tu función recursiva intacta que recorre las filas anidadas del reporte
     */
    function procesarFilasReporte($rows) {
        if (!isset($rows['Row'])) return;

        foreach ($rows['Row'] as $row) {
            // Caso 1: Es una fila con datos de una cuenta (Tiene el nodo 'ColData')
            if (isset($row['ColData'])) {
                $nombreCuenta = $row['ColData'][0]['value'];
                $saldoCuenta  = isset($row['ColData'][1]['value']) ? $row['ColData'][1]['value'] : '0.00';
                
                if (is_numeric($saldoCuenta)) {
                    $saldoFormateado = "$" . number_format((float)$saldoCuenta, 2);
                    $estiloMonto = (float)$saldoCuenta < 0 ? "color: red;" : "color: black;";
                } else {
                    $saldoFormateado = $saldoCuenta;
                    $estiloMonto = "font-weight: bold;";
                }

                echo "<tr>";
                echo "<td>" . htmlspecialchars($nombreCuenta) . "</td>";
                echo "<td style='text-align: right; {$estiloMonto}'>{$saldoFormateado}</td>";
                echo "</tr>";
            }
            
            // Caso 2: Es una sección o grupo (Tiene un Summary o más filas adentro)
            if (isset($row['Rows'])) {
                if (isset($row['Header']['ColData'][0]['value'])) {
                    echo "<tr style='background-color: #f9f9f9; font-weight: bold; color: #0077c5;'>";
                    echo "<td colspan='2'> Seccion: " . htmlspecialchars($row['Header']['ColData'][0]['value']) . "</td>";
                    echo "</tr>";
                }
                
                procesarFilasReporte($row['Rows']);
            }

            // Caso 3: Es la fila del Total de un grupo
            if (isset($row['Summary']['ColData'])) {
                $totalNombre = $row['Summary']['ColData'][0]['value'];
                $totalMonto  = isset($row['Summary']['ColData'][1]['value']) ? $row['Summary']['ColData'][1]['value'] : '0.00';
                $totalFormateado = is_numeric($totalMonto) ? "$" . number_format((float)$totalMonto, 2) : $totalMonto;

                echo "<tr style='background-color: #e6f2ff; font-weight: bold;'>";
                echo "<td>" . htmlspecialchars($totalNombre) . "</td>";
                echo "<td style='text-align: right;'>{$totalFormateado}</td>";
                echo "</tr>";
            }
        }
    }

    // Ejecutamos el procesamiento pasando el nodo principal de filas del JSON
    if (isset($responseBody['Rows'])) {
        procesarFilasReporte($responseBody['Rows']);
    }

    echo "</table>";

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

echo "<br><a href='index.php' style='color: #0077c5; text-decoration: none;'>← Volver al Inicio</a>";
echo "</div>";