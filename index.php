<?php
// index.php - Pantalla inicial y menú de navegación basado en la sesión
require_once 'QuickBooksService.php';

// Al instanciar el servicio, su constructor ejecuta session_start() automáticamente
$qb = new QuickBooksService();

// Construimos la URL de autorización de manera dinámica usando las constantes de config.php
if (!isset($_SESSION['access_token']) || !isset($_SESSION['realm_id'])) {
    $state = bin2hex(openssl_random_pseudo_bytes(16));
    $_SESSION['oauth_state'] = $state; 
} else {
    $state = ''; 
}

$authorizationUrl = "https://appcenter.intuit.com/connect/oauth2" .
                    "?client_id=" . urlencode(QB_CLIENT_ID) .
                    "&redirect_uri=" . urlencode(QB_REDIRECT_URI) .
                    "&response_type=code" .
                    "&scope=com.intuit.quickbooks.accounting" .
                    "&state=" . urlencode($state);

echo "<div style='text-align: center; margin-top: 50px; font-family: Arial, sans-serif;'>";
echo "<h1>Sistema de Finanzas</h1>";
echo "<hr style='width: 50%; border: 0.5px solid #eee;'>";

if (isset($_SESSION['access_token']) && isset($_SESSION['realm_id'])) {
    
    echo "<p style='color: green; font-weight: bold;'>✓ Estado: Conectado al entorno de pruebas de QuickBooks</p>";
    echo "<p>Selecciona una opción:</p>";
    
    echo "<div style='margin-top: 30px;'>";
        echo "<a href='consultar.php' style='padding: 12px 25px; background-color: #0077c5; color: white; text-decoration: none; font-weight: bold; border-radius: 5px; display: inline-block; margin: 10px;'>1. Datos de la Empresa</a>";
        echo "<a href='cuentas.php' style='padding: 12px 25px; background-color: #0077c5; color: white; text-decoration: none; font-weight: bold; border-radius: 5px; display: inline-block; margin: 10px;'>2. Lista de Cuentas</a>";
        echo "<a href='balanza.php' style='padding: 12px 25px; background-color: #0077c5; color: white; text-decoration: none; font-weight: bold; border-radius: 5px; display: inline-block; margin: 10px;'>3. Balanza General</a>";
        echo "<a href='general_ledger.php' style='padding: 12px 25px; background-color: #0077c5; color: white; text-decoration: none; font-weight: bold; border-radius: 5px; display: inline-block; margin: 10px;'>4. General Ledger</a>";
    echo "</div>";

    echo "<br><br><a href='logout.php' style='color: red; text-decoration: none; font-size: 14px;'>Cerrar Sesión</a>";

} else {
    echo "<p>Para sincronizar tus datos y acceder a los reportes, primero conéctate con tu cuenta corporativa:</p>";
    echo "<div style='margin-top: 30px;'>";
    echo "<a href='{$authorizationUrl}' style='padding: 12px 25px; background-color: #2CA01C; color: white; text-decoration: none; font-weight: bold; border-radius: 5px; display: inline-block;'>Conectar con QuickBooks</a>";
    echo "</div>";
}
echo "</div>";