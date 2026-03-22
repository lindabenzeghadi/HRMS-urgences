# Étape 3 — Les 4 requêtes SQL vers la base hrms_urgence

## Introduction

Une fois connecté, l'application charge 4 jeux de données depuis la BDD.
Ces données sont injectées en JSON dans le JavaScript pour alimenter l'interface.

---

## Requête 1 — Les PATIENTS

### Objectif
Récupérer les patients avec leur lit, leur service et leur âge calculé automatiquement.

### Tables impliquées
`PATIENT` ← `OCCUPATION_LIT` ← `LIT` ← `SERVICE`

```sql
SELECT
    p.idPatient   AS id,
    -- Initiales : première lettre du prénom + première lettre du nom, en majuscules
    CONCAT(UPPER(SUBSTRING(p.prenom,1,1)), UPPER(SUBSTRING(p.nom,1,1))) AS ip,
    CONCAT(p.nom, " ", p.prenom) AS nom,
    -- Calcul automatique de l'âge à partir de la date de naissance
    TIMESTAMPDIFF(YEAR, p.dateNaissance, CURDATE()) AS age,
    p.priorite,
    p.etatSante   AS etat,
    s.NomService  AS service,
    -- Si pas de lit → afficher "-"
    COALESCE(l.numLit, "-") AS lit,
    DATE_FORMAT(ol.dateDebut, "%d/%m") AS date
FROM PATIENT p
-- Sous-requête corrélée : récupère la dernière occupation du patient
LEFT JOIN OCCUPATION_LIT ol ON ol.idOccupationLit = (
    SELECT idOccupationLit FROM OCCUPATION_LIT
    WHERE idLit IN (SELECT idLit FROM LIT WHERE idService IN (SELECT IdService FROM SERVICE))
    ORDER BY dateDebut DESC LIMIT 1
)
LEFT JOIN LIT l ON l.idLit = ol.idLit
LEFT JOIN SERVICE s ON s.IdService = l.idService
ORDER BY p.priorite ASC  -- P1 (urgence max) en premier
```

### Post-traitement PHP
```php
foreach ($rows_patients as &$row) {
    $row['id']       = (int)$row['id'];
    $row['age']      = (int)$row['age'];
    $row['priorite'] = (int)$row['priorite'];
    // Si aucun service trouvé → afficher "Non affecté"
    if (empty($row['service'])) $row['service'] = 'Non affecté';
    if (empty($row['date']))    $row['date']    = '--/--';
}
```

---

## Requête 2 — Les ÉQUIPEMENTS

### Objectif
Lister tous les équipements avec leur service et leur état traduit.

```sql
SELECT
    e.idEquipement AS id,
    e.typeEquipement AS nom,
    e.typeEquipement AS type,
    s.NomService AS service,
    LOWER(e.etat) AS statut,  -- On passe en minuscules pour faciliter le CSS
    e.localisation AS serie
FROM EQUIPEMENT e
LEFT JOIN SERVICE s ON s.IdService = e.idService
ORDER BY e.typeEquipement ASC
```

### Mapping des états (PHP)
```php
$map = [
    'dispo'       => 'disponible',
    'utilise'     => 'maintenance',
    'panne'       => 'panne',
    'maintenance' => 'maintenance'
];
$row['statut'] = $map[$row['statut']] ?? $row['statut'];
```

---

## Requête 3 — Les TRANSFERTS

### Objectif
Récupérer les demandes de transfert avec les hôpitaux source et destination.

```sql
SELECT
    d.idDemande AS id,
    CONCAT(p.nom, " ", p.prenom) AS patient,
    s1.NomService AS `from`,   -- Service qui envoie
    s2.NomService AS `to`,     -- Service qui reçoit
    -- Urgence déduite de la priorité du patient
    CASE
        WHEN p.priorite IN (1,2) THEN 'urgent'
        WHEN p.priorite = 3      THEN 'medical'
        ELSE                          'planifie'
    END AS urgence,
    p.etatSante AS motif,
    -- Traduction du statut BDD → statut interface
    CASE d.statutDemande
        WHEN 'validee'    THEN 'accepte'
        WHEN 'refusee'    THEN 'refuse'
        WHEN 'En_attente' THEN 'en-attente'
        ELSE 'en-attente'
    END AS statut
FROM DEMANDE_DE_TRANSFERT d
JOIN PATIENT p  ON p.idPatient = d.idPatient
-- Double jointure sur SERVICE : alias différents pour from/to
JOIN SERVICE s1 ON s1.IdService = d.idServiceInitie
JOIN SERVICE s2 ON s2.IdService = d.idServiceRecoit
ORDER BY d.idDemande ASC
```

> **Point important** : La double jointure `JOIN SERVICE s1 / s2` est une technique classique quand une table est référencée deux fois dans la même requête. On utilise des alias différents.

---

## Requête 4 — Les HÔPITAUX (3 requêtes combinées)

### Objectif
Agréger les données de chaque hôpital : lits, équipements, taux d'occupation.

```sql
-- Requête principale : hôpitaux + services
SELECT
    h.IdHopital, h.nom, h.region AS zone,
    s.CapaciteTotale, s.LitsDisponibles,
    s.TauxOccupation, s.EtatService
FROM HOPITAL h
LEFT JOIN SERVICE s ON s.IDHopital = h.IdHopital
ORDER BY h.nom ASC
```

```sql
-- Requête secondaire : équipements par service
SELECT e.idService,
    COUNT(*) AS total,
    SUM(CASE WHEN e.etat = 'DISPO' THEN 1 ELSE 0 END) AS dispos
FROM EQUIPEMENT e
GROUP BY e.idService
```

### Agrégation PHP (regroupement par hôpital)
```php
$hopitaux_grouped = [];
foreach ($rows_hop as $r) {
    $key = $r['IdHopital'];
    if (!isset($hopitaux_grouped[$key])) {
        // Initialisation de l'entrée si elle n'existe pas encore
        $hopitaux_grouped[$key] = [
            'nom'      => $r['nom'],
            'lits'     => ['total' => 0, 'dispos' => 0],
            '_occSum'  => 0,
            '_count'   => 0,
        ];
    }
    // Accumulation des valeurs pour chaque service de l'hôpital
    $hopitaux_grouped[$key]['lits']['total']  += (int)$r['CapaciteTotale'];
    $hopitaux_grouped[$key]['lits']['dispos'] += (int)$r['LitsDisponibles'];
    $hopitaux_grouped[$key]['_occSum']        += (int)$r['TauxOccupation'];
    $hopitaux_grouped[$key]['_count']++;
}

// Calcul du taux moyen et du statut final
foreach ($hopitaux_grouped as $h) {
    $occ = $h['_count'] > 0 ? round($h['_occSum'] / $h['_count']) : 0;
    // Règle métier : critique > tension (>=85%) > normal
    $statut = $occ >= 85 ? 'tension' : 'normal';
    if ($r['EtatService'] === 'SATURE') $statut = 'critique';
}
```

---

## Points clés pour l'oral

- **`LEFT JOIN`** = garde tous les patients même sans lit affecté
- **`COALESCE`** = retourne la première valeur non-nulle (alternative à `IFNULL`)
- **`TIMESTAMPDIFF`** = calcul d'âge exact en années
- **`CASE WHEN`** = équivalent SQL du switch/if → traduit les codes BDD en libellés métier
- **Double alias sur SERVICE** = technique pour joindre la même table deux fois
- **Agrégation PHP** = parfois plus lisible qu'une requête SQL très complexe avec GROUP BY imbriqués
