<?php
// balance_sheet.php - Obtención y procesamiento de la Balanza General mediante el Servicio

require_once 'QuickBooksService.php';

// Instanciamos el servicio (el constructor inicia la sesión automáticamente)
$qb = new QuickBooksService();

// Validamos la sesión
$qb->verificarAutenticacion();

// Consumimos el método del servicio
$resultado    = $qb->obtenerBalanzaGeneral();
$httpCode     = $resultado['code'];
$responseBody = $resultado['body'];

echo "<div style='font-family: Arial, sans-serif; margin: 30px;'>";
echo "<h1>Balanza General</h1>";
echo "<p style='color: gray;'>Reporte financiero estructurado (Activos, Pasivos y Capital)</p>";
echo "<hr>";

if ($httpCode === 200) {

    // Metadatos del reporte
    $reportName = isset($responseBody['Header']['ReportName'])
        ? $responseBody['Header']['ReportName']
        : 'No definido';

    $currency = isset($responseBody['Header']['Currency'])
        ? $responseBody['Header']['Currency']
        : 'No definida';

    echo "<p><strong>Reporte:</strong> {$reportName} | <strong>Moneda Base:</strong> {$currency}</p>";

    echo "<table border='1' cellpadding='10'
            style='border-collapse: collapse; width: 100%; text-align: left; margin-top: 20px;'>";

    echo "<tr style='background-color: #f2f2f2;'>
            <th>Concepto / Cuenta Contable</th>
            <th style='text-align: right;'>Saldo Final</th>
          </tr>";

    /**
     * Diccionario de traducción SOLO para secciones financieras
     * (NO para nombres reales de cuentas)
     */
    $traduccionesSecciones = array(
        // 1. Frases compuestas completas (Las que busca QuickBooks para armar los Totales)
        'TOTAL LIABILITIES AND EQUITY' => 'TOTAL DE PASIVOS Y CAPITAL',
        'Total Other Current Liabilities' => 'Total de Otros Pasivos Circulantes',
        'Total Other Current Assets'      => 'Total de Otros Activos Circulantes',
        'Total Long-Term Liabilities'     => 'Total de Pasivos a Largo Plazo',
        'Total Current Liabilities'       => 'Total de Pasivos Circulantes',
        'Total Accounts Receivable'       => 'Total de Cuentas por Cobrar',
        'Total Accounts Payable'          => 'Total de Cuentas por Pagar',
        'Total Current Assets'            => 'Total de Activos Circulantes',
        'Total Bank Accounts'             => 'Total de Cuentas Bancarias',
        'Total Credit Cards'              => 'Total de Tarjetas de Crédito',
        'Total Liabilities'               => 'Total de Pasivos',
        'Total Fixed Assets'              => 'Total de Activos Fijos',
        'Total Equity'                    => 'Total de Capital / Patrimonio',
        'TOTAL ASSETS'                    => 'TOTAL DE ACTIVOS',

        // 2. Encabezados de Secciones (Caso 1 de tu función)
        'Other Current Liabilities'       => 'Otros Pasivos Circulantes',
        'Other Current Assets'            => 'Otros Activos Circulantes',
        'Long-Term Liabilities'           => 'Pasivos a Largo Plazo',
        'LIABILITIES AND EQUITY'          => 'PASIVOS Y CAPITAL',
        'Current Liabilities'             => 'Pasivos Circulantes',
        'Accounts Receivable'             => 'Cuentas por Cobrar',
        'Accounts Payable'                => 'Cuentas por Pagar',
        'Current Assets'                  => 'Activos Circulantes',
        'Bank Accounts'                   => 'Cuentas Bancarias',
        'Credit Cards'                    => 'Tarjetas de Crédito',
        'Fixed Assets'                    => 'Activos Fijos',
        'Liabilities'                     => 'Pasivos',
        'ASSETS'                          => 'ACTIVOS',
        'Equity'                          => 'Capital / Patrimonio'
    );

    /**
     * Función recursiva para procesar las filas del reporte
     */
    function procesarFilasReporte($rows, $traduccionesSecciones) {

        if (!isset($rows['Row'])) {
            return;
        }

        foreach ($rows['Row'] as $row) {

            /**
             * CASO 1:
             * Es una sección/grupo organizador
             */
            if (isset($row['Rows'])) {

                if (isset($row['Header']['ColData'][0]['value'])) {

                    $nombreSeccion = $row['Header']['ColData'][0]['value'];

                    // Traducimos SOLO si existe en el diccionario
                    $nombreSeccionTraducido = isset($traduccionesSecciones[$nombreSeccion])
                        ? $traduccionesSecciones[$nombreSeccion]
                        : $nombreSeccion;

                    echo "<tr style='background-color: #f9f9f9;
                                        font-weight: bold;
                                        color: #0077c5;'>";

                    echo "<td colspan='2'>
                            Sección: " . htmlspecialchars($nombreSeccionTraducido) . "
                          </td>";

                    echo "</tr>";
                }

                // Procesamos subniveles de forma recursiva
                procesarFilasReporte($row['Rows'], $traduccionesSecciones);
            }

            /**
             * CASO 2:
             * Fila normal con cuenta y saldo (Datos maestros)
             */
            if (isset($row['ColData']) && !isset($row['Header'])) {

                $nombreCuenta = isset($row['ColData'][0]['value'])
                    ? $row['ColData'][0]['value']
                    : 'Sin nombre';

                $saldoCuenta = isset($row['ColData'][1]['value'])
                    ? $row['ColData'][1]['value']
                    : '0.00';

                if (is_numeric($saldoCuenta)) {

                    $saldoFormateado = "$" . number_format((float)$saldoCuenta, 2);

                    $estiloMonto = ((float)$saldoCuenta < 0)
                        ? "color: red;"
                        : "color: black;";

                } else {

                    $saldoFormateado = $saldoCuenta;
                    $estiloMonto = "font-weight: bold;";
                }

                echo "<tr>";

                // NO traducimos nombres reales de cuentas (son nombres propios)
                echo "<td>" . htmlspecialchars($nombreCuenta) . "</td>";

                echo "<td style='text-align: right; {$estiloMonto}'>
                        {$saldoFormateado}
                      </td>";

                echo "</tr>";
            }

            /**
             * CASO 3:
             * Fila del Total de un grupo (PROCESADO CON TRADUCCIÓN)
             */
            if (isset($row['Summary']['ColData'])) {

                $totalNombre = isset($row['Summary']['ColData'][0]['value'])
                    ? $row['Summary']['ColData'][0]['value']
                    : 'Total';

                // 1. Traducimos los nombres de las secciones adjuntas al título del Total
                $buscar     = array_keys($traduccionesSecciones);
                $reemplazar = array_values($traduccionesSecciones);
                $totalNombreTraducido = str_replace($buscar, $reemplazar, $totalNombre);

                // 2. Traducimos las estructuras dinámicas "Total " o "Total for "
                $totalNombreTraducido = str_ireplace('Total for ', 'Total de ', $totalNombreTraducido);
                $totalNombreTraducido = str_ireplace('Total ', 'Total de ', $totalNombreTraducido);

                $totalMonto = isset($row['Summary']['ColData'][1]['value'])
                    ? $row['Summary']['ColData'][1]['value']
                    : '0.00';

                $totalFormateado = is_numeric($totalMonto)
                    ? "$" . number_format((float)$totalMonto, 2)
                    : $totalMonto;

                echo "<tr style='background-color: #e6f2ff;
                                    font-weight: bold;'>";

                // Imprimimos el nombre transformado al español
                echo "<td>" . htmlspecialchars($totalNombreTraducido) . "</td>";

                echo "<td style='text-align: right;'>
                        {$totalFormateado}
                      </td>";

                echo "</tr>";
            }
        }
    }

    // Ejecutamos el procesamiento inicial con el nodo de filas
    if (isset($responseBody['Rows'])) {
        procesarFilasReporte($responseBody['Rows'], $traduccionesSecciones);
    }

    echo "</table>";

    // Acordeón para auditar el JSON crudo procesado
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