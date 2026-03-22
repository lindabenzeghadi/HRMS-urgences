# Étape 2 — Authentification & Gestion des sessions

## Concept

L'authentification permet de savoir qui est connecté et quel rôle il a.
PHP utilise les **sessions** pour mémoriser cette info entre les pages.

---

## Étape par étape — Comment on a construit ça

### 1. Démarrer la session (tout en haut du fichier)

```php
<?php
session_start(); // OBLIGATOIRE, doit être la première ligne
```

---

### 2. Définir les utilisateurs et leurs rôles

```php
// Tableau associatif : identifiant => infos
$users = [
    'medecin'      => ['password' => 'med2025',   'label' => 'Médecin Urgentiste'],
    'infirmier'    => ['password' => 'inf2025',   'label' => 'Infirmier / Soignant'],
    'admin'        => ['password' => 'admin123',  'label' => 'Administrateur Hôpital'],
    'directeur'    => ['password' => 'dir2025',   'label' => 'Directeur Général'],
    'technicien'   => ['password' => 'tech2025',  'label' => 'Technicien Biomédical'],
    'coordinateur' => ['password' => 'coord2025', 'label' => 'Coordinateur Inter-Hôp.'],
    'regional'     => ['password' => 'reg2025',   'label' => 'Admin. Régionale'],
    'source'       => ['password' => 'src2025',   'label' => 'Admin. Hôp. Source'],
];
```

> ⚠️ En production réelle, les mots de passe seraient hashés avec `password_hash()` et stockés en BDD. Ici on les garde en clair pour simplifier la démo.

---

### 3. Traiter le formulaire de connexion

```php
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id  = trim($_POST['identifiant'] ?? '');
    $mdp = $_POST['motdepasse'] ?? '';

    // Vérification en cascade
    if (empty($id) || empty($mdp)) {
        $error = 'Veuillez remplir tous les champs.';
    } elseif (!isset($users[$id])) {
        $error = 'Identifiant incorrect.';
    } elseif ($users[$id]['password'] !== $mdp) {
        $error = 'Mot de passe incorrect.';
    } else {
        // Connexion réussie → on stocke en session
        $_SESSION['user']   = $id;
        $_SESSION['label']  = $users[$id]['label'];
        header('Location: index.php'); // Redirection
        exit;
    }
}
```

---

### 4. Déconnexion

```php
if (isset($_GET['logout'])) {
    session_destroy();           // Efface toutes les données de session
    header('Location: index.php');
    exit;
}
```

L'utilisateur clique sur le bouton déconnexion → URL `?logout=1` → session détruite.

---

### 5. Vérifier si quelqu'un est connecté

```php
$logged_in = isset($_SESSION['user']);
```

Cette variable booléenne est utilisée partout pour décider quoi afficher :

```php
<?php if (!$logged_in): ?>
    <!-- Afficher l'écran de connexion -->
<?php else: ?>
    <!-- Afficher l'application -->
<?php endif; ?>
```

---

## Schéma du flux d'authentification

```
[Utilisateur] → POST formulaire
      ↓
[PHP] vérifie identifiant + mot de passe dans $users
      ↓
  Correct ?  → OUI → $_SESSION['user'] = rôle → redirect
             → NON → $error = message → réafficher formulaire
```

---

## Points clés pour l'oral

- **`session_start()`** doit être appelé avant tout output HTML
- **`$_SESSION`** est un tableau superglobal persistant entre les requêtes
- **`$_SERVER['REQUEST_METHOD'] === 'POST'`** = on vérifie que c'est bien une soumission de formulaire
- **`header('Location: ...')`** + `exit` = redirection PHP propre (le exit est obligatoire)
- **`session_destroy()`** = efface complètement la session côté serveur
- **8 rôles différents** = chaque rôle verra un menu et des données différentes (voir étape 4)
