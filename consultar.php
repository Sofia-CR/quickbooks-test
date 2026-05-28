<?php
// consultar.php - Consulta de datos de la empresa mediante el Servicio
require_once 'QuickBooksService.php'; // <--- El único motor que necesitas ahora

// Instanciamos el servicio (el constructor inicia la sesión automáticamente)
$qb = new QuickBooksService();

// Validamos la sesión. Si no hay tokens activos, frena la ejecución
$qb->verificarAutenticacion(); 

$realmId = $_SESSION['realm_id'];

// Consumimos el método semántico que agregamos al servicio
$resultado = $qb->obtenerInformacionEmpresa();
$httpCode  = $resultado['code'];
$responseBody = $resultado['body']; // <--- Ya es un array gracias al servicio

echo "<div style='font-family: Arial, sans-serif; margin: 30px;'>";
echo "<h1>Consulta a la API de QuickBooks</h1>";
echo "<p style='color: gray;'>Usando Realm ID: <strong>{$realmId}</strong></p>";
echo "<hr>";

if ($httpCode === 200) {
    // Nos paramos en el nodo principal para el mapeo
    $companyInfo = isset($responseBody['CompanyInfo']) ? $responseBody['CompanyInfo'] : [];
    
    // 1. PROCESAMIENTO CON MAPEO EXACTO DE TU JSON
    $companyName = isset($companyInfo['CompanyName']) ? $companyInfo['CompanyName'] : 'No definido';
    $country     = isset($companyInfo['Country']) ? $companyInfo['Country'] : 'No definido';
    $currency    = ($country === 'US') ? 'USD (Dólar Estadounidense)' : 'No definido';
    $email       = isset($companyInfo['Email']['Address']) ? $companyInfo['Email']['Address'] : 'No definido';
    
    $line1       = isset($companyInfo['CompanyAddr']['Line1']) ? $companyInfo['CompanyAddr']['Line1'] : '';
    $city        = isset($companyInfo['CompanyAddr']['City']) ? $companyInfo['CompanyAddr']['City'] : '';
    $state       = isset($companyInfo['CompanyAddr']['CountrySubDivisionCode']) ? $companyInfo['CompanyAddr']['CountrySubDivisionCode'] : '';
    $address     = ($line1 !== '') ? "{$line1}, {$city}, {$state}" : 'No definido';
    
    $fiscalYear  = isset($companyInfo['FiscalYearStartMonth']) ? $companyInfo['FiscalYearStartMonth'] : 'No definido';
    
    if (isset($companyInfo['MetaData']['CreateTime'])) {
        $createTime = substr($companyInfo['MetaData']['CreateTime'], 0, 10);
    } else {
        $createTime = 'No definido';
    }

    $industry = 'No definido';
    if (isset($companyInfo['NameValue'])) {
        foreach ($companyInfo['NameValue'] as $param) {
            if ($param['Name'] === 'QBOIndustryType') {
                $industry = $param['Value'];
                break;
            }
        }
    }

    // 2. MOSTRAR LOS DATOS EN LA TABLA
    echo "<h2 style='color: #2CA01C;'>¡Datos obtenidos con éxito!</h2>";
    echo "<table border='1' cellpadding='10' style='border-collapse: collapse; font-size: 16px; width: 100%; max-width: 600px; font-family: Arial, sans-serif;'>";
    echo "<tr style='background-color: #f2f2f2; text-align: left;'><th>Campo</th><th>Valor de tu Sandbox</th></tr>";
    
    echo "<tr><td><strong>Nombre de la Empresa</strong></td><td>{$companyName}</td></tr>";
    echo "<tr><td><strong>País de Registro</strong></td><td>{$country}</td></tr>";
    echo "<tr><td><strong>Moneda Base (Estimada)</strong></td><td>{$currency}</td></tr>";
    echo "<tr><td><strong>Correo Electrónico</strong></td><td>{$email}</td></tr>";
    echo "<tr><td><strong>Dirección Completa</strong></td><td>{$address}</td></tr>";
    echo "<tr><td><strong>Giro / Industria</strong></td><td>{$industry}</td></tr>"; 
    echo "<tr><td><strong>Inicio de Año Fiscal</strong></td><td>{$fiscalYear}</td></tr>";
    echo "<tr><td><strong>Fecha de Creación de la App</strong></td><td>{$createTime}</td></tr>";
    
    echo "</table>";

    // Acordeón para auditar el JSON procesado
    echo "<br><details>";
    echo "<summary style='cursor: pointer; color: #0077c5; font-weight: bold;'>Ver JSON Completo</summary>";
    echo "<pre style='background-color: #282c34; color: #abb2bf; padding: 15px; border-radius: 5px; overflow-x: auto; font-family: monospace;'>";
    echo json_encode($responseBody, JSON_PRETTY_PRINT);
    echo "</pre>";
    echo "</details>";
} else {
    echo "<h2 style='color: red;'>Error definitivo en la consulta (HTTP {$httpCode})</h2>";
    echo "<p>No se pudo completar la acción, ni siquiera intentando renovar el token automáticamente.</p>";
    echo "<pre style='background-color: #fee; color: #b94a48; padding: 15px; border-radius: 5px;'>";
    print_r($responseBody);
    echo "</pre>";
}

echo "<br><a href='index.php' style='color: #0077c5; text-decoration: none;'>← Volver al Inicio</a>";
echo "</div>";