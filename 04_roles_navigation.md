# Étape 4 — Système de rôles & Navigation dynamique (JavaScript)

## Concept

Chaque rôle voit un menu différent, un tableau de bord différent, et des actions différentes.
On gère ça en JavaScript avec un objet `ROLES` qui centralise toute la configuration.

---

## Étape par étape — Construction du système

### 1. L'objet ROLES — La configuration centrale

```javascript
const ROLES = {

  // Chaque clé = un identifiant de rôle
  medecin: {
    icon: '👨‍⚕️',
    name: 'Dr. Martin Sophie',
    label: 'Médecin Urgentiste',
    topbarAction: '+ Créer dossier patient',  // Bouton en haut à droite
    nav: [
      { id: 'dashboard',   icon: '📊', label: 'Tableau de bord' },
      { id: 'patients',    icon: '🧑‍🤝‍🧑', label: 'Mes patients',    badge: 4 },
      { id: 'lits',        icon: '🛏️', label: 'Lits disponibles' },
      { id: 'equipements', icon: '💉', label: 'Équipements' },
      { id: 'transferts',  icon: '🔄', label: 'Transferts',       badge: 1 },
      { id: 'alertes',     icon: '🚨', label: 'Alertes',          badge: 2 },
    ]
  },

  technicien: {
    icon: '🔧',
    name: 'Diallo Moussa',
    label: 'Technicien Biomédical',
    topbarAction: '+ Signaler intervention',
    nav: [
      { id: 'dashboard',   icon: '📊', label: 'Tableau de bord' },
      { id: 'equipements', icon: '💉', label: 'Tous les équipements' },
      { id: 'pannes',      icon: '🔴', label: 'Pannes signalées',      badge: 3 },
      { id: 'maintenance', icon: '🔧', label: 'Maintenance' },
      { id: 'historique',  icon: '📋', label: 'Historique interventions' },
    ]
  },

  // ... 6 autres rôles définis de la même façon
};
```

> Le médecin n'a pas accès à "Pannes" ni "Maintenance" — ce sont des pages technicien.
> Le technicien n'a pas accès aux "Dossiers patients" — c'est réservé au médecin.

---

### 2. Le rôle courant vient de PHP

```javascript
// PHP injecte le rôle directement dans le JS
const currentRole = <?php echo json_encode($role); ?>;
// Exemple : currentRole = "medecin"
```

C'est le pont entre PHP (authentification) et JavaScript (interface).

---

### 3. Construction dynamique du menu au chargement

```javascript
document.addEventListener('DOMContentLoaded', () => {
    const r = ROLES[currentRole];  // On récupère la config du rôle actif

    // On met l'icône du rôle dans la sidebar
    document.getElementById('sb-role-icon').textContent = r.icon;

    // On met à jour le bouton d'action principal
    document.getElementById('topbar-action-btn').textContent = r.topbarAction;

    // On génère les items de menu dynamiquement
    const nav = document.getElementById('sidebar-nav');
    nav.innerHTML = r.nav.map(item => `
        <div class="sb-item" onclick="navigateTo('${item.id}')" id="nav-${item.id}">
            <span class="sb-icon">${item.icon}</span>
            ${item.label}
            ${item.badge ? `<span class="sb-badge">${item.badge}</span>` : ''}
        </div>
    `).join('');

    // On affiche la première page du menu par défaut
    navigateTo(r.nav[0].id);
});
```

---

### 4. La navigation entre pages

```javascript
function navigateTo(pageId) {
    // 1. Retirer la classe "active" de tous les items
    document.querySelectorAll('.sb-item').forEach(i => i.classList.remove('active'));

    // 2. Mettre "active" sur l'item cliqué
    const navEl = document.getElementById('nav-' + pageId);
    if (navEl) navEl.classList.add('active');

    // 3. Trouver le bon renderer de page
    // On cherche d'abord une version spécifique au rôle : "medecin_dashboard"
    // Puis une version générique : "_dashboard"
    const fn = PAGE_RENDERERS[currentRole + '_' + pageId]
            || PAGE_RENDERERS['_' + pageId]
            || null;

    const content = document.getElementById('main-content');

    if (fn) {
        content.innerHTML = fn();  // fn() retourne du HTML sous forme de string
    } else {
        content.innerHTML = renderComingSoon(pageId);  // Page pas encore développée
    }
}
```

---

### 5. Le système PAGE_RENDERERS

```javascript
const PAGE_RENDERERS = {

    // Page dashboard spécifique au médecin
    'medecin_dashboard': () => `
        <div class="page-header">
            <h3>📊 Tableau de bord — Médecin</h3>
        </div>
        <!-- KPIs, alertes, tableau patients... -->
    `,

    // Page patients partagée par plusieurs rôles
    '_patients': () => `
        <div class="page-header">
            <h3>Gestion des patients</h3>
        </div>
        ${renderPatientsTable()}
    `,

    // Page équipements spécifique au technicien
    'technicien_equipements': () => `
        ${renderEquipTable(true)}  // true = afficher le bouton "Statut"
    `,
};
```

> La convention `_pageId` (avec underscore) = page commune à plusieurs rôles.
> La convention `roleId_pageId` = page spécifique à un rôle.

---

## Schéma du système de navigation

```
[PHP] → currentRole = "medecin"
           ↓
[JS] ROLES["medecin"].nav → génère les items du menu
           ↓
[Clic sur item] → navigateTo("patients")
           ↓
Cherche PAGE_RENDERERS["medecin_patients"]  → trouvé ? → affiche
                                            → pas trouvé ?
Cherche PAGE_RENDERERS["_patients"]         → trouvé ? → affiche
                                            → pas trouvé ? → "En développement"
```

---

## Points clés pour l'oral

- **Objet ROLES** = Single source of truth pour toute la configuration de l'interface par rôle
- **`json_encode($role)`** = le seul endroit où PHP parle à JavaScript (pont PHP→JS)
- **`innerHTML = fn()`** = on remplace le contenu de la page sans recharger (SPA — Single Page App)
- **Convention `role_page` / `_page`** = permet des pages communes et des pages spécifiques au rôle
- **`badge`** = compteur visuel sur les items du menu (notifications)
- Toute la navigation est côté client → pas de rechargement de page → expérience fluide
