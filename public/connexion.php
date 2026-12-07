<?php

require_once __DIR__ . '/../src/Config/Database.php';

session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'use_strict_mode' => true,
]);

$erreur = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
    $motDePasse = $_POST['mot_de_passe'] ?? '';

    if (is_string($email) && is_string($motDePasse) && $motDePasse !== '') {
        // La requête préparée cherche le compte associé à l’adresse saisie.
        $requete = Database::connecter()->prepare(
            'SELECT id_utilisateur, prenom, nom, role, mot_de_passe_hash
             FROM utilisateur WHERE email = :email'
        );
        $requete->execute(['email' => $email]);
        $utilisateur = $requete->fetch(PDO::FETCH_ASSOC);

        if ($utilisateur && password_verify($motDePasse, $utilisateur['mot_de_passe_hash'])) {
            // Le renouvellement de l’identifiant protège la session après la connexion.
            session_regenerate_id(true);
            $_SESSION['utilisateur'] = [
                'id' => (int) $utilisateur['id_utilisateur'],
                'prenom' => $utilisateur['prenom'],
                'nom' => $utilisateur['nom'],
                'role' => $utilisateur['role'],
            ];

            header('Location: /', true, 303);
            exit;
        }
    }

    $erreur = 'Adresse email ou mot de passe incorrect.';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion – Touche pas au klaxon</title>
    <link rel="stylesheet" href="/css/app.css">
</head>
<body>
    <main class="container py-4">
        <a href="/">Retour à l’accueil</a>
        <h1 class="h3 my-3">Connexion</h1>

        <?php if ($erreur !== null): ?>
            <p class="alert alert-danger" role="alert">
                <?= htmlspecialchars($erreur) ?>
            </p>
        <?php endif; ?>

        <form method="post" action="/connexion.php">
            <div class="mb-3">
                <label for="email" class="form-label">Adresse email</label>
                <input type="email" id="email" name="email"
                       class="form-control" autocomplete="username" required>
            </div>

            <div class="mb-3">
                <label for="mot_de_passe" class="form-label">Mot de passe</label>
                <input type="password" id="mot_de_passe" name="mot_de_passe"
                       class="form-control" autocomplete="current-password" required>
            </div>

            <button type="submit" class="btn btn-primary">Se connecter</button>
        </form>
    </main>
</body>
</html>