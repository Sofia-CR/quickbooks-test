<?php
// QuickBooksService.php
require_once 'config.php';

class QuickBooksService {
    private $clientId;
    private $clientSecret;
    private $baseUrl;

    /**
     * Constructor: Inicializa las dependencias e inicia la sesión si es necesario
     */
    public function __construct() {
        if (session_status() == PHP_SESSION_NONE) {
            session_start();
        }
        $this->clientId = QB_CLIENT_ID;
        $this->clientSecret = QB_CLIENT_SECRET;
        $this->baseUrl = "https://sandbox-quickbooks.api.intuit.com/v3/company/";
    }

    /**
     * Protector de ruta: Centraliza la validación de la sesión de OAuth
     */
    public function verificarAutenticacion() {
        if (!isset($_SESSION['access_token']) || !isset($_SESSION['realm_id'])) {
            echo "<div style='font-family: Arial, sans-serif; margin: 30px; color: red;'>";
            echo "<h2>Acceso Denegado</h2>";
            echo "<p>Por favor, ve a <a href='index.php'>index.php</a> y conéctate primero.</p>";
            echo "</div>";
            exit();
        }
    }

    /**
     * Cliente HTTP Centralizado: Aquí se configura cURL UNA SOLA VEZ para todo el sistema
     */
    public function peticion($endpoint, $metodo = 'GET', $body = null) {
        $realmId = $_SESSION['realm_id'];
        $url = $this->baseUrl . $realmId . '/' . $endpoint;
        $accessToken = $_SESSION['access_token'];

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $metodo);
        
        $headers = [
            'Authorization: Bearer ' . $accessToken,
            'Accept: application/json',
            'Content-Type: application/json'
        ];
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
        }

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        // Interceptores: Manejo automático de token expirado (401)
        if ($httpCode === 401) {
            if ($this->renovarAccessToken()) {
                // Reintento recursivo transparente con el nuevo token ya en sesión
                return $this->peticion($endpoint, $metodo, $body);
            }
        }

        return [
            'code' => $httpCode,
            'body' => json_decode($response, true)
        ];
    }

    /**
     * Lógica interna de refresco de tokens
     */
    private function renovarAccessToken() {
        $refreshEndpoint = "https://oauth.platform.intuit.com/oauth2/v1/tokens/bearer";
        $refreshToken = $_SESSION['refresh_token'];

        $bodyFields = [
            'grant_type'    => 'refresh_token',
            'refresh_token' => $refreshToken
        ];

        $ch = curl_init($refreshEndpoint);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($bodyFields));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Accept: application/json',
            'Content-Type: application/x-www-form-urlencoded',
            'Authorization: Basic ' . base64_encode($this->clientId . ':' . $this->clientSecret)
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode === 200) {
            $newTokens = json_decode($response, true);
            $_SESSION['access_token'] = $newTokens['access_token'];
            if (isset($newTokens['refresh_token'])) {
                $_SESSION['refresh_token'] = $newTokens['refresh_token'];
            }
            return true;
        }
        return false;
    }

    // =========================================================================
    // CATALOGO DE CUENTAS, GENERAL LEDGER, INFORMACION DE LA EMPRESA Y BALANZA GENERAL
    // =========================================================================

    public function obtenerCatalogoCuentas() {
        $querySql = "SELECT * FROM Account MAXRESULTS 50";
        $endpoint = "query?query=" . urlencode($querySql) . "&minorversion=65";
        return $this->peticion($endpoint);
    }

    public function obtenerGeneralLedger($startDate, $endDate) {
        $endpoint = "reports/GeneralLedger?start_date={$startDate}&end_date={$endDate}&minorversion=65";
        return $this->peticion($endpoint);
    }

    public function obtenerInformacionEmpresa() {
    $realmId = $_SESSION['realm_id'];
    $endpoint = "companyinfo/{$realmId}?minorversion=65";
    return $this->peticion($endpoint);
}

public function obtenerBalanzaGeneral() {
    $endpoint = "reports/BalanceSheet?minorversion=65";
    return $this->peticion($endpoint);
}
}