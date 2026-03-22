# Étape 6 — Modales, Toasts & Interactions JavaScript

## Concept

Les modales sont des fenêtres superposées qui s'ouvrent sans recharger la page.
Les toasts sont des notifications temporaires en bas de l'écran.

---

## 1. La structure HTML de la modale (un seul élément réutilisable)

```html
<!-- Une seule modale dans tout le HTML, réutilisée pour tous les cas -->
<div class="modal-overlay" id="modal">
    <div class="modal modal-md" id="modal-box" style="position:relative;">
        <span class="modal-close" onclick="closeModal()">✕</span>
        <h3 id="modal-title">—</h3>
        <div id="modal-body"></div>
        <div class="modal-actions" id="modal-actions"></div>
    </div>
</div>
```

---

## 2. Le CSS de la modale

```css
/* L'overlay : fond sombre semi-transparent qui couvre tout l'écran */
.modal-overlay {
    display: none;               /* Cachée par défaut */
    position: fixed;
    inset: 0;                    /* top:0; right:0; bottom:0; left:0 */
    background: rgba(0,0,0,.35);
    z-index: 200;
    align-items: center;
    justify-content: center;
}

/* Quand on ajoute la classe "show", elle devient visible */
.modal-overlay.show {
    display: flex;
}

/* La boîte blanche au centre */
.modal {
    background: #fff;
    border-radius: 16px;
    padding: 28px;
    max-width: 90vw;
    box-shadow: 0 20px 60px rgba(0,0,0,.15);
}

/* Tailles disponibles */
.modal-sm { width: 400px; }
.modal-md { width: 520px; }
.modal-lg { width: 640px; }
```

---

## 3. Les fonctions JavaScript d'ouverture/fermeture

```javascript
// Ouvrir une modale avec un titre, un contenu HTML, et des boutons
function openModal(title, bodyHtml, actions = '') {
    document.getElementById('modal-title').innerHTML   = title;
    document.getElementById('modal-body').innerHTML    = bodyHtml;
    document.getElementById('modal-actions').innerHTML = actions;
    document.getElementById('modal').classList.add('show');
}

// Fermer la modale
function closeModal() {
    document.getElementById('modal').classList.remove('show');
}
```

---

## 4. Exemples d'utilisation concrète

### Ouvrir le dossier d'un patient

```javascript
function openPatientFile(patientId) {
    // On retrouve le patient dans les données
    const p = PATIENTS.find(x => x.id === patientId);
    if (!p) return;

    openModal(
        `🧑‍⚕️ Dossier — ${p.nom}`,

        // Le body : informations du patient
        `<div class="grid2">
            <div class="form-group">
                <label class="form-label">Âge</label>
                <div class="form-control">${p.age} ans</div>
            </div>
            <div class="form-group">
                <label class="form-label">Priorité</label>
                <div><span class="priority-badge p${p.priorite}">P${p.priorite}</span></div>
            </div>
            <div class="form-group">
                <label class="form-label">Service</label>
                <div class="form-control">${p.service}</div>
            </div>
            <div class="form-group">
                <label class="form-label">Lit</label>
                <div class="form-control">${p.lit}</div>
            </div>
        </div>
        <div class="form-group">
            <label class="form-label">État de santé</label>
            <div class="form-control">${p.etat}</div>
        </div>`,

        // Les boutons en bas
        `<button class="btn btn-outline" onclick="closeModal()">Fermer</button>
         <button class="btn btn-blue" onclick="toast('Dossier mis à jour ✓')">Sauvegarder</button>`
    );
}
```

---

## 5. Le système de Toast (notifications)

### HTML
```html
<div class="toast" id="toast"></div>
```

### CSS
```css
.toast {
    position: fixed;
    bottom: 22px;
    right: 22px;
    background: #1a2236;
    color: #fff;
    padding: 12px 18px;
    border-radius: 10px;
    font-size: 13px;
    /* Cachée par défaut : décalée en bas et invisible */
    transform: translateY(60px);
    opacity: 0;
    transition: all .3s ease;
    z-index: 400;
    border-left: 4px solid var(--green);  /* Accent coloré à gauche */
}

/* Quand on ajoute "show" : remonte et devient visible */
.toast.show {
    transform: translateY(0);
    opacity: 1;
}

/* Variantes : erreur et avertissement */
.toast.err  { border-left-color: var(--red); }
.toast.warn { border-left-color: var(--orange); }
```

### JavaScript
```javascript
let toastTimer = null;

function toast(msg, type = 'ok') {
    const t = document.getElementById('toast');
    t.textContent = msg;
    t.className = 'toast show' + (type !== 'ok' ? ' ' + type : '');

    // Si un toast est déjà visible, on annule son timer
    if (toastTimer) clearTimeout(toastTimer);

    // Disparaît automatiquement après 3 secondes
    toastTimer = setTimeout(() => {
        t.classList.remove('show');
    }, 3000);
}
```

**Utilisation :**
```javascript
toast('Patient enregistré avec succès');        // Toast vert (défaut)
toast('Erreur de connexion', 'err');            // Toast rouge
toast('Attention : lit déjà occupé', 'warn');   // Toast orange
```

---

## 6. Fermeture de la modale en cliquant sur l'overlay

```javascript
// Si on clique sur le fond sombre (pas sur la boîte blanche), on ferme
document.getElementById('modal').addEventListener('click', e => {
    if (e.target === document.getElementById('modal')) {
        closeModal();
    }
});
```

---

## Points clés pour l'oral

- **Une seule modale** réutilisée pour tous les cas → on change juste le titre + contenu
- **`classList.add('show')`** vs **`classList.remove('show')`** = toggle de visibilité sans JS complexe
- **`position: fixed; inset: 0`** = couvre tout l'écran peu importe le scroll
- **`z-index: 200`** sur la modale > `z-index: 100` sur la sidebar = la modale passe dessus
- **`transition: all .3s ease`** sur le toast = animation fluide d'apparition/disparition
- **`transform: translateY(60px)`** = le toast "monte" depuis le bas quand il apparaît
- **`setTimeout`** = disparition automatique après 3 secondes
