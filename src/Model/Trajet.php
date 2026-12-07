<?php

/**
 * Regroupe les requêtes MySQL liées aux trajets.
 */
class Trajet
{
    /**
     * Récupère les trajets à venir avec des places disponibles,
     * du départ le plus proche au plus éloigné.
     *
     * @param PDO $pdo Connexion à MySQL.
     * @return list<array{
     *     ville_depart: string,
     *     ville_arrivee: string,
     *     date_heure_depart: string,
     *     date_heure_arrivee: string,
     *     places_disponibles: int,
     *     id_trajet: int,
     *     places_totales: int,
     *     nom_auteur: string,
     *     telephone_auteur: string,
     *     email_auteur: string
     * }> Trajets et informations sur leurs auteurs.
     */
    public function trouverDisponibles(PDO $pdo): array
    {
        $sql = "
            SELECT depart.ville AS ville_depart,
                   arrivee.ville AS ville_arrivee,
                   t.date_heure_depart,
                   t.date_heure_arrivee,
                   t.places_disponibles,
                   t.id_trajet,
                   t.id_utilisateur,
                   t.places_totales,
                   CONCAT(u.prenom, ' ', u.nom) AS nom_auteur,
                   u.telephone AS telephone_auteur,
                   u.email AS email_auteur
            FROM trajet AS t
            JOIN agence AS depart ON depart.id_agence = t.id_agence_depart
            JOIN agence AS arrivee ON arrivee.id_agence = t.id_agence_arrivee
            JOIN utilisateur AS u ON u.id_utilisateur = t.id_utilisateur
            WHERE t.date_heure_depart > NOW()
              AND t.places_disponibles > 0
            ORDER BY t.date_heure_depart
        ";

        return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }
}