<?php

/**
 * Centralise la connexion à la base MySQL du projet.
 */
class Database
{
    /**
     * Ouvre la connexion PDO utilisée par les modèles.
     *
     * @return PDO Connexion à la base touche_pas_au_klaxon.
     * @throws RuntimeException Si le mot de passe MySQL est absent.
     * @throws PDOException Si la connexion MySQL échoue.
     */
    public static function connecter(): PDO
    {
        $motDePasse = getenv('KLAXON_DB_PASSWORD');

        if ($motDePasse === false) {
            throw new RuntimeException('Mot de passe MySQL absent du terminal.');
        }

        return new PDO(
            'mysql:host=127.0.0.1;port=3306;dbname=touche_pas_au_klaxon;charset=utf8mb4',
            'root',
            $motDePasse
        );
    }
}