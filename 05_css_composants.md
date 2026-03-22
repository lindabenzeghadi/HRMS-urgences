# Étape 5 — CSS : Variables, composants réutilisables & mise en page

## Concept

Plutôt que d'écrire du CSS spécifique pour chaque élément, on construit un mini système de design :
des variables de couleurs + des classes utilitaires réutilisables partout.

---

## 1. Les variables CSS — La palette de couleurs

```css
:root {
    /* Couleurs principales */
    --blue: #1565c0;
    --blue-dark: #0d47a1;
    --blue-light: #e3f2fd;   /* Fond bleu clair pour chips/badges */

    --green: #43a047;
    --green-light: #e8f5e9;

    --orange: #fb8c00;
    --orange-light: #fff3e0;

    --red: #e53935;
    --red-light: #ffebee;

    /* Couleurs neutres */
    --bg: #f4f6f9;           /* Fond général de la page */
    --white: #fff;
    --border: #e5e9f0;       /* Bordures subtiles */
    --text: #1a2236;         /* Texte principal */
    --text3: #64748b;        /* Texte secondaire */
    --text4: #8a94a6;        /* Texte très léger (labels, dates) */

    /* Largeur de la sidebar */
    --sidebar-w: 255px;
}
```

> Avantage : si on veut changer le bleu de toute l'appli, on modifie une seule ligne.

---

## 2. Les classes utilitaires — Flexbox

```css
/* Au lieu d'écrire display:flex partout, on a des classes */
.flex          { display: flex; }
.flex-col      { flex-direction: column; }
.items-center  { align-items: center; }
.justify-between { justify-content: space-between; }

/* Espacements */
.gap4  { gap: 4px; }
.gap8  { gap: 8px; }
.gap12 { gap: 12px; }
.gap16 { gap: 16px; }
```

**Utilisation en HTML :**
```html
<!-- Avant : -->
<div style="display:flex; align-items:center; gap:8px;">

<!-- Après avec nos classes : -->
<div class="flex items-center gap8">
```

---

## 3. Les CHIPS — Badges de statut colorés

```css
.chip {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 3px 9px;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 600;
    white-space: nowrap;
}

/* Variantes de couleur */
.chip-green  { background: var(--green-light);  color: var(--green-dark); }
.chip-red    { background: var(--red-light);    color: var(--red-dark); }
.chip-orange { background: var(--orange-light); color: var(--orange); }
.chip-blue   { background: var(--blue-light);   color: var(--blue); }
.chip-grey   { background: #f3f4f6; color: var(--text3); border: 1px solid var(--border); }
```

**Utilisation :**
```html
<span class="chip chip-green">Disponible</span>
<span class="chip chip-red">Panne</span>
<span class="chip chip-orange">Maintenance</span>
```

---

## 4. Les BOUTONS

```css
.btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 9px 18px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    border: none;
    transition: opacity .15s;
}
.btn:hover { opacity: .88; }

/* Tailles */
.btn-sm { padding: 5px 12px; font-size: 12px; }
.btn-xs { padding: 3px 9px;  font-size: 11px; }

/* Couleurs */
.btn-blue        { background: var(--blue);   color: #fff; }
.btn-green       { background: var(--green);  color: #fff; }
.btn-outline     { background: var(--white);  color: var(--text3); border: 1px solid var(--border); }
.btn-green-light { background: var(--green-light); color: var(--green-dark); border: 1px solid #c8e6c9; }
.btn-red-light   { background: var(--red-light);   color: var(--red-dark);   border: 1px solid #ffcdd2; }
```

---

## 5. La mise en page générale — Sidebar + Contenu

```
┌──────────────────────────────────────────────────┐
│  SIDEBAR (255px fixe)  │  MAIN AREA (le reste)   │
│  position: fixed       │  margin-left: 255px     │
│                        │  ┌──────────────────┐   │
│  Logo                  │  │  TOPBAR (sticky) │   │
│  Badge rôle            │  └──────────────────┘   │
│  Navigation            │  ┌──────────────────┐   │
│  ...                   │  │  CONTENT         │   │
│  Footer utilisateur    │  │  (les pages)     │   │
└────────────────────────│  └──────────────────┘   │
                         └──────────────────────────┘
```

```css
/* Sidebar : position fixe à gauche */
.sidebar {
    width: var(--sidebar-w);
    min-height: 100vh;
    background: linear-gradient(180deg, #1565c0, #0d47a1);
    position: fixed;
    top: 0; bottom: 0; left: 0;
    z-index: 100;
}

/* Zone principale : décalée de la largeur de la sidebar */
.main-area {
    margin-left: var(--sidebar-w);
    flex: 1;
    display: flex;
    flex-direction: column;
    min-height: 100vh;
}

/* Topbar : reste visible quand on scroll */
.topbar {
    position: sticky;
    top: 0;
    z-index: 50;
    background: var(--white);
    border-bottom: 1px solid var(--border);
}
```

---

## 6. Les CARDS — Conteneurs de contenu

```css
.card {
    background: var(--white);
    border-radius: 12px;
    border: 1px solid var(--border);
    padding: 20px;
}

/* KPI Cards : carte avec icône et grande valeur */
.kpi-card { ... }
.kpi-value { font-size: 26px; font-weight: 700; }
.kpi-icon  { width: 44px; height: 44px; border-radius: 10px; }
```

---

## Points clés pour l'oral

- **Variables CSS** (`--blue`, `--red`...) = cohérence visuelle + modification facile
- **Classes utilitaires** = on compose des classes plutôt que d'écrire du CSS inline (inspiré de Tailwind)
- **`position: fixed`** sur la sidebar = elle reste visible pendant le scroll
- **`position: sticky; top:0`** sur la topbar = elle se colle en haut quand on scroll
- **`margin-left: var(--sidebar-w)`** sur .main-area = le contenu ne passe pas sous la sidebar
- **`transition: opacity .15s`** sur les boutons = micro-animation au hover pour un rendu pro
- **`border-radius`** arrondi sur toutes les cartes = design moderne et épuré
