USE touche_pas_au_klaxon;

START TRANSACTION;

-- Agences fournies dans l’annexe.
INSERT INTO agence (ville) VALUES
    ('Paris'), ('Lyon'), ('Marseille'), ('Toulouse'),
    ('Nice'), ('Nantes'), ('Strasbourg'), ('Montpellier'),
    ('Bordeaux'), ('Lille'), ('Rennes'), ('Reims');

-- Comptes de démonstration pour tester les deux rôles.
SET @hash_demo = '$2y$12$4Umg0rCJwMswRw/l.SwHvuQV01coP0eWmGzd61QH2RvAOMANUBGC.';

INSERT INTO utilisateur (nom, prenom, email, telephone, role, mot_de_passe_hash)
VALUES
    ('Démo', 'Employé', 'employe@example.test', '0600000001', 'employe', @hash_demo),
    ('Démo', 'Admin', 'admin@example.test', '0600000002', 'admin', @hash_demo);

-- Le marqueur ! indique que la fiche n’a pas de mot de passe de connexion.
INSERT INTO utilisateur (nom, prenom, telephone, email, mot_de_passe_hash)
VALUES
    ('Martin', 'Alexandre', '0612345678', 'alexandre.martin@email.fr', '!'),
    ('Dubois', 'Sophie', '0698765432', 'sophie.dubois@email.fr', '!'),
    ('Bernard', 'Julien', '0622446688', 'julien.bernard@email.fr', '!'),
    ('Moreau', 'Camille', '0611223344', 'camille.moreau@email.fr', '!'),
    ('Lefèvre', 'Lucie', '0777889900', 'lucie.lefevre@email.fr', '!'),
    ('Leroy', 'Thomas', '0655443322', 'thomas.leroy@email.fr', '!'),
    ('Roux', 'Chloé', '0633221199', 'chloe.roux@email.fr', '!'),
    ('Petit', 'Maxime', '0766778899', 'maxime.petit@email.fr', '!'),
    ('Garnier', 'Laura', '0688776655', 'laura.garnier@email.fr', '!'),
    ('Dupuis', 'Antoine', '0744556677', 'antoine.dupuis@email.fr', '!'),
    ('Lefebvre', 'Emma', '0699887766', 'emma.lefebvre@email.fr', '!'),
    ('Fontaine', 'Louis', '0655667788', 'louis.fontaine@email.fr', '!'),
    ('Chevalier', 'Clara', '0788990011', 'clara.chevalier@email.fr', '!'),
    ('Robin', 'Nicolas', '0644332211', 'nicolas.robin@email.fr', '!'),
    ('Gauthier', 'Marine', '0677889922', 'marine.gauthier@email.fr', '!'),
    ('Fournier', 'Pierre', '0722334455', 'pierre.fournier@email.fr', '!'),
    ('Girard', 'Sarah', '0688665544', 'sarah.girard@email.fr', '!'),
    ('Lambert', 'Hugo', '0611223366', 'hugo.lambert@email.fr', '!'),
    ('Masson', 'Julie', '0733445566', 'julie.masson@email.fr', '!'),
    ('Henry', 'Arthur', '0666554433', 'arthur.henry@email.fr', '!');

-- Les dates sont calculées à l’import pour obtenir deux trajets visibles,
-- un trajet complet et un trajet déjà passé.
INSERT INTO trajet (
    date_heure_depart, date_heure_arrivee,
    places_totales, places_disponibles,
    id_utilisateur, id_agence_depart, id_agence_arrivee
)
SELECT
    DATE_ADD(NOW(), INTERVAL essai.jours DAY),
    DATE_ADD(DATE_ADD(NOW(), INTERVAL essai.jours DAY), INTERVAL 3 HOUR),
    4, essai.places_disponibles,
    u.id_utilisateur, depart.id_agence, arrivee.id_agence
FROM (
    SELECT 'Bordeaux' AS ville_depart, 'Toulouse' AS ville_arrivee,
           2 AS jours, 3 AS places_disponibles, 'employe@example.test' AS email
    UNION ALL SELECT 'Paris', 'Lyon', 4, 2, 'alexandre.martin@email.fr'
    UNION ALL SELECT 'Nantes', 'Rennes', 3, 0, 'employe@example.test'
    UNION ALL SELECT 'Lille', 'Reims', -2, 2, 'employe@example.test'
) AS essai
JOIN utilisateur AS u ON u.email = essai.email
JOIN agence AS depart ON depart.ville = essai.ville_depart
JOIN agence AS arrivee ON arrivee.ville = essai.ville_arrivee;

COMMIT;