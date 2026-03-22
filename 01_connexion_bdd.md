# Étape 1 — Connexion à la base de données (PHP + PDO)

## Concept : Pourquoi PDO ?

PDO (PHP Data Objects) est la façon moderne et sécurisée de connecter PHP à MySQL.
Il protège contre les injections SQL et gère les erreurs proprement.

---

## Le code — Version simplifiée (point de départ)

```php
<?php
// On crée une fonction réutilisable pour obtenir la connexion
function connectBD() {
    $host     = "localhost";
    $user     = "root";
    $password = "root";
    $bdname   = "hrms_urgence";

    // On essaie de se connecter, et si ça échoue on affiche l'erreur
    try {
        $bdd = new PDO(
            'mysql:host=' . $host . ';dbname=' . $bdname . ';charset=utf8',
            $user,
            $password
        );
        // Active les erreurs PDO pour qu'on puisse les voir
        $bdd->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        return $bdd;

    } catch (Exception $e) {
        die('Erreur connexion BDD : ' . $e->getMessage());
    }
}
```

---

## Comment on l'utilise ensuite

```php
// Dès qu'on a besoin de la BDD, on appelle la fonction
$bdd = connectBD();

// On prépare une requête (JAMAIS de concaténation directe = danger injection SQL)
$q = $bdd->prepare('SELECT * FROM PATIENT WHERE priorite = :p');

// On lie les paramètres proprement
$q->execute([':p' => 1]);

// On récupère les résultats sous forme de tableau associatif
$patients = $q->fetchAll(PDO::FETCH_ASSOC);
```

---

## Ce qu'on a ajouté dans HRMS Urgence

Dans notre application, on appelle `connectBD()` uniquement si l'utilisateur est connecté :

```php
if ($logged_in) {
    $bdd = connectBD();
    // ... toutes les requêtes ici
}
```

Ça évite d'ouvrir une connexion BDD inutilement si personne n'est connecté.

---

## Points clés à retenir pour l'oral

- **PDO** = couche d'abstraction, fonctionne avec MySQL, PostgreSQL, SQLite, etc.
- **`prepare()` + `execute()`** = protection contre les injections SQL
- **`charset=utf8`** = indispensable pour les accents français
- **`try/catch`** = si la BDD est éteinte, l'app affiche un message clair au lieu de crasher silencieusement
- **`ATTR_ERRMODE_EXCEPTION`** = transforme les erreurs SQL en exceptions PHP capturables
