<?php

session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'use_strict_mode' => true,
]);

$jetonAttendu = $_SESSION['jeton_deconnexion'] ?? null;
$jetonRecu = $_POST['jeton'] ?? null;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}

// On vérifie le jeton avant d’effacer les données de connexion.
if (!is_string($jetonAttendu) || !is_string($jetonRecu) || !hash_equals($jetonAttendu, $jetonRecu)) {
    http_response_code(403);
    exit('Demande de déconnexion invalide.');
}

unset($_SESSION['utilisateur'], $_SESSION['jeton_deconnexion']);
session_regenerate_id(true);

header('Location: /', true, 303);
exit;