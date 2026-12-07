<?php

require_once __DIR__ . '/../src/Config/Database.php';

session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'use_strict_mode' => true,
]);

$utilisateur = $_SESSION['utilisateur'] ?? null;

if ($utilisateur === null) {
    header('Location: /connexion.php');
    exit;
}

// Le rôle est vérifié même si la page est ouverte directement.
if ($utilisateur['role'] !== 'admin') {
    http_response_code(403);
    exit('Cette page est réservée aux administrateurs.');
}

$onglets = [
    'utilisateurs' => 'Utilisateurs',
    'agences' => 'Agences',
    'trajets' => 'Trajets',
];

$section = $_GET['section'] ?? 'utilisateurs';

if (!is_string($section) || !isset($onglets[$section])) {
    $section = 'utilisateurs';
}

// L’administration affiche aussi les trajets passés et complets.
[$colonnes, $sql] = match ($section) {
    'agences' => [
        ['Identifiant', 'Ville'],
        'SELECT id_agence, ville FROM agence ORDER BY ville',
    ],
    'trajets' => [
        ['Identifiant', 'Départ', 'Destination', 'Date et heure de départ', 'Places disponibles'],
        'SELECT t.id_trajet, depart.ville, arrivee.ville,
                t.date_heure_depart, t.places_disponibles
         FROM trajet AS t
         JOIN agence AS depart ON depart.id_agence = t.id_agence_depart
         JOIN agence AS arrivee ON arrivee.id_agence = t.id_agence_arrivee
         ORDER BY t.date_heure_depart DESC',
    ],
    'utilisateurs' => [
        ['Nom', 'Prénom', 'Adresse email', 'Téléphone', 'Rôle'],
        'SELECT nom, prenom, email, telephone, role
         FROM utilisateur ORDER BY nom, prenom',
    ],
};

$pdo = Database::connecter();
$erreurAgence = null;
$messageAgence = null;
$ville = '';
$idAgence = 0;

$_SESSION['jeton_admin_agence'] ??= bin2hex(random_bytes(32));
$_SESSION['jeton_suppression_trajet'] ??= bin2hex(random_bytes(32));
// Le formulaire de déconnexion utilise le même jeton que celui de l’accueil.
$_SESSION['jeton_deconnexion'] ??= bin2hex(random_bytes(32));

if ($section === 'agences') {
    // Le message de suppression est affiché une seule fois après la redirection.
    $messageAgence = $_SESSION['message_admin_agence'] ?? null;
    unset($_SESSION['message_admin_agence']);

    if (isset($_GET['modifier'])) {
        $idAgence = filter_input(INPUT_GET, 'modifier', FILTER_VALIDATE_INT);

        if (!is_int($idAgence) || $idAgence < 1) {
            http_response_code(400);
            exit('Identifiant d’agence invalide.');
        }

        $lecture = $pdo->prepare('SELECT ville FROM agence WHERE id_agence = :id');
        $lecture->execute(['id' => $idAgence]);
        $ville = $lecture->fetchColumn();

        if ($ville === false) {
            http_response_code(404);
            exit('Agence introuvable.');
        }
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Le même formulaire sert à créer ou à renommer une agence.
        $jetonRecu = $_POST['jeton'] ?? null;

        if (!is_string($jetonRecu) || !hash_equals($_SESSION['jeton_admin_agence'], $jetonRecu)) {
            http_response_code(403);
            exit('Demande invalide. Recharge la page et réessaie.');
        }

        $villeSaisie = $_POST['ville'] ?? '';
        $ville = is_string($villeSaisie) ? trim($villeSaisie) : '';

        if (preg_match('/\A.{1,100}\z/u', $ville) !== 1) {
            $erreurAgence = 'Indique un nom de ville de 1 à 100 caractères.';
        } else {
            // Le nom actuel de l’agence en cours de modification est autorisé.
            $verification = $pdo->prepare(
                'SELECT 1 FROM agence WHERE ville = :ville AND id_agence <> :id'
            );
            $verification->execute(['ville' => $ville, 'id' => $idAgence]);

            if ($verification->fetchColumn() !== false) {
                $erreurAgence = 'Cette agence existe déjà.';
            } else {
                if ($idAgence > 0) {
                    $ecriture = $pdo->prepare(
                        'UPDATE agence SET ville = :ville WHERE id_agence = :id'
                    );
                    $ecriture->execute(['ville' => $ville, 'id' => $idAgence]);
                } else {
                    $ecriture = $pdo->prepare('INSERT INTO agence (ville) VALUES (:ville)');
                    $ecriture->execute(['ville' => $ville]);
                }

                header('Location: /admin.php?section=agences', true, 303);
                exit;
            }
        }
    }
}

$actionAgence = '/admin.php?section=agences'
    . ($idAgence > 0 ? '&modifier=' . $idAgence : '');

$lignes = $pdo->query($sql)->fetchAll(PDO::FETCH_NUM);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Administration – Touche pas au klaxon</title>
    <link rel="stylesheet" href="/css/app.css">
</head>
<body>
    <main class="container py-4">
       <header class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <a href="/admin.php" class="h4 mb-0 text-decoration-none">Touche pas au klaxon</a>

    <form method="post" action="/deconnexion.php">
        <input type="hidden" name="jeton"
               value="<?= htmlspecialchars($_SESSION['jeton_deconnexion']) ?>">
        <button type="submit" class="btn btn-outline-secondary">Déconnexion</button>
    </form>
</header>

<h1 class="h3 mb-3">Tableau de bord administrateur</h1>
        <nav class="nav nav-tabs mb-3" aria-label="Administration">
            <?php foreach ($onglets as $cle => $libelle): ?>
                <a class="nav-link<?= $cle === $section ? ' active' : '' ?>"
                   href="/admin.php?section=<?= htmlspecialchars($cle) ?>"
                   <?= $cle === $section ? 'aria-current="page"' : '' ?>>
                    <?= htmlspecialchars($libelle) ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <h2 class="h5"><?= htmlspecialchars($onglets[$section]) ?></h2>

        <?php if ($section === 'agences'): ?>
            <?php if ($messageAgence !== null): ?>
                <p class="alert alert-info" role="status"><?= htmlspecialchars($messageAgence) ?></p>
            <?php endif; ?>

            <?php if ($erreurAgence !== null): ?>
                <p class="alert alert-danger" role="alert"><?= htmlspecialchars($erreurAgence) ?></p>
            <?php endif; ?>

            <form method="post" action="<?= htmlspecialchars($actionAgence) ?>" class="mb-4">
                <input type="hidden" name="jeton"
                       value="<?= htmlspecialchars($_SESSION['jeton_admin_agence']) ?>">

                <label for="ville" class="form-label">
                    <?= $idAgence > 0 ? 'Nouveau nom de la ville' : 'Ville de la nouvelle agence' ?>
                </label>

                <div class="d-flex flex-wrap gap-2">
                    <input type="text" id="ville" name="ville" class="form-control w-auto"
                           maxlength="100" value="<?= htmlspecialchars($ville) ?>" required>

                    <button type="submit" class="btn btn-primary">
                        <?= $idAgence > 0 ? 'Enregistrer la modification' : 'Ajouter l’agence' ?>
                    </button>

                    <?php if ($idAgence > 0): ?>
                        <a href="/admin.php?section=agences" class="btn btn-outline-secondary">Annuler</a>
                    <?php endif; ?>
                </div>
            </form>
        <?php endif; ?>

        <?php if ($lignes === []): ?>
            <p>Aucun résultat.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped table-bordered">
                    <thead class="table-dark">
                        <tr>
                            <?php foreach ($colonnes as $colonne): ?>
                                <th scope="col"><?= htmlspecialchars($colonne) ?></th>
                            <?php endforeach; ?>

                            <?php if ($section === 'agences' || $section === 'trajets'): ?>
                                <th scope="col">Actions</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($lignes as $ligne): ?>
                            <tr>
                                <?php foreach ($ligne as $valeur): ?>
                                    <td><?= htmlspecialchars((string) $valeur) ?></td>
                                <?php endforeach; ?>

                                <?php if ($section === 'agences'): ?>
                                    <td>
                                        <a href="/admin.php?section=agences&amp;modifier=<?= (int) $ligne[0] ?>"
                                           class="btn btn-outline-secondary btn-sm">Modifier</a>

                                        <form method="post" action="/supprimer-agence.php" class="d-inline"
                                              onsubmit="return confirm('Supprimer cette agence ?')">
                                            <input type="hidden" name="id_agence" value="<?= (int) $ligne[0] ?>">
                                            <input type="hidden" name="jeton"
                                                   value="<?= htmlspecialchars($_SESSION['jeton_admin_agence']) ?>">
                                            <button type="submit" class="btn btn-outline-danger btn-sm">Supprimer</button>
                                        </form>
                                    </td>
                                <?php elseif ($section === 'trajets'): ?>
                                    <td>
                                        <form method="post" action="/supprimer-trajet.php"
                                              onsubmit="return confirm('Supprimer ce trajet ?')">
                                            <input type="hidden" name="id_trajet" value="<?= (int) $ligne[0] ?>">
                                            <input type="hidden" name="jeton"
                                                   value="<?= htmlspecialchars($_SESSION['jeton_suppression_trajet']) ?>">
                                            <button type="submit" class="btn btn-outline-danger btn-sm">Supprimer</button>
                                        </form>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </main>
</body>
</html>
