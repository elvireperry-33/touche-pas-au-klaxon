<?php

require_once __DIR__ . '/../src/Config/Database.php';

session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'use_strict_mode' => true,
]);

if (($_SESSION['utilisateur']['role'] ?? null) !== 'admin') {
    http_response_code(403);
    exit('Cette action est réservée aux administrateurs.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}

// Le jeton vérifie que la demande vient du formulaire d’administration.
$jetonAttendu = $_SESSION['jeton_admin_agence'] ?? null;
$jetonRecu = $_POST['jeton'] ?? null;

if (!is_string($jetonAttendu) || !is_string($jetonRecu)
    || !hash_equals($jetonAttendu, $jetonRecu)) {
    http_response_code(403);
    exit('Demande invalide. Recharge la page et réessaie.');
}

$idAgence = filter_input(INPUT_POST, 'id_agence', FILTER_VALIDATE_INT);

if (!is_int($idAgence) || $idAgence < 1) {
    http_response_code(400);
    exit('Identifiant d’agence invalide.');
}

try {
    $suppression = Database::connecter()->prepare(
        'DELETE FROM agence WHERE id_agence = :id'
    );
    $suppression->execute(['id' => $idAgence]);

    $_SESSION['message_admin_agence'] = $suppression->rowCount() > 0
        ? 'L’agence a été supprimée.'
        : 'Cette agence est introuvable.';
} catch (PDOException $exception) {
    // MySQL protège les agences référencées par les trajets.
    if ((int) ($exception->errorInfo[1] ?? 0) !== 1451) {
        throw $exception;
    }

    $_SESSION['message_admin_agence'] = 'Cette agence est utilisée par un trajet et ne peut pas être supprimée.';
}

header('Location: /admin.php?section=agences', true, 303);
exit;