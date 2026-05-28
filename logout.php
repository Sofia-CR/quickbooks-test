<?php
// logout.php - Destruye la sesión local para pruebas de flujo
session_start();
session_unset();
session_destroy();

// Redirige de vuelta al login principal
header("Location: index.php");
exit();