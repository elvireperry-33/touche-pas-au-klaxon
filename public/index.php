<?php

session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'use_strict_mode' => true,
]);

require_once __DIR__ . '/../src/Controller/AccueilController.php';

$utilisateurConnecte = $_SESSION['utilisateur'] ?? null;

// Le jeton permet de vérifier que la demande de déconnexion vient du formulaire.
if ($utilisateurConnecte !== null) {
    $_SESSION['jeton_deconnexion'] ??= bin2hex(random_bytes(32));
    // Ce jeton vérifie que la demande de suppression vient de la session connectée.
$_SESSION['jeton_suppression_trajet'] ??= bin2hex(random_bytes(32));
}

$controleur = new AccueilController();
$trajets = $controleur->index();

require __DIR__ . '/../src/View/accueil.php';
// On lit le message une seule fois.
$messageTrajet = $_SESSION['message_trajet'] ?? null;
unset($_SESSION['message_trajet']);