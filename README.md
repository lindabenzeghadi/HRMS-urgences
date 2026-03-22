# 🏥 HRMS Urgence — Système de Gestion des Ressources Hospitalières

> **Projet Business Analyst · Projet Fil Rouge Master 1 MS2I · IAE Lyon 2025-2026**  
> Conception et développement complet d'un SI de gestion des urgences hospitalières.

---

## 🎯 Contexte & Problématique

Le service des urgences hospitalières fait face à des défis logistiques critiques : saturation des lits, pannes d'équipements non anticipées, transferts inter-hôpitaux non coordonnés. 

**Problématique :** Comment concevoir un SI modulaire pour optimiser en temps réel la gestion des ressources d'un service d'urgences ?

**Mon rôle :** Chef de projet AMOA — coordination d'une équipe de 5 personnes, responsable de la modélisation fonctionnelle, conception SI et pilotage des livrables.

---

## 🏗️ Architecture du système

```
HRMS-urgences/
│
├── index.php              → Application web complète (login + dashboard multi-rôles)
├── interface.php          → Interfaces HTML/CSS complémentaires
├── maquettes.pdf          → Maquettes Figma des 4 interfaces
├── conception_SI.pdf      → Rapport complet : règles de gestion, UML, BPMN, modèle relationnel
└── base_donnees_SQL.pdf   → Script SQL complet (13 tables, données de test)
```

---

## 👥 8 Profils utilisateurs

| Identifiant | Rôle | Accès |
|-------------|------|-------|
| `medecin` | Médecin Urgentiste | Dossiers patients, demande lits/équipements |
| `infirmier` | Infirmier / Soignant | Suivi patients, archivage dossiers |
| `admin` | Administrateur Hôpital | Tableau de bord global, alertes, transferts |
| `directeur` | Directeur Général | Statistiques, validation transferts, capacités |
| `technicien` | Technicien Biomédical | Équipements, pannes, maintenance |
| `coordinateur` | Coordinateur Inter-Hôp. | Carte régionale, gestion transferts |
| `regional` | Admin. Régionale | Vue multi-hôpitaux, ressources régionales |
| `source` | Admin. Hôp. Source | Patients sans solution, demandes sortantes |

---

## 📋 4 Modules fonctionnels

### 🛏️ Module Gestion des Lits
- Suivi temps réel de l'état des lits (libre / occupé / réservé / maintenance)
- Attribution par gravité patient (priorité P1 à P5)
- Alertes saturation automatiques
- Mise à jour manuelle en cas de panne capteur IoT

### 💉 Module Gestion des Équipements
- Inventaire complet avec statuts (DISPO / UTILISÉ / PANNE / MAINTENANCE)
- Circuit de diagnostic : signalement → technicien → intervention → remise en service
- Historique des interventions biomédicales
- Alertes automatiques équipements hors service

### 🧑‍⚕️ Module Gestion des Patients
- Création et gestion des dossiers patients (médecin uniquement)
- Évaluation priorité médicale P1 → P5
- Archivage en fin de prise en charge
- Accès différencié par profil métier

### 🔄 Module Coordination Inter-Hôpitaux
- Demandes de transfert avec motif, urgence, ressources nécessaires
- Validation / refus par hôpital receveur
- Carte régionale interactive des capacités
- Reçus électroniques de transfert
- Synchronisation données toutes les 5 minutes

---

## 🔒 Sécurité & Conformité RGPD

- Authentification par session PHP sécurisée
- Droits d'accès stricts par profil métier
- Séparation données médicales / administratives
- Traçabilité complète des actions
- Pseudonymisation des données non vitales
- Conformité RGPD intégrée dès la conception

---

## 🛠️ Stack technique

| Couche | Technologie |
|--------|-------------|
| Back-end | PHP 8.x · Sessions sécurisées |
| Base de données | MySQL (MAMP) · 13 tables |
| Front-end | HTML5 · CSS3 · JavaScript vanilla |
| Modélisation | UML · BPMN · Merise |
| Maquettes | Figma |
| Serveur local | MAMP |

---

## 📐 Modèle relationnel (extrait)

```sql
HOPITAL (IdHopital, nom, adresse, region)
SERVICE (IdService, NomService, CapaciteTotale, LitsDisponibles, EtatService, #IDHopital)
LIT (idLit, numLit, etatLit, #idService)
PATIENT (idPatient, nom, prenom, dateNaissance, priorite, etatSante, #idService, #idLit)
EQUIPEMENT (idEquipement, typeEquipement, localisation, etat, #idService)
PERSONNEL (idPersonnel, nom, prenom, typePersonnel, #idHopital)
DEMANDE_TRANSFERT (idDemande, dateDemande, statutDemande, #idServiceInitie, #idServiceRecoit, #idPatient)
```

*13 tables complètes — voir `base_donnees_SQL.pdf` pour le script complet*

---

## 🚀 Lancer le projet en local

```bash
# Prérequis : MAMP installé
1. Copier le dossier dans /Applications/MAMP/htdocs/hrms/
2. Démarrer MAMP (Apache + MySQL)
3. Importer le script SQL dans phpMyAdmin
4. Accéder à http://localhost:8888/hrms/index.php
```

**Identifiants de test :**
```
medecin    / med2025
admin      / admin123
technicien / tech2025
```

---

## 📊 Livrables AMOA produits

- ✅ 30+ règles de gestion formalisées (acteurs, modules, sécurité)
- ✅ Diagrammes UML : cas d'utilisation (4 modules) + diagramme de classes
- ✅ Processus BPMN : gestion patients, lits, équipements, coordination
- ✅ Modèle relationnel MySQL : 13 tables avec contraintes métiers
- ✅ Maquettes Figma : 4 interfaces (connexion, admin, personnel, coordinateur)
- ✅ Application PHP/MySQL fonctionnelle avec 8 profils utilisateurs

---

## 👩‍💼 Équipe projet : 5 personnes


**Linda Benzeghadi** — Business Analyst  
[Portfolio](https://lindabenzeghadi.github.io) · [LinkedIn](https://www.linkedin.com/in/linda-benzeghadi) · blinda1707@gmail.com
