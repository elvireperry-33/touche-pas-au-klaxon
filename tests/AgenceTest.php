<?php

use PHPUnit\Framework\TestCase;

final class AgenceTest extends TestCase
{
    /** Vérifie que le tableau de bord crée, renomme et supprime une agence. */
    public function testGestionAgence(): void
    {
        $base = 'http://127.0.0.1:8002';
        $pdo = new PDO(
            'mysql:host=127.0.0.1;dbname=touche_pas_au_klaxon;charset=utf8mb4',
            'root',
            'klaxon-test-local'
        );

        $ville = 'Agence test ' . bin2hex(random_bytes(5));
        $nouveauNom = $ville . ' modifiée';
        $id = null;

        try {
            [$statut, , $entetes] = $this->requete($base . '/connexion.php', [
                'email' => 'admin@example.test',
                'mot_de_passe' => 'rasmuslerdorf',
            ]);
            self::assertSame(303, $statut);
            self::assertSame(1, preg_match('/^Set-Cookie:\s*(PHPSESSID=[^;\r\n]+)/mi', $entetes, $cookie));

            $page = $base . '/admin.php?section=agences';
            [$statut, $html] = $this->requete($page, null, $cookie[1]);
            self::assertSame(200, $statut);
                     // Le formulaire des agences a son propre jeton, distinct de celui de déconnexion.
            self::assertSame(
                1,
                preg_match('~<form\b[^>]*>(?:(?!</form>).)*\bname="ville"(?:(?!</form>).)*</form>~is', $html, $formulaireAgence),
                'Le formulaire des agences est introuvable.'
            );
            self::assertSame(
                1,
                preg_match('/name="jeton"\s+value="([^"]+)"/', $formulaireAgence[0], $jeton),
                'Le jeton du formulaire des agences est introuvable.'
            );

            // L’identifiant lu en base permet de vérifier que la même ligne a été modifiée.
            [$statut] = $this->requete($page, ['ville' => $ville, 'jeton' => $jeton[1]], $cookie[1]);
            self::assertSame(303, $statut);

            $lecture = $pdo->prepare('SELECT id_agence FROM agence WHERE ville = ?');
            $lecture->execute([$ville]);
            $id = $lecture->fetchColumn();
            self::assertNotFalse($id);

            [$statut] = $this->requete(
                $page . '&modifier=' . $id,
                ['ville' => $nouveauNom, 'jeton' => $jeton[1]],
                $cookie[1]
            );
            self::assertSame(303, $statut);

            $lecture->execute([$nouveauNom]);
            self::assertSame($id, $lecture->fetchColumn());

            [$statut] = $this->requete(
                $base . '/supprimer-agence.php',
                ['id_agence' => $id, 'jeton' => $jeton[1]],
                $cookie[1]
            );
            self::assertSame(303, $statut);

            $lecture->execute([$nouveauNom]);
            self::assertFalse($lecture->fetchColumn());
        } finally {
            // Si le test s’arrête en cours de route, retire seulement son agence temporaire.
            $nettoyage = $pdo->prepare('DELETE FROM agence WHERE ville IN (?, ?)');
            $nettoyage->execute([$ville, $nouveauNom]);
        }
    }
    /** Vérifie les trois écritures d’un employé sur son propre trajet. */
    public function testGestionTrajet(): void
    {
        $base = 'http://127.0.0.1:8002';
        $pdo = new PDO(
            'mysql:host=127.0.0.1;dbname=touche_pas_au_klaxon;charset=utf8mb4',
            'root',
            'klaxon-test-local'
        );

        $idAuteur = (int) $pdo->query(
            "SELECT id_utilisateur FROM utilisateur WHERE email = 'employe@example.test'"
        )->fetchColumn();
        $agences = $pdo->query(
            'SELECT id_agence FROM agence ORDER BY id_agence LIMIT 2'
        )->fetchAll(PDO::FETCH_COLUMN);
        self::assertGreaterThan(0, $idAuteur);
        self::assertCount(2, $agences);

        // Le trajet de test a une date future et se repère sans toucher aux trajets existants.
        $depart = new DateTimeImmutable('+30 days', new DateTimeZone('Europe/Paris'));
        $depart = $depart->modify('+' . random_int(0, 100000) . ' minutes');
        $dateSql = $depart->format('Y-m-d H:i:00');

        $lecture = $pdo->prepare(
            'SELECT id_trajet, places_disponibles FROM trajet
             WHERE id_utilisateur = ? AND date_heure_depart = ?'
        );
        $lecture->execute([$idAuteur, $dateSql]);
        self::assertFalse($lecture->fetch(PDO::FETCH_ASSOC));

        [$statut, , $entetes] = $this->requete($base . '/connexion.php', [
            'email' => 'employe@example.test',
            'mot_de_passe' => 'rasmuslerdorf',
        ]);
        self::assertSame(303, $statut);
        self::assertSame(1, preg_match('/^Set-Cookie:\s*(PHPSESSID=[^;\r\n]+)/mi', $entetes, $cookie));

        $formulaire = $base . '/creer-trajet.php';
        [$statut, $html] = $this->requete($formulaire, null, $cookie[1]);
        self::assertSame(200, $statut);
        self::assertSame(1, preg_match('/name="jeton"\s+value="([^"]+)"/', $html, $jeton));

        $donnees = [
            'agence_depart' => (int) $agences[0],
            'agence_arrivee' => (int) $agences[1],
            'date_heure_depart' => $depart->format('Y-m-d\TH:i'),
            'date_heure_arrivee' => $depart->modify('+3 hours')->format('Y-m-d\TH:i'),
            'places_totales' => 4,
            'places_disponibles' => 2,
            'jeton' => $jeton[1],
        ];

        try {
            [$statut] = $this->requete($formulaire, $donnees, $cookie[1]);
            self::assertSame(303, $statut);

            $lecture->execute([$idAuteur, $dateSql]);
            $trajet = $lecture->fetch(PDO::FETCH_ASSOC);
            self::assertIsArray($trajet);
            self::assertSame(2, (int) $trajet['places_disponibles']);
            $idTrajet = (int) $trajet['id_trajet'];

            // La publication renouvelle le jeton du formulaire.
            $pageModification = $formulaire . '?id=' . $idTrajet;
            [$statut, $html] = $this->requete($pageModification, null, $cookie[1]);
            self::assertSame(200, $statut);
            self::assertSame(1, preg_match('/name="jeton"\s+value="([^"]+)"/', $html, $jeton));

            $donnees['jeton'] = $jeton[1];
            $donnees['places_disponibles'] = 3;
            [$statut] = $this->requete($pageModification, $donnees, $cookie[1]);
            self::assertSame(303, $statut);

            $lecture->execute([$idAuteur, $dateSql]);
            $trajetModifie = $lecture->fetch(PDO::FETCH_ASSOC);
            self::assertIsArray($trajetModifie);
            self::assertSame($idTrajet, (int) $trajetModifie['id_trajet']);
            self::assertSame(3, (int) $trajetModifie['places_disponibles']);

            [$statut, $html] = $this->requete($base . '/', null, $cookie[1]);
            self::assertSame(200, $statut);
            self::assertSame(1, preg_match(
                '~action="/supprimer-trajet\.php"[^>]*>\s*'
                . '<input[^>]*name="id_trajet"\s+value="' . $idTrajet . '"[^>]*>\s*'
                . '<input[^>]*name="jeton"\s+value="([^"]+)"~',
                $html,
                $jetonSuppression
            ));

            [$statut] = $this->requete($base . '/supprimer-trajet.php', [
                'id_trajet' => $idTrajet,
                'jeton' => $jetonSuppression[1],
            ], $cookie[1]);
            self::assertSame(303, $statut);

            $lecture->execute([$idAuteur, $dateSql]);
            self::assertFalse($lecture->fetch(PDO::FETCH_ASSOC));
        } finally {
            // Si le test échoue, retire le trajet temporaire qu’il a essayé de créer.
            $nettoyage = $pdo->prepare(
                'DELETE FROM trajet WHERE id_utilisateur = ? AND date_heure_depart = ?'
            );
            $nettoyage->execute([$idAuteur, $dateSql]);
        }
    }

    /**
     * Envoie une requête au site et conserve la réponse avant redirection.
     *
     * @param array<string, int|string>|null $donnees
     * @return array{int, string, string}
     */
    private function requete(string $url, ?array $donnees = null, string $cookie = ''): array
    {
        $contexte = stream_context_create(['http' => [
            'method' => $donnees === null ? 'GET' : 'POST',
            'header' => [
                'Content-Type: application/x-www-form-urlencoded',
                'Cookie: ' . $cookie,
            ],
            'content' => $donnees === null ? '' : http_build_query($donnees),
            'follow_location' => 0,
            'ignore_errors' => true,
            'timeout' => 5,
        ]]);

        $contenu = file_get_contents($url, false, $contexte);
        self::assertNotFalse($contenu, 'Le serveur PHP de test doit être démarré.');

        $entetes = implode("\n", $http_response_header ?? []);
        preg_match('/^HTTP\/\S+ (\d{3})/', $entetes, $statut);

        return [(int) ($statut[1] ?? 0), $contenu, $entetes];
    }
}