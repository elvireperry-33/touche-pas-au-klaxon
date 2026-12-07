<?php

// L’accueil public peut être affiché sans utilisateur connecté ni message.
$utilisateurConnecte = $utilisateurConnecte ?? null;
$messageTrajet = $messageTrajet ?? null;

// La liste doit être fournie par index.php, même si elle est vide.
$trajets = $trajets ?? throw new LogicException('La liste des trajets doit être fournie à la vue.');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Touche pas au klaxon</title>
    <link rel="stylesheet" href="/css/app.css">
</head>
<body class="container py-4">
    <header class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <h1 class="h3 mb-0">Touche pas au klaxon</h1>

        <?php if ($utilisateurConnecte === null): ?>
            <a href="/connexion.php" class="btn btn-primary">Connexion</a>
        <?php else: ?>
            <div class="d-flex flex-wrap align-items-center gap-3">
                <span>
                    Bonjour <?= htmlspecialchars($utilisateurConnecte['prenom'] . ' ' . $utilisateurConnecte['nom']) ?>
                </span>

                <?php if ($utilisateurConnecte['role'] === 'employe'): ?>
                    <a href="/creer-trajet.php" class="btn btn-primary">Créer un trajet</a>
                <?php endif; ?>

                <form method="post" action="/deconnexion.php">
                    <input type="hidden" name="jeton"
                           value="<?= htmlspecialchars($_SESSION['jeton_deconnexion']) ?>">
                    <button type="submit" class="btn btn-outline-secondary">Déconnexion</button>
                </form>
            </div>
        <?php endif; ?>
    </header>

    <main>
       <?php if ($messageTrajet !== null): ?>
    <p class="alert alert-success" role="status">
        <?= htmlspecialchars($messageTrajet) ?>
    </p>
<?php endif; ?>
    <h2>Trajets proposés</h2>

        <?php if ($trajets === []): ?>
            <p>Aucun trajet disponible pour le moment.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped table-bordered">
                    <thead class="table-dark">
                        <tr>
                            <th scope="col">Départ</th>
                            <th scope="col">Date de départ</th>
                            <th scope="col">Heure de départ</th>
                            <th scope="col">Destination</th>
                            <th scope="col">Date d’arrivée</th>
                            <th scope="col">Heure d’arrivée</th>
                            <th scope="col">Places disponibles</th>

                            <?php if ($utilisateurConnecte !== null): ?>
                                <th scope="col">Détails</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($trajets as $trajet): ?>
                            <?php
                            // Les dates et les heures sont affichées dans des colonnes séparées.
                            $depart = new DateTimeImmutable($trajet['date_heure_depart']);
                            $arrivee = new DateTimeImmutable($trajet['date_heure_arrivee']);
                            ?>
                            <tr>
                                <td><?= htmlspecialchars($trajet['ville_depart']) ?></td>
                                <td><?= $depart->format('d/m/Y') ?></td>
                                <td><?= $depart->format('H:i') ?></td>
                                <td><?= htmlspecialchars($trajet['ville_arrivee']) ?></td>
                                <td><?= $arrivee->format('d/m/Y') ?></td>
                                <td><?= $arrivee->format('H:i') ?></td>
                                <td><?= (int) $trajet['places_disponibles'] ?></td>

                                <?php if ($utilisateurConnecte !== null): ?>
                                    <td>
                                        <?php $idFenetre = 'details-trajet-' . (int) $trajet['id_trajet']; ?>

                                        <button type="button" class="btn btn-outline-primary btn-sm"
                                                onclick="document.getElementById('<?= $idFenetre ?>').showModal()">
                                            Détails
                                        </button>

                                        <!-- Les coordonnées sont affichées uniquement après connexion. -->
                                        <dialog id="<?= $idFenetre ?>" class="rounded border-0 shadow p-4"
                                                aria-labelledby="<?= $idFenetre ?>-titre">
                                            <h3 id="<?= $idFenetre ?>-titre" class="h5 mb-3">Détails du trajet</h3>

                                            <dl>
                                                <dt>Auteur</dt>
                                                <dd><?= htmlspecialchars($trajet['nom_auteur']) ?></dd>

                                                <dt>Téléphone</dt>
                                                <dd><?= htmlspecialchars($trajet['telephone_auteur']) ?></dd>

                                                <dt>Adresse email</dt>
                                                <dd><?= htmlspecialchars($trajet['email_auteur']) ?></dd>

                                                <dt>Nombre total de places</dt>
                                                <dd><?= (int) $trajet['places_totales'] ?></dd>
                                            </dl>

                                            <form method="dialog">
                                                <button type="submit" class="btn btn-secondary">Fermer</button>
                                            </form>
                                        </dialog>

                                        <?php
                                        // Seul l’employé auteur voit les boutons Modifier et Supprimer.
                                        if ($utilisateurConnecte['role'] === 'employe'
                                            && $utilisateurConnecte['id'] === (int) $trajet['id_utilisateur']):
                                        ?>
                                            <a href="/creer-trajet.php?id=<?= (int) $trajet['id_trajet'] ?>"
                                               class="btn btn-outline-secondary btn-sm mt-2">Modifier</a>

                                            <form method="post" action="/supprimer-trajet.php" class="mt-2"
                                                  onsubmit="return confirm('Supprimer ce trajet ?')">
                                                <input type="hidden" name="id_trajet"
                                                       value="<?= (int) $trajet['id_trajet'] ?>">
                                                <input type="hidden" name="jeton"
                                                       value="<?= htmlspecialchars($_SESSION['jeton_suppression_trajet']) ?>">
                                                <button type="submit" class="btn btn-outline-danger btn-sm">
                                                    Supprimer
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </main>
    <footer class="border-top mt-4 pt-3 text-center">
    <small>© <?= date('Y') ?> Touche pas au klaxon</small>
</footer>
</body>
</html>