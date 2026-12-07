<?php

require_once __DIR__ . '/../Config/Database.php';
require_once __DIR__ . '/../Model/Trajet.php';

/**
 * Prépare les données de la page d’accueil.
 */
class AccueilController
{
    /**
     * Récupère les trajets à venir avec des places disponibles.
     *
     * @return list<array{
     *     ville_depart: string,
     *     ville_arrivee: string,
     *     date_heure_depart: string,
     *     date_heure_arrivee: string,
     *     places_disponibles: int
     * }> Trajets à afficher sur l’accueil.
     */
    public function index(): array
    {
        $pdo = Database::connecter();
        $modeleTrajet = new Trajet();

        return $modeleTrajet->trouverDisponibles($pdo);
    }
}
