<?php
// callback.php - Receptor e Intercambiador de Tokens nativo (PHP 5.6)
session_start();
require_once 'config.php'; 

// VALIDACIÓN ANTI-CSRF (Protección de State)
if (!isset($_GET['state']) || !isset($_SESSION['oauth_state']) || $_GET['state'] !== $_SESSION['oauth_state']) {
    echo "<div style='font-family: Arial, sans-serif; margin: 30px; color: red;'>";
    echo "<h2>Error de Seguridad de OAuth2 (Fallo de State)</h2>";
    echo "<p><a href='index.php'>Regresar al inicio e intentar de nuevo</a></p>";
    echo "</div>";
    exit();
}

unset($_SESSION['oauth_state']);

if (isset($_GET['code']) && isset($_GET['realmId'])) {
    $code = $_GET['code'];
    $realmId = $_GET['realmId'];

    $url = 'https://oauth.platform.intuit.com/oauth2/v1/tokens/bearer';

    // Usamos las constantes globales seguras en lugar de variables locales hardcodeadas
    $authorizationHeader = 'Basic ' . base64_encode(QB_CLIENT_ID . ':' . QB_CLIENT_SECRET);

    $body = http_build_query([
        'grant_type'   => 'authorization_code',
        'code'         => $code,
        'redirect_uri' => QB_REDIRECT_URI
    ]);

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: ' . $authorizationHeader,
        'Content-Type: application/x-www-form-urlencoded',
        'Accept: application/json'
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode === 200) {
        $responseData = json_decode($response, true);

        $_SESSION['access_token']  = $responseData['access_token'];
        $_SESSION['refresh_token'] = $responseData['refresh_token'];
        $_SESSION['realm_id']      = $realmId;

        header("Location: index.php");
        exit(); 
        
    } else {
        echo "<div style='font-family: Arial, sans-serif; margin: 30px; color: red;'>";
        echo "<h2>Error al obtener el Token (HTTP " . $httpCode . ")</h2>";
        echo "<pre>" . htmlspecialchars($response) . "</pre>";
        echo "</div>";
    }
} else {
    echo "No se recibieron los parámetros de autorización de QuickBooks.";
}