<?php
// cuentas.php - Obtención y procesamiento del catálogo de cuentas mediante el Servicio
require_once 'QuickBooksService.php'; // <--- El único motor que necesitas ahora

// Instanciamos el servicio (el constructor inicia la sesión automáticamente)
$qb = new QuickBooksService();

// Validamos la sesión. Si no hay tokens, este método detiene la ejecución y redirige
$qb->verificarAutenticacion(); 

// Consumimos el método semántico. Ya no construimos URLs ni SQL aquí dentro
$resultado = $qb->obtenerCatalogoCuentas(); 
$httpCode  = $resultado['code'];
$responseBody = $resultado['body']; // <--- El servicio ya nos entrega un array de PHP listo

echo "<div style='font-family: Arial, sans-serif; margin: 30px;'>";
echo "<h1>Lista de Cuentas</h1>";
echo "<hr>";

if ($httpCode === 200) {
    // Extraemos la lista del nodo correspondiente del array
    $accountsList = isset($responseBody['QueryResponse']['Account']) ? $responseBody['QueryResponse']['Account'] : [];

    if (!empty($accountsList)) {
        echo "<h2 style='color: #2CA01C;'>¡Datos Procesados con Éxito!</h2>";
        echo "<table border='1' cellpadding='10' style='border-collapse: collapse; width: 100%; text-align: left;'>";
        echo "<tr style='background-color: #f2f2f2;'>
                <th>ID</th>
                <th>Nombre de la Cuenta</th>
                <th>Tipo de Cuenta (Account Type)</th>
                <th>Saldo Actual</th>
              </tr>";

        // Iteramos sobre el catálogo procesando cada cuenta
        foreach ($accountsList as $account) {
            $accountId      = $account['Id'];
            $accountName    = $account['Name'];
            $accountType    = $account['AccountType'];
            $accountBalance = isset($account['CurrentBalance']) ? $account['CurrentBalance'] : 0.00;

            // Formateamos el saldo para la vista
            $formattedBalance = "$" . number_format($accountBalance, 2);

            echo "<tr>";
            echo "<td>{$accountId}</td>";
            echo "<td><strong>{$accountName}</strong></td>";
            echo "<td>{$accountType}</td>";
            echo "<td style='color: " . ($accountBalance < 0 ? 'red' : 'green') . ";'>{$formattedBalance}</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        // Acordeón de auditoría utilizando el array limpio que devolvió el servicio
        echo "<br><details>";
        echo "<summary style='cursor: pointer; color: #0077c5; font-weight: bold;'>Ver JSON Completo</summary>";
        echo "<pre style='background-color: #282c34; color: #abb2bf; padding: 15px; border-radius: 5px; overflow-x: auto; font-family: monospace;'>";
        echo json_encode($responseBody, JSON_PRETTY_PRINT);
        echo "</pre>";
        echo "</details>";
        
    } else {
        echo "<p>No se encontraron cuentas en este Sandbox.</p>";
    }
} else {
    // Si la API responde con un error (y no se pudo autorenovar),mostramos la respuestad e Intuit
    echo "<h2 style='color: red;'>Error en la consulta (HTTP {$httpCode})</h2>";
    echo "<pre style='background-color: #fee; padding: 15px;'>";
    print_r($responseBody);
    echo "</pre>";
}

echo "<br><a href='index.php' style='color: #0077c5; text-decoration: none;'>← Volver al Inicio</a>";
echo "</div>";