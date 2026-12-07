<?php

require_once __DIR__ . '/../src/Config/Database.php';

session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'use_strict_mode' => true,
]);

$utilisateurConnecte = $_SESSION['utilisateur'] ?? null;

if ($utilisateurConnecte === null) {
    header('Location: /connexion.php');
    exit;
}

if ($utilisateurConnecte['role'] !== 'employe') {
    http_response_code(403);
    exit('Cette page est réservée aux employés.');
}

$pdo = Database::connecter();
$idAuteur = $utilisateurConnecte['id'];
$idTrajet = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$enModification = isset($_GET['id']);
$titrePage = $enModification ? 'Modifier un trajet' : 'Créer un trajet';
$trajet = [];

if ($enModification) {
    if (!is_int($idTrajet) || $idTrajet < 1) {
        http_response_code(400);
        exit('Identifiant de trajet invalide.');
    }

    // Seul l’auteur peut charger le trajet dans le formulaire de modification.
    $lecture = $pdo->prepare(
        'SELECT id_agence_depart, id_agence_arrivee, date_heure_depart,
                date_heure_arrivee, places_totales, places_disponibles
         FROM trajet
         WHERE id_trajet = :trajet AND id_utilisateur = :auteur'
    );
    $lecture->execute(['trajet' => $idTrajet, 'auteur' => $idAuteur]);
    $trajet = $lecture->fetch(PDO::FETCH_ASSOC);

    if ($trajet === false) {
        http_response_code(404);
        exit('Trajet introuvable.');
    }
}

// Les coordonnées affichées correspondent au compte connecté.
$lectureAuteur = $pdo->prepare(
    'SELECT prenom, nom, email, telephone
     FROM utilisateur
     WHERE id_utilisateur = :id'
);
$lectureAuteur->execute(['id' => $idAuteur]);
$auteur = $lectureAuteur->fetch(PDO::FETCH_ASSOC);

if ($auteur === false) {
    http_response_code(404);
    exit('Compte introuvable.');
}

$agences = $pdo->query('SELECT id_agence, ville FROM agence ORDER BY ville')
    ->fetchAll(PDO::FETCH_ASSOC);

/**
 * Convertit une date du formulaire et rejette les dates invalides.
 */
function lireDateTrajet(mixed $valeur): ?DateTimeImmutable
{
    if (!is_string($valeur) || !preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/D', $valeur)) {
        return null;
    }

    $date = DateTimeImmutable::createFromFormat(
        '!Y-m-d\TH:i',
        $valeur,
        new DateTimeZone('Europe/Paris')
    );

    return $date !== false && $date->format('Y-m-d\TH:i') === $valeur
        ? $date
        : null;
}

$_SESSION['jeton_creation_trajet'] ??= bin2hex(random_bytes(32));
$erreur = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Le jeton vérifie que l’envoi provient du formulaire de cette session.
    $jetonRecu = $_POST['jeton'] ?? '';

    if (!is_string($jetonRecu) || !hash_equals($_SESSION['jeton_creation_trajet'], $jetonRecu)) {
        http_response_code(403);
        exit('Demande invalide. Recharge la page et réessaie.');
    }

    $agenceDepart = filter_input(INPUT_POST, 'agence_depart', FILTER_VALIDATE_INT);
    $agenceArrivee = filter_input(INPUT_POST, 'agence_arrivee', FILTER_VALIDATE_INT);
    $dateDepart = lireDateTrajet($_POST['date_heure_depart'] ?? null);
    $dateArrivee = lireDateTrajet($_POST['date_heure_arrivee'] ?? null);
    $placesTotales = filter_input(INPUT_POST, 'places_totales', FILTER_VALIDATE_INT);
    $placesDisponibles = filter_input(INPUT_POST, 'places_disponibles', FILTER_VALIDATE_INT);
    $idsAgences = array_map('intval', array_column($agences, 'id_agence'));
    $maintenant = new DateTimeImmutable('now', new DateTimeZone('Europe/Paris'));

    // On garde les valeurs saisies si le formulaire doit afficher une erreur.
    $trajet = [
        'id_agence_depart' => $agenceDepart,
        'id_agence_arrivee' => $agenceArrivee,
        'date_heure_depart' => $dateDepart?->format('Y-m-d\TH:i'),
        'date_heure_arrivee' => $dateArrivee?->format('Y-m-d\TH:i'),
        'places_totales' => $placesTotales,
        'places_disponibles' => $placesDisponibles,
    ];

    if (!in_array($agenceDepart, $idsAgences, true)
        || !in_array($agenceArrivee, $idsAgences, true)) {
        $erreur = 'Choisis une agence de départ et une agence d’arrivée.';
    } elseif ($agenceDepart === $agenceArrivee) {
        $erreur = 'Les agences de départ et d’arrivée doivent être différentes.';
    } elseif ($dateDepart === null || $dateArrivee === null
        || $dateDepart <= $maintenant || $dateArrivee <= $dateDepart) {
        $erreur = 'Choisis un départ dans le futur et une arrivée après le départ.';
    } elseif (!is_int($placesTotales) || !is_int($placesDisponibles)
        || $placesTotales < 1 || $placesTotales > 2147483647
        || $placesDisponibles < 0 || $placesDisponibles > $placesTotales) {
        $erreur = 'Indique au moins une place au total et des places disponibles comprises entre zéro et ce total.';
    } else {
        $parametres = [
            'auteur' => $idAuteur,
            'depart' => $agenceDepart,
            'arrivee' => $agenceArrivee,
            'date_depart' => $dateDepart->format('Y-m-d H:i:s'),
            'date_arrivee' => $dateArrivee->format('Y-m-d H:i:s'),
            'places_totales' => $placesTotales,
            'places_disponibles' => $placesDisponibles,
        ];

        if ($enModification) {
            // La mise à jour vérifie aussi que le trajet appartient à l’employé.
            $ecriture = $pdo->prepare(
                'UPDATE trajet
                 SET id_agence_depart = :depart,
                     id_agence_arrivee = :arrivee,
                     date_heure_depart = :date_depart,
                     date_heure_arrivee = :date_arrivee,
                     places_totales = :places_totales,
                     places_disponibles = :places_disponibles
                 WHERE id_trajet = :trajet AND id_utilisateur = :auteur'
            );
            $parametres['trajet'] = $idTrajet;
        } else {
            $ecriture = $pdo->prepare(
                'INSERT INTO trajet (
                    id_utilisateur, id_agence_depart, id_agence_arrivee,
                    date_heure_depart, date_heure_arrivee,
                    places_totales, places_disponibles
                ) VALUES (
                    :auteur, :depart, :arrivee, :date_depart, :date_arrivee,
                    :places_totales, :places_disponibles
                )'
            );
        }

        $ecriture->execute($parametres);
        unset($_SESSION['jeton_creation_trajet']);
        // Ce message sera affiché sur l’accueil après la redirection.
$_SESSION['message_trajet'] = $enModification
    ? 'Le trajet a été modifié.'
    : 'Le trajet a été publié.';

        // La redirection évite un nouvel envoi en actualisant la page.
        header('Location: /', true, 303);
        exit;
    }
}

$actionFormulaire = '/creer-trajet.php' . ($enModification ? '?id=' . $idTrajet : '');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($titrePage) ?> – Touche pas au klaxon</title>
    <link rel="stylesheet" href="/css/app.css">
</head>
<body>
    <main class="container py-4">
        <a href="/">Retour à l’accueil</a>
        <h1 class="h3 my-3"><?= htmlspecialchars($titrePage) ?></h1>

        <h2 class="h5">Coordonnées de l’auteur</h2>
        <dl>
            <dt>Nom et prénom</dt>
            <dd><?= htmlspecialchars($auteur['prenom'] . ' ' . $auteur['nom']) ?></dd>

            <dt>Adresse email</dt>
            <dd><?= htmlspecialchars($auteur['email']) ?></dd>

            <dt>Téléphone</dt>
            <dd><?= htmlspecialchars($auteur['telephone']) ?></dd>
        </dl>

        <h2 class="h5 mt-4">Informations du trajet</h2>

        <?php if ($erreur !== null): ?>
            <p class="alert alert-danger" role="alert"><?= htmlspecialchars($erreur) ?></p>
        <?php endif; ?>

        <form method="post" action="<?= htmlspecialchars($actionFormulaire) ?>">
            <input type="hidden" name="jeton"
                   value="<?= htmlspecialchars($_SESSION['jeton_creation_trajet']) ?>">

            <div class="row g-3">
                <?php foreach (['depart' => 'Départ', 'arrivee' => 'Arrivée'] as $champ => $label): ?>
                    <?php
                    $agenceChoisie = (int) ($trajet['id_agence_' . $champ] ?? 0);
                    // Le champ datetime-local attend un « T » entre la date et l’heure.
                    $dateSaisie = str_replace(' ', 'T', substr($trajet['date_heure_' . $champ] ?? '', 0, 16));
                    ?>
                    <div class="col-md-6">
                        <label for="agence_<?= $champ ?>" class="form-label">Agence — <?= $label ?></label>
                        <select id="agence_<?= $champ ?>" name="agence_<?= $champ ?>"
                                class="form-select" required>
                            <option value="">Choisir une agence</option>
                            <?php foreach ($agences as $agence): ?>
                                <option value="<?= (int) $agence['id_agence'] ?>"
                                    <?= $agenceChoisie === (int) $agence['id_agence'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($agence['ville']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label for="date_heure_<?= $champ ?>" class="form-label">
                            Date et heure — <?= $label ?>
                        </label>
                        <input type="datetime-local" id="date_heure_<?= $champ ?>"
                               name="date_heure_<?= $champ ?>" class="form-control"
                               value="<?= htmlspecialchars($dateSaisie) ?>" required>
                    </div>
                <?php endforeach; ?>

                <div class="col-md-6">
                    <label for="places_totales" class="form-label">Nombre total de places</label>
                    <input type="number" id="places_totales" name="places_totales"
                           class="form-control" min="1"
                           value="<?= htmlspecialchars((string) ($trajet['places_totales'] ?? '')) ?>"
                           required>
                </div>

                <div class="col-md-6">
                    <label for="places_disponibles" class="form-label">Places disponibles</label>
                    <input type="number" id="places_disponibles" name="places_disponibles"
                           class="form-control" min="0"
                           value="<?= htmlspecialchars((string) ($trajet['places_disponibles'] ?? '')) ?>"
                           required>
                </div>
            </div>

            <button type="submit" class="btn btn-primary mt-3">
                <?= $enModification ? 'Enregistrer la modification' : 'Publier le trajet' ?>
            </button>
        </form>
    </main>
</body>
</html>
