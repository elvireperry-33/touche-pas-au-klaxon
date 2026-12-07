<?php

require_once __DIR__ . '/../src/Config/Database.php';

session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'use_strict_mode' => true,
]);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}

$utilisateur = $_SESSION['utilisateur'] ?? null;
$jetonAttendu = $_SESSION['jeton_suppression_trajet'] ?? null;
$jetonRecu = $_POST['jeton'] ?? null;

if (($utilisateur['role'] ?? null) !== 'employe'
    || !is_string($jetonAttendu)
    || !is_string($jetonRecu)
    || !hash_equals($jetonAttendu, $jetonRecu)) {
    http_response_code(403);
    exit('Demande de suppression invalide.');
}

$idTrajet = filter_input(INPUT_POST, 'id_trajet', FILTER_VALIDATE_INT);

if (!is_int($idTrajet) || $idTrajet < 1) {
    http_response_code(400);
    exit('Trajet invalide.');
}

// La requête vérifie à la fois l’identifiant du trajet et celui de son auteur.
$requete = Database::connecter()->prepare(
    'DELETE FROM trajet WHERE id_trajet = :trajet AND id_utilisateur = :auteur'
);
$requete->execute([
    'trajet' => $idTrajet,
    'auteur' => $utilisateur['id'],
]);

if ($requete->rowCount() === 0) {
    http_response_code(404);
    exit('Trajet introuvable.');
}

header('Location: /', true, 303);
exit;