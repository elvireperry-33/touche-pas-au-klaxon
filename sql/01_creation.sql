-- Crée la base et les trois tables du projet.
CREATE DATABASE IF NOT EXISTS touche_pas_au_klaxon
    CHARACTER SET utf8mb4;

USE touche_pas_au_klaxon;

CREATE TABLE utilisateur (
    id_utilisateur INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    telephone VARCHAR(20) NOT NULL,
    role ENUM('employe', 'admin') NOT NULL DEFAULT 'employe',
    mot_de_passe_hash VARCHAR(255) NOT NULL
);

CREATE TABLE agence (
    id_agence INT AUTO_INCREMENT PRIMARY KEY,
    ville VARCHAR(100) NOT NULL
);

CREATE TABLE trajet (
    id_trajet INT AUTO_INCREMENT PRIMARY KEY,
    date_heure_depart DATETIME NOT NULL,
    date_heure_arrivee DATETIME NOT NULL,
    places_totales INT NOT NULL,
    places_disponibles INT NOT NULL,
    id_utilisateur INT NOT NULL,
    id_agence_depart INT NOT NULL,
    id_agence_arrivee INT NOT NULL,

    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id_utilisateur),
    FOREIGN KEY (id_agence_depart) REFERENCES agence(id_agence),
    FOREIGN KEY (id_agence_arrivee) REFERENCES agence(id_agence),

    CHECK (id_agence_depart <> id_agence_arrivee),
    CHECK (date_heure_arrivee > date_heure_depart),
    CHECK (places_totales > 0),
    CHECK (places_disponibles BETWEEN 0 AND places_totales)
);