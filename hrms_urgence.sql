SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS HOPITAL (
    IdHopital SMALLINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    nom VARCHAR(100) NOT NULL UNIQUE,
    NumeroRue VARCHAR(10) NOT NULL,
    Rue VARCHAR(150) NOT NULL,
    CodePostal CHAR(5) NOT NULL,
    Ville VARCHAR(30) NOT NULL,
    region ENUM(
        'Auvergne-Rhône-Alpes',
        'Bourgogne-Franche-Comté',
        'Bretagne',
        'Centre-Val de Loire',
        'Corse',
        'Grand Est',
        'Hauts-de-France',
        'Île-de-France',
        'Normandie',
        'Nouvelle-Aquitaine',
        'Occitanie',
        'Pays de la Loire',
        'Provence-Alpes-Côte d\'Azur'
    ) NOT NULL
);

INSERT INTO HOPITAL (nom, NumeroRue, Rue, CodePostal, Ville, region) VALUES
('Hôpital Édouard Herriot', '5', 'Place d\'Arsonval', '69003', 'Lyon', 'Auvergne-Rhône-Alpes'),
('Hôpital Lariboisière', '2', 'Rue Ambroise Paré', '75010', 'Paris', 'Île-de-France'),
('CHU de Bordeaux - Pellegrin', '1', 'Place Amélie Raba-Léon', '33000', 'Bordeaux', 'Nouvelle-Aquitaine'),
('Hôpital de la Timone', '264', 'Rue Saint-Pierre', '13005', 'Marseille', 'Provence-Alpes-Côte d\'Azur'),
('CHU de Rennes - Pontchaillou', '2', 'Rue Henri Le Guilloux', '35033', 'Rennes', 'Bretagne');

CREATE TABLE IF NOT EXISTS PATIENT (
    idPatient MEDIUMINT UNSIGNED NOT NULL AUTO_INCREMENT,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    dateNaissance DATE NOT NULL CHECK (TIMESTAMPDIFF(YEAR, dateNaissance, CURDATE()) BETWEEN 0 AND 120),
    priorite TINYINT UNSIGNED NOT NULL CHECK (priorite BETWEEN 1 AND 5),
    etatSante VARCHAR(250) NOT NULL,
    PRIMARY KEY (idPatient)
);

INSERT INTO PATIENT (nom, prenom, dateNaissance, priorite, etatSante) VALUES
('Martin', 'Lucas', '1985-03-12', 3, 'Fracture du bras droit, douleurs modérées'),
('Dubois', 'Marie', '1972-07-24', 1, 'Arrêt cardiaque, état critique'),
('Bernard', 'Thomas', '1990-11-05', 4, 'Grippe sévère, fièvre à 40°C'),
('Petit', 'Sophie', '2001-01-30', 2, 'Appendicite aiguë, opération urgente'),
('Leroy', 'Antoine', '1955-09-18', 5, 'Consultation de routine, tension légèrement élevée');

CREATE TABLE IF NOT EXISTS COORDINATEUR_INTER_HOPITAUX (
    idCoordInterHop SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
    nomCIH VARCHAR(30) NOT NULL,
    prenomCIH VARCHAR(30) NOT NULL,
    regionCIH ENUM(
        'Auvergne-Rhône-Alpes',
        'Bourgogne-Franche-Comté',
        'Bretagne',
        'Centre-Val de Loire',
        'Corse',
        'Grand Est',
        'Hauts-de-France',
        'Île-de-France',
        'Normandie',
        'Nouvelle-Aquitaine',
        'Occitanie',
        'Pays de la Loire',
        'Provence-Alpes-Côte d\'Azur'
    ) NOT NULL,
    PRIMARY KEY (idCoordInterHop)
);

INSERT INTO COORDINATEUR_INTER_HOPITAUX (nomCIH, prenomCIH, regionCIH) VALUES
('Dupont', 'Claire', 'Île-de-France'),
('Rousseau', 'Marc', 'Nouvelle-Aquitaine'),
('Faure', 'Lucie', 'Provence-Alpes-Côte d\'Azur'),
('Lambert', 'Julien', 'Hauts-de-France'),
('Girard', 'Nathalie', 'Auvergne-Rhône-Alpes');

CREATE TABLE IF NOT EXISTS PERSONNEL (
    idPersonnel SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
    nom VARCHAR(30) NOT NULL CHECK (LENGTH(nom) >= 2),
    prenom VARCHAR(30) NOT NULL CHECK (LENGTH(prenom) >= 2),
    typePersonnel ENUM(
        'Administrateur',
        'Directeur',
        'Medecin_Urgentiste',
        'Infirmier',
        'Technicien_Biomedical'
    ) NOT NULL,
    idHopital SMALLINT UNSIGNED NOT NULL,
    PRIMARY KEY (idPersonnel),
    FOREIGN KEY (idHopital) REFERENCES HOPITAL(IdHopital)
);

INSERT INTO PERSONNEL (nom, prenom, typePersonnel, idHopital) VALUES
('Leclerc', 'Paul', 'Directeur', 1),
('Morel', 'Julie', 'Medecin_Urgentiste', 1),
('Fontaine', 'Henri', 'Administrateur', 2),
('Chevalier', 'Emma', 'Technicien_Biomedical', 2),
('Roux', 'Pierre', 'Directeur', 3),
('Blanc', 'Camille', 'Infirmier', 3),
('Guerin', 'Sylvie', 'Medecin_Urgentiste', 4),
('Perrin', 'Nicolas', 'Administrateur', 4),
('Mercier', 'Alexis', 'Technicien_Biomedical', 5),
('Colin', 'Laura', 'Directeur', 5);

CREATE TABLE IF NOT EXISTS SERVICE (
    IdService SMALLINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    NomService VARCHAR(100) NOT NULL UNIQUE,
    CapaciteTotale SMALLINT UNSIGNED NOT NULL,
    LitsDisponibles SMALLINT UNSIGNED NOT NULL,
    SeuilSaturation TINYINT NOT NULL CHECK (SeuilSaturation BETWEEN 0 AND 100),
    TauxOccupation TINYINT NOT NULL CHECK (TauxOccupation BETWEEN 0 AND 100),
    EtatService ENUM('NORMAL', 'SATURE') NOT NULL,
    IDHopital SMALLINT UNSIGNED,
    FOREIGN KEY (IDHopital) REFERENCES HOPITAL(IdHopital)
);

INSERT INTO SERVICE (NomService, CapaciteTotale, LitsDisponibles, SeuilSaturation, TauxOccupation, EtatService, IDHopital) VALUES
('Urgences', 50, 12, 85, 76, 'NORMAL', 1),
('Réanimation', 20, 5, 90, 75, 'NORMAL', 1),
('Cardiologie', 30, 10, 80, 67, 'NORMAL', 1),
('Pédiatrie', 35, 15, 80, 57, 'NORMAL', 1),
('Psychiatrie', 30, 5, 80, 83, 'SATURE', 1);

CREATE TABLE IF NOT EXISTS DIRECTEUR_HOPITAL (
    idDirecteurHopital SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
    idPersonnel SMALLINT UNSIGNED NOT NULL,
    PRIMARY KEY (idDirecteurHopital),
    FOREIGN KEY (idPersonnel) REFERENCES PERSONNEL(idPersonnel)
);

INSERT INTO DIRECTEUR_HOPITAL (idPersonnel) VALUES (1), (5), (10);

CREATE TABLE IF NOT EXISTS ADMINISTRATEUR_HOSPITALIER (
    idAdminHosp SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
    idPersonnel SMALLINT UNSIGNED NOT NULL,
    PRIMARY KEY (idAdminHosp),
    FOREIGN KEY (idPersonnel) REFERENCES PERSONNEL(idPersonnel)
);

INSERT INTO ADMINISTRATEUR_HOSPITALIER (idPersonnel) VALUES (3), (8);

CREATE TABLE IF NOT EXISTS MEDECIN_URGENTISTE (
    idMedecinUrg SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
    idPersonnel SMALLINT UNSIGNED NOT NULL,
    PRIMARY KEY (idMedecinUrg),
    FOREIGN KEY (idPersonnel) REFERENCES PERSONNEL(idPersonnel)
);

INSERT INTO MEDECIN_URGENTISTE (idPersonnel) VALUES (2), (7);

CREATE TABLE IF NOT EXISTS TECHNICIEN_BIOMEDICAL (
    idTechBio SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
    idPersonnel SMALLINT UNSIGNED NOT NULL,
    PRIMARY KEY (idTechBio),
    FOREIGN KEY (idPersonnel) REFERENCES PERSONNEL(idPersonnel)
);

INSERT INTO TECHNICIEN_BIOMEDICAL (idPersonnel) VALUES (4), (9);

CREATE TABLE IF NOT EXISTS ALERTE (
    idAlerte SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
    type ENUM('Saturation', 'Panne', 'CapteurInactif') NOT NULL,
    dateCreation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    statut ENUM('ACTIVE', 'TRAITEE') NOT NULL,
    idService SMALLINT UNSIGNED NOT NULL,
    PRIMARY KEY (idAlerte),
    FOREIGN KEY (idService) REFERENCES SERVICE(IdService)
);

INSERT INTO ALERTE (type, dateCreation, statut, idService) VALUES
('Saturation', '2025-03-01 08:30:00', 'TRAITEE', 1),
('Panne', '2025-03-02 14:15:00', 'ACTIVE', 2),
('CapteurInactif', '2025-03-03 09:00:00', 'ACTIVE', 3),
('Saturation', '2025-03-04 17:45:00', 'TRAITEE', 4),
('Panne', '2025-03-05 11:20:00', 'ACTIVE', 5);

CREATE TABLE IF NOT EXISTS EQUIPEMENT (
    idEquipement SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
    typeEquipement VARCHAR(100) NOT NULL,
    localisation VARCHAR(100) NOT NULL,
    etat ENUM('DISPO', 'UTILISE', 'PANNE', 'MAINTENANCE') NOT NULL,
    idService SMALLINT UNSIGNED NOT NULL,
    PRIMARY KEY (idEquipement),
    FOREIGN KEY (idService) REFERENCES SERVICE(IdService)
);

INSERT INTO EQUIPEMENT (typeEquipement, localisation, etat, idService) VALUES
('Défibrillateur', 'Salle de réanimation A', 'DISPO', 1),
('Respirateur', 'Bloc opératoire 2', 'UTILISE', 2),
('Scanner IRM', 'Radiologie - Niveau 1', 'MAINTENANCE', 3),
('Electrocardiogramme', 'Salle de soins B', 'DISPO', 4),
('Couveuse néonatale', 'Pédiatrie - Chambre 3', 'PANNE', 5);

CREATE TABLE IF NOT EXISTS LIT (
    idLit SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
    numLit VARCHAR(20) NOT NULL,
    etatLit ENUM('libre', 'occupe', 'reserve', 'maintenance') NOT NULL,
    idService SMALLINT UNSIGNED NOT NULL,
    PRIMARY KEY (idLit),
    FOREIGN KEY (idService) REFERENCES SERVICE(IdService)
);

INSERT INTO LIT (numLit, etatLit, idService) VALUES
('L-101', 'occupe', 1),
('L-102', 'libre', 1),
('L-201', 'occupe', 2),
('L-202', 'reserve', 2),
('L-301', 'libre', 3),
('L-401', 'maintenance', 4),
('L-501', 'libre', 5);

CREATE TABLE IF NOT EXISTS OCCUPATION_LIT (
    idOccupationLit SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
    dateDebut DATE NOT NULL CHECK (dateDebut <= CURRENT_DATE),
    dateFin DATE NOT NULL CHECK (dateFin > dateDebut),
    etatOccupation ENUM('Occupé', 'Réservé', 'Maintenance') NOT NULL,
    idService SMALLINT UNSIGNED NOT NULL,
    idLit SMALLINT UNSIGNED NOT NULL,
    PRIMARY KEY (idOccupationLit),
    FOREIGN KEY (idService) REFERENCES SERVICE(IdService),
    FOREIGN KEY (idLit) REFERENCES LIT(idLit)
);

INSERT INTO OCCUPATION_LIT (dateDebut, dateFin, etatOccupation, idService, idLit) VALUES
('2025-02-01', '2025-02-10', 'Occupé', 1, 1),
('2025-02-05', '2025-02-15', 'Réservé', 2, 3),
('2025-02-10', '2025-02-20', 'Maintenance', 4, 6),
('2025-02-15', '2025-02-25', 'Occupé', 2, 4),
('2025-02-20', '2025-03-01', 'Réservé', 1, 2);

CREATE TABLE IF NOT EXISTS DEMANDE_DE_TRANSFERT (
    idDemande SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
    dateDemande DATETIME NOT NULL CHECK (dateDemande >= '2000-01-01' AND dateDemande <= CURDATE()),
    statutDemande ENUM('En_attente', 'validee', 'refusee') NOT NULL,
    idServiceInitie SMALLINT UNSIGNED NOT NULL,
    idServiceRecoit SMALLINT UNSIGNED NOT NULL,
    idCoordInterHop SMALLINT UNSIGNED NOT NULL,
    idPatient MEDIUMINT UNSIGNED NOT NULL,
    PRIMARY KEY (idDemande),
    FOREIGN KEY (idServiceInitie) REFERENCES SERVICE(IdService),
    FOREIGN KEY (idServiceRecoit) REFERENCES SERVICE(IdService),
    FOREIGN KEY (idCoordInterHop) REFERENCES COORDINATEUR_INTER_HOPITAUX(idCoordInterHop),
    FOREIGN KEY (idPatient) REFERENCES PATIENT(idPatient)
);

INSERT INTO DEMANDE_DE_TRANSFERT (dateDemande, statutDemande, idServiceInitie, idServiceRecoit, idCoordInterHop, idPatient) VALUES
('2025-02-01 09:00:00', 'validee', 1, 2, 1, 1),
('2025-02-05 14:30:00', 'En_attente', 2, 3, 2, 2),
('2025-02-10 11:00:00', 'refusee', 3, 4, 3, 3),
('2025-02-15 16:00:00', 'En_attente', 4, 5, 4, 4),
('2025-02-20 08:45:00', 'validee', 5, 1, 5, 5);

CREATE TABLE IF NOT EXISTS INTERVENTION (
    idIntervention INT UNSIGNED NOT NULL AUTO_INCREMENT,
    dateDebut DATETIME NOT NULL,
    dateFin DATETIME NOT NULL CHECK (dateFin >= dateDebut),
    diagnostic VARCHAR(1000) NOT NULL,
    actionCorrective VARCHAR(1000) NOT NULL,
    statut ENUM('EN_COURS', 'RESOLUE') NOT NULL,
    idTechBio SMALLINT UNSIGNED NOT NULL,
    idEquipement SMALLINT UNSIGNED NOT NULL,
    PRIMARY KEY (idIntervention),
    FOREIGN KEY (idTechBio) REFERENCES TECHNICIEN_BIOMEDICAL(idTechBio),
    FOREIGN KEY (idEquipement) REFERENCES EQUIPEMENT(idEquipement)
);

INSERT INTO INTERVENTION (dateDebut, dateFin, diagnostic, actionCorrective, statut, idTechBio, idEquipement) VALUES
('2025-02-01 08:00:00', '2025-02-01 10:00:00', 'Panne électrique du défibrillateur', 'Remplacement du fusible principal', 'RESOLUE', 1, 1),
('2025-02-05 09:00:00', '2025-02-05 12:00:00', 'Fuite détectée sur le respirateur', 'Remplacement du circuit respiratoire', 'RESOLUE', 2, 2),
('2025-02-10 14:00:00', '2025-02-11 08:00:00', 'Scanner IRM en surchauffe', 'Nettoyage et remplacement du ventilateur', 'RESOLUE', 1, 3),
('2025-02-15 10:00:00', '2025-02-15 11:30:00', 'Electrocardiogramme mal calibré', 'Recalibration complète de l\'appareil', 'RESOLUE', 2, 4),
('2025-02-20 16:00:00', '2025-02-21 09:00:00', 'Couveuse - alarme température défective', 'Remplacement du capteur de température', 'EN_COURS', 1, 5);

CREATE TABLE IF NOT EXISTS TRAVAIL_SERVICE (
    idTravailService SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
    idPersonnel SMALLINT UNSIGNED NOT NULL,
    idService SMALLINT UNSIGNED NOT NULL,
    PRIMARY KEY (idTravailService),
    FOREIGN KEY (idPersonnel) REFERENCES PERSONNEL(idPersonnel),
    FOREIGN KEY (idService) REFERENCES SERVICE(IdService)
);

INSERT INTO TRAVAIL_SERVICE (idPersonnel, idService) VALUES
(1, 1),
(2, 1),
(3, 2),
(4, 2),
(5, 3),
(7, 4),
(9, 5);

CREATE TABLE IF NOT EXISTS HOPITAL_COORDINATEUR (
    idHC SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
    idHopital SMALLINT UNSIGNED NOT NULL,
    idCoordInterHop SMALLINT UNSIGNED NOT NULL,
    PRIMARY KEY (idHC),
    FOREIGN KEY (idHopital) REFERENCES HOPITAL(IdHopital),
    FOREIGN KEY (idCoordInterHop) REFERENCES COORDINATEUR_INTER_HOPITAUX(idCoordInterHop)
);

INSERT INTO HOPITAL_COORDINATEUR (idHopital, idCoordInterHop) VALUES
(1, 1),
(2, 2),
(3, 3),
(4, 4),
(5, 5);

SET FOREIGN_KEY_CHECKS = 1;
