<?php
session_start();

function connectBD() {
    $host     = "localhost";
    $user     = "root";
    $password = "root";
    $bdname   = "hrms_urgence";
    try {
        $bdd = new PDO(
            'mysql:host=' . $host . ';dbname=' . $bdname . ';charset=utf8',
            $user, $password
        );
        $bdd->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        return $bdd;
    } catch (Exception $e) {
        die('Erreur connexion BDD : ' . $e->getMessage());
    }
}

$users = [
    'medecin'      => ['password'=>'med2025',   'nom'=>'Martin',  'prenom'=>'Sophie', 'label'=>'Médecin Urgentiste'],
    'infirmier'    => ['password'=>'inf2025',   'nom'=>'Leclerc', 'prenom'=>'Emma',   'label'=>'Infirmier / Soignant'],
    'admin'        => ['password'=>'admin123',  'nom'=>'Benali',  'prenom'=>'Karl',   'label'=>'Administrateur Hôpital'],
    'directeur'    => ['password'=>'dir2025',   'nom'=>'Renaud',  'prenom'=>'Pierre', 'label'=>'Directeur Général'],
    'technicien'   => ['password'=>'tech2025',  'nom'=>'Diallo',  'prenom'=>'Moussa', 'label'=>'Technicien Biomédical'],
    'coordinateur' => ['password'=>'coord2025', 'nom'=>'Nguyen',  'prenom'=>'Léa',    'label'=>'Coordinatrice Inter-Hôp.'],
    'regional'     => ['password'=>'reg2025',   'nom'=>'Lambert', 'prenom'=>'Cécile', 'label'=>'Admin. Régionale'],
    'source'       => ['password'=>'src2025',   'nom'=>'Faure',   'prenom'=>'Bruno',  'label'=>'Admin. Hôp. Source'],
];

if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id  = trim($_POST['identifiant'] ?? '');
    $mdp = $_POST['motdepasse'] ?? '';
    if (empty($id) || empty($mdp))            $error = 'Veuillez remplir tous les champs.';
    elseif (!isset($users[$id]))               $error = 'Identifiant incorrect.';
    elseif ($users[$id]['password'] !== $mdp)  $error = 'Mot de passe incorrect.';
    else {
        $_SESSION['user']   = $id;
        $_SESSION['nom']    = $users[$id]['nom'];
        $_SESSION['prenom'] = $users[$id]['prenom'];
        $_SESSION['label']  = $users[$id]['label'];
        header('Location: index.php');
        exit;
    }
}
$logged_in = isset($_SESSION['user']);

$js_patients    = '[]';
$js_equipements = '[]';
$js_transferts  = '[]';
$js_hopitaux    = '[]';

if ($logged_in) {
    $bdd = connectBD();

    $q = $bdd->prepare('
        SELECT
            p.idPatient   AS id,
            CONCAT(UPPER(SUBSTRING(p.prenom,1,1)), UPPER(SUBSTRING(p.nom,1,1))) AS ip,
            CONCAT(p.nom, " ", p.prenom) AS nom,
            TIMESTAMPDIFF(YEAR, p.dateNaissance, CURDATE()) AS age,
            p.priorite,
            p.etatSante   AS etat,
            s.NomService  AS service,
            COALESCE(l.numLit, "-") AS lit,
            DATE_FORMAT(ol.dateDebut, "%d/%m") AS date
        FROM PATIENT p
        LEFT JOIN OCCUPATION_LIT ol ON ol.idOccupationLit = (
            SELECT idOccupationLit FROM OCCUPATION_LIT
            WHERE idLit IN (SELECT idLit FROM LIT WHERE idService IN (SELECT IdService FROM SERVICE))
            ORDER BY dateDebut DESC LIMIT 1
        )
        LEFT JOIN LIT l ON l.idLit = ol.idLit
        LEFT JOIN SERVICE s ON s.IdService = l.idService
        ORDER BY p.priorite ASC
    ');
    $q->execute();
    $rows_patients = $q->fetchAll(PDO::FETCH_ASSOC);
    $q->closeCursor();

    foreach ($rows_patients as &$row) {
        $row['id']       = (int)$row['id'];
        $row['age']      = (int)$row['age'];
        $row['priorite'] = (int)$row['priorite'];
        if (empty($row['service'])) $row['service'] = 'Non affecté';
        if (empty($row['date']))    $row['date']    = '--/--';
    }
    unset($row);
    $js_patients = json_encode($rows_patients, JSON_UNESCAPED_UNICODE);

    $q = $bdd->prepare('
        SELECT
            e.idEquipement AS id,
            e.typeEquipement AS nom,
            e.typeEquipement AS type,
            s.NomService AS service,
            LOWER(e.etat) AS statut,
            e.localisation AS serie
        FROM EQUIPEMENT e
        LEFT JOIN SERVICE s ON s.IdService = e.idService
        ORDER BY e.typeEquipement ASC
    ');
    $q->execute();
    $rows_equip = $q->fetchAll(PDO::FETCH_ASSOC);
    $q->closeCursor();

    foreach ($rows_equip as &$row) {
        $row['id'] = (int)$row['id'];
        $map = ['dispo'=>'disponible','utilise'=>'maintenance','panne'=>'panne','maintenance'=>'maintenance'];
        $row['statut'] = $map[$row['statut']] ?? $row['statut'];
    }
    unset($row);
    $js_equipements = json_encode($rows_equip, JSON_UNESCAPED_UNICODE);

    $q = $bdd->prepare('
        SELECT
            d.idDemande AS id,
            CONCAT(p.nom, " ", p.prenom) AS patient,
            s1.NomService AS `from`,
            s2.NomService AS `to`,
            CASE
                WHEN p.priorite = 1 THEN "urgent"
                WHEN p.priorite = 2 THEN "urgent"
                WHEN p.priorite = 3 THEN "medical"
                ELSE "planifie"
            END AS urgence,
            p.etatSante AS motif,
            CASE d.statutDemande
                WHEN "validee"    THEN "accepte"
                WHEN "refusee"    THEN "refuse"
                WHEN "En_attente" THEN "en-attente"
                ELSE "en-attente"
            END AS statut
        FROM DEMANDE_DE_TRANSFERT d
        JOIN PATIENT p   ON p.idPatient = d.idPatient
        JOIN SERVICE s1  ON s1.IdService = d.idServiceInitie
        JOIN SERVICE s2  ON s2.IdService = d.idServiceRecoit
        ORDER BY d.idDemande ASC
    ');
    $q->execute();
    $rows_transferts = $q->fetchAll(PDO::FETCH_ASSOC);
    $q->closeCursor();

    foreach ($rows_transferts as &$row) {
        $row['id'] = (int)$row['id'];
    }
    unset($row);
    $js_transferts = json_encode($rows_transferts, JSON_UNESCAPED_UNICODE);

    $q = $bdd->prepare('
        SELECT
            h.IdHopital,
            h.nom,
            h.region AS zone,
            s.CapaciteTotale,
            s.LitsDisponibles,
            s.TauxOccupation,
            s.EtatService
        FROM HOPITAL h
        LEFT JOIN SERVICE s ON s.IDHopital = h.IdHopital
        ORDER BY h.nom ASC
    ');
    $q->execute();
    $rows_hop = $q->fetchAll(PDO::FETCH_ASSOC);
    $q->closeCursor();

    $hopitaux_grouped = [];
    foreach ($rows_hop as $r) {
        $key = $r['IdHopital'];
        if (!isset($hopitaux_grouped[$key])) {
            $hopitaux_grouped[$key] = [
                'nom'        => $r['nom'],
                'zone'       => $r['zone'],
                'lits'       => ['total'=>0,'dispos'=>0],
                'equip'      => ['total'=>0,'dispos'=>0],
                'occupation' => 0,
                'statut'     => 'normal',
                '_count'     => 0,
                '_occSum'    => 0,
            ];
        }
        $hopitaux_grouped[$key]['lits']['total']  += (int)$r['CapaciteTotale'];
        $hopitaux_grouped[$key]['lits']['dispos'] += (int)$r['LitsDisponibles'];
        $hopitaux_grouped[$key]['_occSum']        += (int)$r['TauxOccupation'];
        $hopitaux_grouped[$key]['_count']++;
        if ($r['EtatService'] === 'SATURE') {
            $hopitaux_grouped[$key]['statut'] = 'critique';
        }
    }

    $q2 = $bdd->prepare('
        SELECT e.idService, COUNT(*) AS total,
               SUM(CASE WHEN e.etat="DISPO" THEN 1 ELSE 0 END) AS dispos
        FROM EQUIPEMENT e GROUP BY e.idService
    ');
    $q2->execute();
    $equip_by_service = $q2->fetchAll(PDO::FETCH_ASSOC);
    $q2->closeCursor();

    $equip_map = [];
    foreach ($equip_by_service as $es) {
        $equip_map[(int)$es['idService']] = $es;
    }

    $q3 = $bdd->prepare('SELECT IdService, IDHopital FROM SERVICE');
    $q3->execute();
    $services_list = $q3->fetchAll(PDO::FETCH_ASSOC);
    $q3->closeCursor();

    foreach ($services_list as $svc) {
        $hid = (int)$svc['IDHopital'];
        $sid = (int)$svc['IdService'];
        if (isset($hopitaux_grouped[$hid]) && isset($equip_map[$sid])) {
            $hopitaux_grouped[$hid]['equip']['total']  += (int)$equip_map[$sid]['total'];
            $hopitaux_grouped[$hid]['equip']['dispos'] += (int)$equip_map[$sid]['dispos'];
        }
    }

    $hopitaux_js = [];
    foreach ($hopitaux_grouped as $h) {
        $occ = $h['_count'] > 0 ? round($h['_occSum'] / $h['_count']) : 0;
        if ($h['statut'] !== 'critique') {
            $h['statut'] = $occ >= 85 ? 'tension' : 'normal';
        }
        $hopitaux_js[] = [
            'nom'        => $h['nom'],
            'zone'       => $h['zone'],
            'lits'       => $h['lits'],
            'equip'      => $h['equip']['total'] > 0 ? $h['equip'] : ['total'=>1,'dispos'=>1],
            'occupation' => $occ,
            'statut'     => $h['statut'],
        ];
    }
    $js_hopitaux = json_encode($hopitaux_js, JSON_UNESCAPED_UNICODE);
}
?>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>HRMS — Gestion Hospitalière</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
*{margin:0;padding:0;box-sizing:border-box;}
:root{
  --blue:#1565c0;--blue-dark:#0d47a1;--blue-light:#e3f2fd;--blue-mid:#42a5f5;
  --green:#43a047;--green-light:#e8f5e9;--green-dark:#2e7d32;
  --orange:#fb8c00;--orange-light:#fff3e0;
  --red:#e53935;--red-light:#ffebee;--red-dark:#c62828;
  --yellow:#fbc02d;--yellow-light:#fff8e1;
  --purple:#7b1fa2;--purple-light:#f3e5f5;
  --teal:#00796b;--teal-light:#e0f2f1;
  --bg:#f4f6f9;--white:#fff;
  --border:#e5e9f0;--border2:#d0d7e2;
  --text:#1a2236;--text2:#374151;--text3:#64748b;--text4:#8a94a6;
  --sidebar-w:255px;
}
body{font-family:'Inter',sans-serif;background:var(--bg);color:var(--text);font-size:14px;line-height:1.5;}
input,select,button,textarea{font-family:'Inter',sans-serif;}
a{text-decoration:none;color:inherit;}
.hidden{display:none!important;}
.flex{display:flex;}.flex-col{flex-direction:column;}.items-center{align-items:center;}.justify-between{justify-content:space-between;}.gap4{gap:4px;}.gap8{gap:8px;}.gap12{gap:12px;}.gap16{gap:16px;}.gap20{gap:20px;}
.fw500{font-weight:500;}.fw600{font-weight:600;}.fw700{font-weight:700;}
.f11{font-size:11px;}.f12{font-size:12px;}.f13{font-size:13px;}.f15{font-size:15px;}.f18{font-size:18px;}.f22{font-size:22px;}
.c3{color:var(--text3);}.c4{color:var(--text4);}
.mt4{margin-top:4px;}.mt8{margin-top:8px;}.mt12{margin-top:12px;}.mt16{margin-top:16px;}.mt20{margin-top:20px;}
.mb8{margin-bottom:8px;}.mb12{margin-bottom:12px;}.mb16{margin-bottom:16px;}.mb20{margin-bottom:20px;}
.w100{width:100%;}
.grid2{display:grid;grid-template-columns:1fr 1fr;gap:16px;}
.grid3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px;}
.grid4{display:grid;grid-template-columns:1fr 1fr 1fr 1fr;gap:16px;}
.chip{display:inline-flex;align-items:center;gap:4px;padding:3px 9px;border-radius:6px;font-size:11px;font-weight:600;white-space:nowrap;}
.chip-green{background:var(--green-light);color:var(--green-dark);}
.chip-red{background:var(--red-light);color:var(--red-dark);}
.chip-orange{background:var(--orange-light);color:var(--orange);}
.chip-blue{background:var(--blue-light);color:var(--blue);}
.chip-yellow{background:var(--yellow-light);color:#e65100;}
.chip-grey{background:#f3f4f6;color:var(--text3);border:1px solid var(--border);}
.chip-purple{background:var(--purple-light);color:var(--purple);}
.chip-teal{background:var(--teal-light);color:var(--teal);}
.dot{width:8px;height:8px;border-radius:50%;display:inline-block;flex-shrink:0;}
.dot-green{background:var(--green);}.dot-red{background:var(--red);}.dot-orange{background:var(--orange);}
.btn{display:inline-flex;align-items:center;gap:6px;padding:9px 18px;border-radius:8px;font-size:13px;font-weight:600;cursor:pointer;border:none;transition:opacity .15s,background .15s;}
.btn:hover{opacity:.88;}
.btn-blue{background:var(--blue);color:#fff;}
.btn-green{background:var(--green);color:#fff;}
.btn-red{background:var(--red);color:#fff;}
.btn-orange{background:var(--orange);color:#fff;}
.btn-outline{background:var(--white);color:var(--text3);border:1px solid var(--border);}
.btn-outline:hover{background:var(--bg);}
.btn-sm{padding:5px 12px;font-size:12px;border-radius:6px;}
.btn-xs{padding:3px 9px;font-size:11px;border-radius:5px;}
.btn-green-light{background:var(--green-light);color:var(--green-dark);border:1px solid #c8e6c9;}
.btn-red-light{background:var(--red-light);color:var(--red-dark);border:1px solid #ffcdd2;}
.btn-blue-light{background:var(--blue-light);color:var(--blue);border:1px solid #bbdefb;}
.btn-orange-light{background:var(--orange-light);color:var(--orange);border:1px solid #ffe0b2;}
.form-group{margin-bottom:14px;}
.form-label{display:block;font-size:12px;font-weight:600;color:var(--text3);margin-bottom:5px;text-transform:uppercase;letter-spacing:.5px;}
.form-control{width:100%;padding:9px 12px;border:1px solid var(--border2);border-radius:8px;font-size:13px;color:var(--text);background:var(--white);outline:none;transition:border-color .2s;}
.form-control:focus{border-color:var(--blue);background:var(--white);}
.form-control::placeholder{color:var(--text4);}
select.form-control{cursor:pointer;}
textarea.form-control{resize:vertical;min-height:80px;}
.card{background:var(--white);border-radius:12px;border:1px solid var(--border);padding:20px;}
.card-sm{padding:16px;}
.card-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;}
.card-title{font-size:15px;font-weight:700;color:var(--text);display:flex;align-items:center;gap:8px;}
.card-link{font-size:12px;color:var(--blue);cursor:pointer;font-weight:500;}
.card-link:hover{text-decoration:underline;}
.kpi-card{background:var(--white);border-radius:12px;border:1px solid var(--border);padding:18px 20px;}
.kpi-top{display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:10px;}
.kpi-icon{width:44px;height:44px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0;}
.kpi-icon-blue{background:var(--blue-light);}
.kpi-icon-green{background:var(--green-light);}
.kpi-icon-orange{background:var(--orange-light);}
.kpi-icon-red{background:var(--red-light);}
.kpi-icon-teal{background:var(--teal-light);}
.kpi-icon-purple{background:var(--purple-light);}
.kpi-value{font-size:26px;font-weight:700;line-height:1;}
.kpi-value span{font-size:14px;font-weight:400;color:var(--text4);}
.kpi-label{font-size:12px;color:var(--text3);font-weight:500;margin-top:4px;}
.kpi-sub{font-size:11px;color:var(--text4);margin-top:3px;}
.kpi-bar{height:5px;background:#f0f2f5;border-radius:3px;overflow:hidden;margin:8px 0 4px;}
.kpi-bar-fill{height:100%;border-radius:3px;}
.data-table{width:100%;border-collapse:collapse;}
.data-table th{font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.8px;color:var(--text4);padding:0 12px 10px;text-align:left;white-space:nowrap;}
.data-table td{padding:10px 12px;font-size:13px;border-bottom:1px solid #f5f6f8;vertical-align:middle;}
.data-table tbody tr:last-child td{border-bottom:none;}
.data-table tbody tr:hover{background:#f9fafb;cursor:pointer;}
.data-table tbody tr.no-hover:hover{background:none;cursor:default;}
#screen-login{
  min-height:100vh;display:flex;align-items:center;justify-content:center;
  background:linear-gradient(135deg,#0d47a1 0%,#1565c0 40%,#1976d2 100%);
  position:relative;overflow:hidden;
}
#screen-login::before{
  content:'';position:absolute;inset:0;
  background:url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.03'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
}
.login-box{background:var(--white);border-radius:20px;padding:40px;width:520px;max-width:95vw;position:relative;box-shadow:0 25px 80px rgba(0,0,0,.25);}
.login-logo{display:flex;align-items:center;gap:12px;justify-content:center;margin-bottom:22px;}
.login-logo-icon{width:52px;height:52px;background:var(--blue-light);border-radius:14px;display:flex;align-items:center;justify-content:center;font-size:26px;}
.login-logo-text strong{display:block;font-size:20px;font-weight:700;color:var(--text);}
.login-logo-text span{font-size:13px;color:var(--text4);}
.login-title{text-align:center;font-size:15px;font-weight:600;color:var(--text2);margin-bottom:16px;}
.login-error{display:flex;align-items:center;gap:8px;background:#fef2f2;border:1px solid #ffcdd2;border-radius:8px;padding:10px 14px;margin-bottom:14px;font-size:13px;font-weight:500;color:var(--red);animation:shake .35s ease;}
@keyframes shake{0%,100%{transform:translateX(0)}25%{transform:translateX(-4px)}75%{transform:translateX(4px)}}
.role-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:18px;}
.role-card{padding:13px;border-radius:10px;border:2px solid var(--border);cursor:pointer;transition:all .2s;text-align:center;background:var(--bg);}
.role-card:hover{border-color:var(--blue);background:var(--blue-light);}
.role-card.selected{border-color:var(--blue);background:var(--blue-light);}
.role-card .role-icon{font-size:22px;margin-bottom:5px;}
.role-card .role-name{font-size:12px;font-weight:600;color:var(--text2);}
.role-card .role-sub{font-size:10px;color:var(--text4);margin-top:2px;}
.login-sep{text-align:center;font-size:12px;color:var(--text4);margin:12px 0;}
.login-btn-full{width:100%;padding:12px;border-radius:10px;background:var(--blue);color:#fff;font-size:14px;font-weight:700;border:none;cursor:pointer;transition:opacity .15s;margin-top:6px;}
.login-btn-full:hover{opacity:.88;}
.login-demo-note{text-align:center;font-size:11px;color:var(--text4);margin-top:14px;}
#screen-app{display:flex;min-height:100vh;}
.sidebar{
  width:var(--sidebar-w);min-height:100vh;
  background:linear-gradient(180deg,#1565c0,#0d47a1);
  display:flex;flex-direction:column;position:fixed;top:0;bottom:0;left:0;
  z-index:100;overflow-y:auto;flex-shrink:0;
}
.sb-brand{display:flex;align-items:center;gap:10px;padding:18px 18px 14px;border-bottom:1px solid rgba(255,255,255,.12);}
.sb-brand-icon{width:36px;height:36px;background:#fff;border-radius:9px;display:flex;align-items:center;justify-content:center;font-size:17px;flex-shrink:0;}
.sb-brand-text strong{display:block;color:#fff;font-size:13px;font-weight:700;}
.sb-brand-text span{font-size:10px;color:rgba(255,255,255,.6);}
.sb-role-badge{margin:10px 14px;background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.2);border-radius:8px;padding:8px 12px;display:flex;align-items:center;gap:8px;}
.sb-role-badge .role-icon{font-size:16px;}
.sb-role-badge .role-info strong{display:block;color:#fff;font-size:12px;}
.sb-role-badge .role-info span{font-size:10px;color:rgba(255,255,255,.6);}
.sb-section{font-size:9px;font-weight:700;letter-spacing:1.5px;text-transform:uppercase;color:rgba(255,255,255,.35);padding:12px 18px 5px;}
.sb-item{display:flex;align-items:center;gap:10px;padding:9px 18px;cursor:pointer;color:rgba(255,255,255,.7);font-size:13px;border-left:3px solid transparent;transition:all .15s;}
.sb-item:hover{background:rgba(255,255,255,.1);color:#fff;}
.sb-item.active{background:rgba(255,255,255,.18);color:#fff;font-weight:600;border-left:3px solid #fff;}
.sb-item .sb-icon{font-size:15px;width:18px;text-align:center;flex-shrink:0;}
.sb-badge{margin-left:auto;background:var(--red);color:#fff;font-size:10px;font-weight:700;padding:2px 6px;border-radius:10px;min-width:18px;text-align:center;}
.sb-footer{margin-top:auto;border-top:1px solid rgba(255,255,255,.12);padding:14px 18px;display:flex;align-items:center;gap:10px;}
.sb-footer-av{width:34px;height:34px;background:rgba(255,255,255,.2);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;color:#fff;flex-shrink:0;}
.sb-footer-info strong{display:block;color:#fff;font-size:12px;}
.sb-footer-info span{font-size:10px;color:rgba(255,255,255,.55);}
.sb-logout{margin-left:auto;font-size:18px;color:rgba(255,255,255,.4);cursor:pointer;text-decoration:none;}
.sb-logout:hover{color:#fff;}
.main-area{margin-left:var(--sidebar-w);flex:1;display:flex;flex-direction:column;min-height:100vh;}
.topbar{background:var(--white);border-bottom:1px solid var(--border);padding:14px 26px;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:50;}
.topbar-left h2{font-size:18px;font-weight:700;color:var(--text);}
.topbar-left p{font-size:11px;color:var(--text4);margin-top:2px;}
.topbar-right{display:flex;align-items:center;gap:10px;}
.topbar-clock{background:var(--bg);border:1px solid var(--border);padding:7px 14px;border-radius:8px;font-size:12px;color:var(--text3);font-weight:500;}
.topbar-bell{position:relative;width:36px;height:36px;background:var(--bg);border:1px solid var(--border);border-radius:8px;display:flex;align-items:center;justify-content:center;cursor:pointer;font-size:15px;}
.topbar-bell-dot{position:absolute;top:6px;right:6px;width:8px;height:8px;background:var(--red);border-radius:50%;border:2px solid #fff;}
.content{padding:22px 26px;flex:1;}
.page-header{margin-bottom:20px;}
.page-header h3{font-size:17px;font-weight:700;}
.page-header p{font-size:12px;color:var(--text4);margin-top:3px;}
.alert-strip{display:flex;align-items:flex-start;gap:10px;padding:12px 14px;border-radius:10px;margin-bottom:10px;}
.alert-strip.red{background:var(--red-light);border:1px solid #ffcdd2;}
.alert-strip.orange{background:var(--orange-light);border:1px solid #ffe0b2;}
.alert-strip.blue{background:var(--blue-light);border:1px solid #bbdefb;}
.alert-strip.green{background:var(--green-light);border:1px solid #c8e6c9;}
.alert-strip-icon{font-size:16px;flex-shrink:0;margin-top:1px;}
.alert-strip-body .title{font-size:13px;font-weight:600;}
.alert-strip-body .sub{font-size:11px;color:var(--text3);margin-top:2px;}
.alert-strip-action{margin-left:auto;flex-shrink:0;}
.svc-bar-row{display:flex;align-items:center;gap:10px;margin-bottom:11px;}
.svc-bar-name{font-size:12px;color:var(--text3);width:90px;flex-shrink:0;}
.svc-bar-track{flex:1;height:7px;background:#f0f2f5;border-radius:4px;overflow:hidden;}
.svc-bar-fill{height:100%;border-radius:4px;}
.svc-bar-pct{font-size:12px;font-weight:600;width:36px;text-align:right;}
.mini-chart{display:flex;align-items:flex-end;gap:5px;height:56px;margin-bottom:6px;}
.mini-bar{flex:1;border-radius:4px 4px 0 0;background:var(--blue-light);}
.mini-bar.today{background:var(--blue);}
.mini-labels{display:flex;gap:5px;}
.mini-label{flex:1;text-align:center;font-size:10px;color:var(--text4);}
.mini-label.today{color:var(--blue);font-weight:600;}
.css-pie{width:110px;height:110px;border-radius:50%;flex-shrink:0;position:relative;}
.css-pie::after{content:'';position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);width:46px;height:46px;background:#fff;border-radius:50%;}
.pie-wrap{display:flex;align-items:center;gap:20px;}
.pie-legend{display:flex;flex-direction:column;gap:6px;}
.pie-legend-item{display:flex;align-items:center;gap:7px;font-size:12px;color:var(--text3);}
.pie-legend-dot{width:10px;height:10px;border-radius:3px;flex-shrink:0;}
.p-av{width:32px;height:32px;border-radius:8px;background:linear-gradient(135deg,var(--blue),var(--blue-mid));display:flex;align-items:center;justify-content:center;color:#fff;font-size:11px;font-weight:700;flex-shrink:0;}
.equip-row{display:flex;align-items:center;gap:10px;padding:9px 8px;border-radius:8px;cursor:pointer;transition:background .1s;border-bottom:1px solid #f5f6f8;}
.equip-row:last-child{border-bottom:none;}
.equip-row:hover{background:var(--bg);}
.eq-icon{width:32px;height:32px;border-radius:8px;background:var(--teal-light);display:flex;align-items:center;justify-content:center;font-size:16px;flex-shrink:0;}
.eq-name{flex:1;font-size:13px;font-weight:500;}
.lit-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(80px,1fr));gap:8px;}
.lit-cell{aspect-ratio:1;border-radius:8px;display:flex;flex-direction:column;align-items:center;justify-content:center;font-size:11px;font-weight:600;cursor:pointer;border:2px solid transparent;transition:all .15s;}
.lit-cell:hover{transform:scale(1.05);}
.lit-cell.libre{background:var(--green-light);color:var(--green-dark);border-color:#c8e6c9;}
.lit-cell.occupe{background:var(--red-light);color:var(--red-dark);border-color:#ffcdd2;}
.lit-cell.maintenance{background:var(--yellow-light);color:#e65100;border-color:#ffe082;}
.lit-cell .lit-num{font-size:14px;font-weight:700;}
.lit-cell .lit-status{font-size:9px;margin-top:2px;opacity:.8;}
.activity-item{display:flex;align-items:center;gap:10px;padding:9px 0;border-bottom:1px solid #f5f6f8;}
.activity-item:last-child{border-bottom:none;}
.act-av{width:32px;height:32px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:14px;flex-shrink:0;}
.act-av.green{background:var(--green-light);}
.act-av.blue{background:var(--blue-light);}
.act-av.orange{background:var(--orange-light);}
.act-av.red{background:var(--red-light);}
.act-body{flex:1;}
.act-body strong{display:block;font-size:12px;color:var(--text);}
.act-body span{font-size:11px;color:var(--text4);}
.act-time{font-size:11px;color:var(--text4);flex-shrink:0;}
.perm-item{display:flex;align-items:center;gap:8px;padding:6px 0;font-size:12px;border-bottom:1px solid #f5f6f8;color:var(--text2);}
.perm-item:last-child{border-bottom:none;}
.transfer-item{padding:12px 14px;background:var(--bg);border:1px solid var(--border);border-radius:10px;margin-bottom:10px;display:flex;align-items:center;gap:12px;}
.transfer-info{flex:1;}
.transfer-info strong{font-size:13px;display:block;}
.transfer-info span{font-size:11px;color:var(--text4);}
.transfer-btns{display:flex;gap:6px;flex-shrink:0;}
.hospital-card{background:#fff;border:1px solid var(--border);border-radius:12px;padding:16px;cursor:pointer;transition:border-color .2s;}
.hospital-card:hover{border-color:var(--blue);}
.hosp-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;}
.hosp-name{font-size:14px;font-weight:700;}
.hosp-bars .hosp-bar-row{display:flex;align-items:center;gap:8px;margin-bottom:7px;}
.hosp-bar-label{font-size:11px;color:var(--text4);width:60px;}
.hosp-bar-track{flex:1;height:6px;background:#f0f2f5;border-radius:3px;overflow:hidden;}
.hosp-bar-fill{height:100%;border-radius:3px;}
.hosp-bar-val{font-size:11px;font-weight:600;width:40px;text-align:right;}
.priority-badge{display:inline-flex;align-items:center;gap:4px;padding:3px 8px;border-radius:5px;font-size:11px;font-weight:700;}
.p1{background:#ffebee;color:#b71c1c;}
.p2{background:var(--orange-light);color:#bf360c;}
.p3{background:var(--yellow-light);color:#e65100;}
.p4{background:var(--green-light);color:var(--green-dark);}
.stat-row{display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid #f5f6f8;font-size:13px;}
.stat-row:last-child{border-bottom:none;}
.stat-val{font-weight:700;font-size:15px;}
.cap-row{display:flex;align-items:center;gap:10px;background:var(--bg);border:1px solid var(--border);border-radius:8px;padding:9px 12px;margin-bottom:8px;}
.cap-label{flex:1;font-size:13px;}
.cap-cur{font-size:11px;color:var(--text4);width:40px;text-align:center;}
.cap-input{width:56px;background:#fff;border:1px solid var(--border2);border-radius:6px;padding:5px 8px;text-align:center;font-size:13px;font-weight:600;color:var(--text);outline:none;}
.cap-input:focus{border-color:var(--blue);}
.search-input{background:var(--bg);border:1px solid var(--border);border-radius:8px;padding:9px 12px;font-size:13px;color:var(--text);outline:none;transition:border-color .2s;}
.search-input:focus{border-color:var(--blue);background:#fff;}
.search-input::placeholder{color:var(--text4);}
.map-placeholder{background:var(--blue-light);border:2px dashed #bbdefb;border-radius:12px;height:260px;display:flex;flex-direction:column;align-items:center;justify-content:center;color:var(--blue);gap:8px;}
.modal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.35);z-index:200;align-items:center;justify-content:center;}
.modal-overlay.show{display:flex;}
.modal{background:#fff;border-radius:16px;padding:28px;max-width:90vw;box-shadow:0 20px 60px rgba(0,0,0,.15);}
.modal-sm{width:400px;}
.modal-md{width:520px;}
.modal-lg{width:640px;}
.modal h3{font-size:16px;font-weight:700;margin-bottom:10px;}
.modal p{font-size:13px;color:var(--text3);line-height:1.6;margin-bottom:18px;}
.modal-actions{display:flex;gap:10px;justify-content:flex-end;margin-top:20px;}
.modal-close{position:absolute;top:16px;right:16px;cursor:pointer;font-size:18px;color:var(--text4);}
.modal-close:hover{color:var(--text);}
.toast{position:fixed;bottom:22px;right:22px;background:#1a2236;color:#fff;padding:12px 18px;border-radius:10px;font-size:13px;box-shadow:0 8px 30px rgba(0,0,0,.2);transform:translateY(60px);opacity:0;transition:all .3s ease;z-index:400;border-left:4px solid var(--green);max-width:340px;}
.toast.show{transform:translateY(0);opacity:1;}
.toast.err{border-left-color:var(--red);}
.toast.warn{border-left-color:var(--orange);}
.page-footer{background:#fff;border-top:1px solid var(--border);padding:11px 26px;display:flex;align-items:center;justify-content:space-between;font-size:11px;color:var(--text4);}
.footer-links{display:flex;gap:16px;}
.footer-links a:hover{color:var(--blue);}
</style>
</head>
<body>

<?php if (!$logged_in): ?>
<div id="screen-login">
  <div class="login-box">
    <div class="login-logo">
      <div class="login-logo-icon">🏥</div>
      <div class="login-logo-text">
        <strong>HRMS Urgence</strong>
        <span>Hôpital Central — v2.4</span>
      </div>
    </div>
    <div class="login-title">Sélectionnez votre profil puis connectez-vous</div>

    <?php if ($error): ?>
    <div class="login-error">⚠️ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="role-grid">
      <div class="role-card" onclick="pick('medecin','med2025',this)">
        <div class="role-icon">👨‍⚕️</div>
        <div class="role-name">Médecin Urgentiste</div>
        <div class="role-sub">Prise en charge médicale</div>
      </div>
      <div class="role-card" onclick="pick('infirmier','inf2025',this)">
        <div class="role-icon">👩‍⚕️</div>
        <div class="role-name">Infirmier / Soignant</div>
        <div class="role-sub">Suivi &amp; soins patients</div>
      </div>
      <div class="role-card" onclick="pick('admin','admin123',this)">
        <div class="role-icon">🗂️</div>
        <div class="role-name">Administrateur Hôpital</div>
        <div class="role-sub">Gestion des ressources</div>
      </div>
      <div class="role-card" onclick="pick('directeur','dir2025',this)">
        <div class="role-icon">📊</div>
        <div class="role-name">Directeur d'Hôpital</div>
        <div class="role-sub">Pilotage &amp; arbitrage</div>
      </div>
      <div class="role-card" onclick="pick('technicien','tech2025',this)">
        <div class="role-icon">🔧</div>
        <div class="role-name">Technicien Biomédical</div>
        <div class="role-sub">Maintenance équipements</div>
      </div>
      <div class="role-card" onclick="pick('coordinateur','coord2025',this)">
        <div class="role-icon">🗺️</div>
        <div class="role-name">Coordinateur Inter-Hôp.</div>
        <div class="role-sub">Transferts régionaux</div>
      </div>
      <div class="role-card" onclick="pick('regional','reg2025',this)">
        <div class="role-icon">🏛️</div>
        <div class="role-name">Administrateur Régional</div>
        <div class="role-sub">Pilotage régional</div>
      </div>
      <div class="role-card" onclick="pick('source','src2025',this)">
        <div class="role-icon">📤</div>
        <div class="role-name">Admin. Hôp. Source</div>
        <div class="role-sub">Transferts sortants</div>
      </div>
    </div>

    <div class="login-sep">— Connexion sécurisée —</div>

    <form method="POST" action="index.php">
      <div class="grid2" style="gap:10px;margin-bottom:12px;">
        <input class="form-control" type="text"     name="identifiant" id="fid" placeholder="Identifiant"
               value="<?= htmlspecialchars($_POST['identifiant'] ?? '') ?>" required>
        <input class="form-control" type="password" name="motdepasse"  id="fpw" placeholder="Mot de passe" required>
      </div>
      <button type="submit" class="login-btn-full">🔐 Se connecter</button>
    </form>
    <div class="login-demo-note">💡 Cliquez sur un profil pour remplir automatiquement les identifiants</div>
  </div>
</div>
<script>
function pick(id, pw, el) {
  document.querySelectorAll('.role-card').forEach(c => c.classList.remove('selected'));
  el.classList.add('selected');
  document.getElementById('fid').value = id;
  document.getElementById('fpw').value = pw;
}
</script>

<?php else:
  $role    = $_SESSION['user'];
  $prenom  = $_SESSION['prenom'];
  $nom     = $_SESSION['nom'];
  $label   = $_SESSION['label'];
  $initials = strtoupper(substr($prenom,0,1) . substr($nom,0,1));
?>
<div id="screen-app">
  <aside class="sidebar" id="sidebar">
    <div class="sb-brand">
      <div class="sb-brand-icon">🏥</div>
      <div class="sb-brand-text">
        <strong>HRMS Urgence</strong>
        <span>Hôpital Central</span>
      </div>
    </div>
    <div class="sb-role-badge">
      <span class="role-icon" id="sb-role-icon"></span>
      <div class="role-info">
        <strong><?= htmlspecialchars($label) ?></strong>
        <span>Connecté</span>
      </div>
    </div>
    <div id="sidebar-nav"></div>
    <div class="sb-footer">
      <div class="sb-footer-av"><?= $initials ?></div>
      <div class="sb-footer-info">
        <strong><?= htmlspecialchars($prenom . ' ' . $nom) ?></strong>
        <span><?= htmlspecialchars($label) ?></span>
      </div>
      <a href="?logout=1" class="sb-logout" title="Déconnexion">⏏</a>
    </div>
  </aside>

  <div class="main-area">
    <div class="topbar">
      <div class="topbar-left">
        <h2 id="topbar-title">Tableau de Bord</h2>
        <p id="topbar-sub">Vue d'ensemble en temps réel</p>
      </div>
      <div class="topbar-right">
        <div class="topbar-clock" id="clock">--:--</div>
        <div class="topbar-bell">🔔<span class="topbar-bell-dot"></span></div>
        <button class="btn btn-blue btn-sm" id="topbar-action-btn" onclick="topbarAction()">+ Nouvelle action</button>
      </div>
    </div>

    <div class="content" id="main-content"></div>

    <div class="page-footer">
      <div class="footer-links">
        <a href="#">Paramètres</a>
        <a href="#">Aide</a>
        <a href="#">Documentation</a>
      </div>
      <span>© 2025 HRMS Urgence — Hôpital Central · Tous droits réservés</span>
    </div>
  </div>
</div>

<div class="modal-overlay" id="modal">
  <div class="modal modal-md" id="modal-box" style="position:relative;">
    <span class="modal-close" onclick="closeModal()">✕</span>
    <h3 id="modal-title">—</h3>
    <div id="modal-body"></div>
    <div class="modal-actions" id="modal-actions"></div>
  </div>
</div>

<div class="toast" id="toast"></div>

<script>
const currentRole = <?= json_encode($role) ?>;

const ROLES = {
  medecin:{
    icon:'👨‍⚕️', name:'Dr. Martin Sophie', label:'Médecin Urgentiste',
    topbarAction:'+ Créer dossier patient',
    nav:[
      {id:'dashboard',icon:'📊',label:'Tableau de bord'},
      {id:'patients',icon:'🧑‍🤝‍🧑',label:'Mes patients',badge:4},
      {id:'lits',icon:'🛏️',label:'Lits disponibles'},
      {id:'equipements',icon:'💉',label:'Équipements'},
      {id:'transferts',icon:'🔄',label:'Transferts',badge:1},
      {id:'alertes',icon:'🚨',label:'Alertes',badge:2},
    ]
  },
  infirmier:{
    icon:'👩‍⚕️', name:'Leclerc Emma', label:'Infirmière — Réa.',
    topbarAction:'+ Ajouter observation',
    nav:[
      {id:'dashboard',icon:'📊',label:'Tableau de bord'},
      {id:'patients',icon:'🧑‍🤝‍🧑',label:'Patients du service',badge:6},
      {id:'equipements',icon:'💉',label:'Équipements'},
      {id:'alertes',icon:'🚨',label:'Alertes',badge:1},
    ]
  },
  admin:{
    icon:'🗂️', name:'Benali Karl', label:'Administrateur Hôpital',
    topbarAction:'+ Affecter ressource',
    nav:[
      {id:'dashboard',icon:'📊',label:'Tableau de bord'},
      {id:'lits',icon:'🛏️',label:'Gestion des lits'},
      {id:'equipements',icon:'💉',label:'Équipements'},
      {id:'affectation',icon:'✅',label:'Affectations',badge:3},
      {id:'transferts',icon:'🔄',label:'Transferts',badge:2},
      {id:'alertes',icon:'🚨',label:'Alertes',badge:3},
      {id:'historique',icon:'📋',label:'Historique'},
    ]
  },
  directeur:{
    icon:'📊', name:'Dr. Renaud Pierre', label:'Directeur Général',
    topbarAction:'📊 Rapport global',
    nav:[
      {id:'dashboard',icon:'📊',label:'Tableau de bord'},
      {id:'stats',icon:'📈',label:'Statistiques & Tendances'},
      {id:'transferts',icon:'🔄',label:'Valider Transferts',badge:3},
      {id:'alertes',icon:'🚨',label:'Valider Alertes',badge:3},
      {id:'ressources',icon:'⚙️',label:'Réallocation Équipements'},
      {id:'patients',icon:'📋',label:'Dossiers Patients'},
      {id:'capacites',icon:'🏥',label:'Capacités Déclarées'},
    ]
  },
  technicien:{
    icon:'🔧', name:'Diallo Moussa', label:'Technicien Biomédical',
    topbarAction:'+ Signaler intervention',
    nav:[
      {id:'dashboard',icon:'📊',label:'Tableau de bord'},
      {id:'equipements',icon:'💉',label:'Tous les équipements'},
      {id:'pannes',icon:'🔴',label:'Pannes signalées',badge:3},
      {id:'maintenance',icon:'🔧',label:'Maintenance'},
      {id:'historique',icon:'📋',label:'Historique interventions'},
    ]
  },
  coordinateur:{
    icon:'🗺️', name:'Nguyen Léa', label:'Coordinatrice Inter-Hôp.',
    topbarAction:'+ Gérer transfert',
    nav:[
      {id:'dashboard',icon:'📊',label:'Tableau de bord'},
      {id:'carte',icon:'🗺️',label:'Carte régionale'},
      {id:'transferts',icon:'🔄',label:'Demandes de transfert',badge:5},
      {id:'hopitaux',icon:'🏥',label:'Capacités par hôpital'},
      {id:'historique',icon:'📋',label:'Historique & reçus'},
    ]
  },
  regional:{
    icon:'🏛️', name:'Lambert Cécile', label:'Admin. Régionale',
    topbarAction:'📊 Synthèse régionale',
    nav:[
      {id:'dashboard',icon:'📊',label:'Tableau de bord régional'},
      {id:'hopitaux',icon:'🏥',label:'Vue multi-hôpitaux'},
      {id:'transferts',icon:'🔄',label:'Transferts en crise',badge:2},
      {id:'alertes',icon:'🚨',label:'Alertes régionales',badge:4},
      {id:'ressources',icon:'⚙️',label:'Ressources critiques'},
    ]
  },
  source:{
    icon:'📤', name:'Faure Bruno', label:'Admin. Hôp. Source',
    topbarAction:'+ Demande de transfert',
    nav:[
      {id:'dashboard',icon:'📊',label:'Tableau de bord'},
      {id:'patients',icon:'🧑‍🤝‍🧑',label:'Patients sans solution'},
      {id:'transferts',icon:'🔄',label:'Demandes envoyées',badge:2},
      {id:'historique',icon:'📋',label:'Historique sortants'},
    ]
  }
};

const PATIENTS    = <?php echo $js_patients; ?>;
const EQUIPEMENTS = <?php echo $js_equipements; ?>;
const TRANSFERTS  = <?php echo $js_transferts; ?>;
const HOPITAUX    = <?php echo $js_hopitaux; ?>;

const LITS = [
  ...Array.from({length:8},(_,i)=>({id:`R-0${i+1}`,service:'Réanimation',statut:i<2?'occupe':i<7?'libre':'maintenance'})),
  ...Array.from({length:10},(_,i)=>({id:`C-${String(i+1).padStart(2,'0')}`,service:'Cardiologie',statut:i<6?'occupe':i<9?'libre':'maintenance'})),
  ...Array.from({length:6},(_,i)=>({id:`G-0${i+1}`,service:'Gériatrie',statut:i<5?'occupe':'libre'})),
  ...Array.from({length:6},(_,i)=>({id:`Ch-0${i+1}`,service:'Chirurgie',statut:i<4?'occupe':'libre'})),
];

document.addEventListener('DOMContentLoaded', () => {
  const r = ROLES[currentRole];
  document.getElementById('sb-role-icon').textContent = r.icon;
  document.getElementById('topbar-action-btn').textContent = r.topbarAction;
  const nav = document.getElementById('sidebar-nav');
  nav.innerHTML = '<div class="sb-section">Navigation</div>' +
    r.nav.map(item => `
      <div class="sb-item" onclick="navigateTo('${item.id}')" id="nav-${item.id}">
        <span class="sb-icon">${item.icon}</span>
        ${item.label}
        ${item.badge ? `<span class="sb-badge">${item.badge}</span>` : ''}
      </div>
    `).join('');
  navigateTo(r.nav[0].id);
  setInterval(() => {
    const t = new Date().toLocaleTimeString('fr-FR', {hour:'2-digit', minute:'2-digit'});
    document.getElementById('clock').textContent = t;
  }, 1000);
  document.getElementById('modal').addEventListener('click', e => {
    if (e.target === document.getElementById('modal')) closeModal();
  });
});

function navigateTo(pageId) {
  document.querySelectorAll('.sb-item').forEach(i => i.classList.remove('active'));
  const navEl = document.getElementById('nav-' + pageId);
  if (navEl) navEl.classList.add('active');
  const content = document.getElementById('main-content');
  const fn = PAGE_RENDERERS[currentRole + '_' + pageId] || PAGE_RENDERERS['_' + pageId] || null;
  if (fn) {
    content.innerHTML = fn();
    if (navEl) document.getElementById('topbar-title').textContent = navEl.textContent.trim().replace(/\d+$/, '').trim();
  } else {
    content.innerHTML = renderComingSoon(pageId);
  }
}

function topbarAction() {
  if (currentRole === 'medecin') openCreatePatient();
  else if (currentRole === 'admin') openAffectation();
  else if (currentRole === 'source') openDemandeTransfert();
  else toast(ROLES[currentRole].topbarAction + ' — fonctionnalité active');
}

function renderComingSoon(id) {
  return `<div class="card" style="text-align:center;padding:60px;">
    <div style="font-size:48px;margin-bottom:16px;">🚧</div>
    <div style="font-size:18px;font-weight:700;margin-bottom:8px;">Module en cours de développement</div>
    <div style="font-size:13px;color:var(--text4);">Page : <strong>${id}</strong></div>
  </div>`;
}

function renderAlertesCommunes(limited = false) {
  const items = [
    {type:'red',icon:'🔴',title:'Saturation Service Réanimation',sub:'Capacité à 96% — Action requise · il y a 15 min'},
    {type:'orange',icon:'🟠',title:'Respirateur #12 en panne',sub:'Technicien notifié — Radiologie · il y a 1h'},
    {type:'orange',icon:'🟠',title:'IRM principale hors service',sub:'Depuis 07h30 — Maintenance non planifiée'},
    {type:'blue',icon:'🔵',title:'Demande de transfert — Validation requise',sub:'Mme Dupont · Réanimation → CHU Bordeaux'},
  ].slice(0, limited ? 3 : 4);
  return items.map(a => `
    <div class="alert-strip ${a.type}">
      <span class="alert-strip-icon">${a.icon}</span>
      <div class="alert-strip-body">
        <div class="title">${a.title}</div>
        <div class="sub">${a.sub}</div>
      </div>
      <div class="alert-strip-action">
        <button class="btn btn-sm btn-green-light" onclick="toast('Alerte acquittée')">✓ Acter</button>
      </div>
    </div>`).join('');
}

function renderActiviteCommune() {
  return [
    {av:'green',icon:'🛏️',text:'Lit C-08 affecté — Garcia Rafael',sub:'Cardiologie · il y a 10 min',time:'10:45'},
    {av:'blue',icon:'🔄',text:'Transfert validé — Hôpital Pellegrin',sub:'Patient Leroux Jules',time:'09:20'},
    {av:'orange',icon:'⚠️',text:'Alerte acquittée — Saturation Réa',sub:'Action transmise au chef de service',time:'08:52'},
    {av:'green',icon:'⚙️',text:'Ventilateur #04 réaffecté',sub:'Pédiatrie → Réanimation',time:'07:30'},
    {av:'red',icon:'🔴',text:'Panne signalée — Respirateur #12',sub:'Service Réanimation',time:'07:15'},
  ].map(a => `
    <div class="activity-item">
      <div class="act-av ${a.av}">${a.icon}</div>
      <div class="act-body"><strong>${a.text}</strong><span>${a.sub}</span></div>
      <span class="act-time">${a.time}</span>
    </div>`).join('');
}

function renderPatientsTable(readonly = false, serviceFilter = null) {
  let pts = PATIENTS;
  if (serviceFilter) pts = pts.filter(p => p.service === serviceFilter);
  return `
    <table class="data-table w100">
      <thead><tr>
        <th>Patient</th><th>Âge</th><th>Service</th><th>Lit</th><th>Priorité</th><th>État</th><th>Adm.</th><th>Action</th>
      </tr></thead>
      <tbody>
        ${pts.map(p => `
          <tr onclick="openPatientFile(${p.id})">
            <td><div class="flex items-center gap8">
              <div class="p-av">${p.ip}</div><span class="fw500">${p.nom}</span>
            </div></td>
            <td>${p.age} ans</td>
            <td><span class="chip chip-blue">${p.service}</span></td>
            <td>${p.lit !== '-' ? `<span class="chip chip-green">${p.lit}</span>` : '<span class="chip chip-grey">—</span>'}</td>
            <td><span class="priority-badge p${p.priorite}">P${p.priorite}</span></td>
            <td><span class="chip ${p.etat === 'Critique' ? 'chip-red' : p.etat === 'En attente' ? 'chip-orange' : p.etat === 'Stable' ? 'chip-blue' : 'chip-green'}">${p.etat}</span></td>
            <td class="c4">${p.date}</td>
            <td onclick="event.stopPropagation()">
              <button class="btn btn-xs btn-blue-light" onclick="openPatientFile(${p.id})">Voir</button>
              ${!readonly ? `<button class="btn btn-xs btn-outline" style="margin-left:4px" onclick="toast('Dossier ${p.nom} mis à jour')">Éditer</button>` : ''}
            </td>
          </tr>`).join('')}
      </tbody>
    </table>`;
}

function renderEquipTable(showActions = true) {
  return `
    <table class="data-table w100">
      <thead><tr>
        <th>Équipement</th><th>Type</th><th>Service</th><th>Statut</th>
        ${showActions ? '<th>Action</th>' : ''}
      </tr></thead>
      <tbody>
        ${EQUIPEMENTS.map(e => `
          <tr>
            <td><div class="flex items-center gap8">
              <div class="eq-icon">🔬</div><span class="fw500">${e.nom}</span>
            </div></td>
            <td class="c4">${e.type}</td>
            <td>${e.service}</td>
            <td>${renderEquipStatus(e.statut)}</td>
            ${showActions ? `<td>
              <button class="btn btn-xs btn-blue-light" onclick="openEquipDetail(${e.id})">Détail</button>
              ${currentRole === 'technicien' ? `<button class="btn btn-xs btn-orange-light" style="margin-left:4px" onclick="openEquipStatus(${e.id})">Statut</button>` : ''}
            </td>` : ''}
          </tr>`).join('')}
      </tbody>
    </table>`;
}

function renderEquipStatus(s) {
  const m = {disponible:'chip-green',maintenance:'chip-orange','hors-service':'chip-red',panne:'chip-red'};
  const l = {disponible:'Disponible',maintenance:'Maintenance','hors-service':'Hors service',panne:'Panne'};
  return `<span class="chip ${m[s] || 'chip-grey'}">${l[s] || s}</span>`;
}

function renderLitsVue() {
  const services = [...new Set(LITS.map(l => l.service))];
  return services.map(svc => {
    const lits = LITS.filter(l => l.service === svc);
    const libres = lits.filter(l => l.statut === 'libre').length;
    return `
      <div class="card mb12">
        <div class="card-header">
          <div class="card-title">${svc}</div>
          <div class="flex gap8">
            <span class="chip chip-green">✓ ${libres} libres</span>
            <span class="chip chip-red">✗ ${lits.filter(l => l.statut === 'occupe').length} occupés</span>
            ${lits.filter(l => l.statut === 'maintenance').length ? `<span class="chip chip-orange">⚠ ${lits.filter(l => l.statut === 'maintenance').length} maint.</span>` : ''}
          </div>
        </div>
        <div class="lit-grid">
          ${lits.map(l => `
            <div class="lit-cell ${l.statut}" onclick="onLitClick('${l.id}','${l.statut}')">
              <span class="lit-num">${l.id}</span>
              <span class="lit-status">${l.statut === 'libre' ? 'Libre' : l.statut === 'occupe' ? 'Occupé' : 'Maint.'}</span>
            </div>`).join('')}
        </div>
      </div>`;
  }).join('');
}

function renderTransfertsTable(showValidate = false) {
  return `
    <table class="data-table w100">
      <thead><tr>
        <th>Patient</th><th>Depuis</th><th>Vers</th><th>Urgence</th><th>Motif</th><th>Statut</th><th>Actions</th>
      </tr></thead>
      <tbody>
        ${TRANSFERTS.map(t => `
          <tr class="no-hover">
            <td class="fw500">${t.patient}</td>
            <td class="c4">${t.from}</td>
            <td class="c4">${t.to}</td>
            <td>${renderUrgence(t.urgence)}</td>
            <td class="c4">${t.motif}</td>
            <td>${renderTransfertStatut(t.statut)}</td>
            <td>
              <div class="flex gap4">
                ${showValidate && t.statut === 'en-attente' ? `
                  <button class="btn btn-xs btn-green-light" onclick="toast('Transfert ${t.patient} — Validé ✓')">✓</button>
                  <button class="btn btn-xs btn-red-light" onclick="toast('Transfert refusé','err')">✗</button>
                ` : ''}
                <button class="btn btn-xs btn-outline" onclick="toast('Détail — ${t.patient}')">Voir</button>
              </div>
            </td>
          </tr>`).join('')}
      </tbody>
    </table>`;
}

function renderUrgence(u) {
  const m = {urgent:'chip-red',medical:'chip-blue',planifie:'chip-grey'};
  const l = {urgent:'URGENT',medical:'Médical',planifie:'Planifié'};
  return `<span class="chip ${m[u]}">${l[u]}</span>`;
}

function renderTransfertStatut(s) {
  const m = {'en-attente':'chip-orange',accepte:'chip-green',refuse:'chip-red','en-transit':'chip-blue'};
  const l = {'en-attente':'En attente',accepte:'Accepté',refuse:'Refusé','en-transit':'En transit'};
  return `<span class="chip ${m[s] || 'chip-grey'}">${l[s] || s}</span>`;
}

function renderHopitaux() {
  return `<div class="grid3" style="gap:12px">${HOPITAUX.map(h => `
    <div class="hospital-card">
      <div class="hosp-header">
        <div><div class="hosp-name">${h.nom}</div><div class="f11 c4">${h.zone}</div></div>
        <span class="chip ${h.statut === 'critique' ? 'chip-red' : h.statut === 'tension' ? 'chip-orange' : 'chip-green'}">${h.occupation}%</span>
      </div>
      <div class="hosp-bars">
        <div class="hosp-bar-row">
          <span class="hosp-bar-label">Lits</span>
          <div class="hosp-bar-track"><div class="hosp-bar-fill" style="width:${h.occupation}%;background:${h.statut === 'critique' ? 'var(--red)' : h.statut === 'tension' ? 'var(--orange)' : 'var(--green)'}"></div></div>
          <span class="hosp-bar-val">${h.lits.dispos}/${h.lits.total}</span>
        </div>
        <div class="hosp-bar-row">
          <span class="hosp-bar-label">Équip.</span>
          <div class="hosp-bar-track"><div class="hosp-bar-fill" style="width:${Math.round(h.equip.dispos/h.equip.total*100)}%;background:var(--blue)"></div></div>
          <span class="hosp-bar-val">${h.equip.dispos}</span>
        </div>
      </div>
      <div class="flex gap8 mt8">
        <button class="btn btn-xs btn-green-light" onclick="toast('${h.nom} — sélectionné')">✓ Sélectionner</button>
        <button class="btn btn-xs btn-blue-light" onclick="toast('Détails ${h.nom}')">Détails</button>
      </div>
    </div>`).join('')}</div>`;
}

function renderSvcBars() {
  return [['Urgences',96,'var(--red)'],['Réanimation',78,'var(--orange)'],['Gériatrie',89,'var(--orange)'],
          ['Cardiologie',65,'var(--green)'],['Chirurgie',72,'var(--green)'],['Pédiatrie',44,'var(--blue)']
  ].map(([n,p,c]) => `<div class="svc-bar-row"><span class="svc-bar-name">${n}</span><div class="svc-bar-track"><div class="svc-bar-fill" style="width:${p}%;background:${c}"></div></div><span class="svc-bar-pct" style="color:${c}">${p}%</span></div>`).join('');
}

const PAGE_RENDERERS = {};

PAGE_RENDERERS['medecin_dashboard'] = () => `
  <div class="grid4 mb16">
    <div class="kpi-card"><div class="kpi-top"><div class="kpi-icon kpi-icon-blue">🧑‍🤝‍🧑</div><span class="chip chip-orange">+3</span></div><div class="kpi-value">7<span> pts</span></div><div class="kpi-label">Patients en charge</div></div>
    <div class="kpi-card"><div class="kpi-top"><div class="kpi-icon kpi-icon-red">🛏️</div><span class="chip chip-red">Critique</span></div><div class="kpi-value">4<span>/48</span></div><div class="kpi-label">Lits libres — Urgences</div></div>
    <div class="kpi-card"><div class="kpi-top"><div class="kpi-icon kpi-icon-orange">⏳</div><span class="chip chip-orange">+5min</span></div><div class="kpi-value">38<span> min</span></div><div class="kpi-label">Temps attente moyen</div></div>
    <div class="kpi-card"><div class="kpi-top"><div class="kpi-icon kpi-icon-green">💉</div><span class="chip chip-green">OK</span></div><div class="kpi-value">12<span> dispo</span></div><div class="kpi-label">Équipements disponibles</div></div>
  </div>
  <div class="grid2 mb16" style="grid-template-columns:1.6fr 1fr;">
    <div class="card">
      <div class="card-header"><div class="card-title">🧑‍🤝‍🧑 Mes patients</div><button class="btn btn-blue btn-sm" onclick="openCreatePatient()">+ Créer dossier</button></div>
      ${renderPatientsTable(false)}
    </div>
    <div style="display:flex;flex-direction:column;gap:16px;">
      <div class="card"><div class="card-header"><div class="card-title">🚨 Alertes actives</div></div>${renderAlertesCommunes(true)}</div>
      <div class="card">
        <div class="card-header"><div class="card-title">🛏️ Lits — Vue rapide</div><span class="card-link" onclick="navigateTo('lits')">Voir tout →</span></div>
        <div class="flex gap8 mb12"><span class="chip chip-green">✓ 18 libres</span><span class="chip chip-red">✗ 26 occupés</span><span class="chip chip-orange">⚠ 4 maint.</span></div>
        <div class="lit-grid" style="grid-template-columns:repeat(auto-fill,minmax(56px,1fr));">
          ${LITS.slice(0,16).map(l => `<div class="lit-cell ${l.statut}"><span class="lit-num" style="font-size:10px">${l.id}</span></div>`).join('')}
        </div>
      </div>
    </div>
  </div>
  <div class="card"><div class="card-header"><div class="card-title">🕓 Activité récente</div></div>${renderActiviteCommune()}</div>`;

PAGE_RENDERERS['medecin_patients'] = () => `
  <div class="page-header"><h3>Mes patients</h3><p>Patients en charge — Service Urgences</p></div>
  <div class="card">
    <div class="card-header">
      <div class="flex gap8 items-center">
        <input class="search-input" placeholder="🔍 Rechercher un patient..." style="width:240px">
        <select class="form-control" style="width:160px;padding:8px 12px;"><option>Tous les services</option><option>Urgences</option><option>Réanimation</option><option>Cardiologie</option></select>
      </div>
      <button class="btn btn-blue btn-sm" onclick="openCreatePatient()">+ Créer un dossier</button>
    </div>
    ${renderPatientsTable(false)}
  </div>`;

PAGE_RENDERERS['medecin_lits'] = () => `
  <div class="page-header"><h3>Lits disponibles</h3><p>Vue globale de l'occupation des lits</p></div>
  <div class="flex gap12 mb16">
    <span class="chip chip-green" style="font-size:13px;padding:6px 14px">✓ Libre</span>
    <span class="chip chip-red" style="font-size:13px;padding:6px 14px">✗ Occupé</span>
    <span class="chip chip-orange" style="font-size:13px;padding:6px 14px">⚠ Maintenance</span>
    <div style="margin-left:auto"><button class="btn btn-blue btn-sm" onclick="toast('Demande de lit envoyée à l\'administrateur')">+ Demander un lit</button></div>
  </div>
  ${renderLitsVue()}`;

PAGE_RENDERERS['medecin_equipements'] = () => `
  <div class="page-header"><h3>Équipements disponibles</h3><p>Localisation et état des équipements</p></div>
  <div class="card">
    <div class="card-header">
      <input class="search-input" placeholder="🔍 Rechercher..." style="width:220px">
      <button class="btn btn-blue btn-sm" onclick="toast('Demande d\'équipement envoyée')">+ Demander un équipement</button>
    </div>
    ${renderEquipTable(true)}
  </div>`;

PAGE_RENDERERS['medecin_transferts'] = () => `
  <div class="page-header"><h3>Demandes de transfert</h3><p>Transferts initiés par votre service</p></div>
  <div class="card">
    <div class="card-header"><div class="card-title">🔄 Transferts sortants</div><button class="btn btn-blue btn-sm" onclick="openDemandeTransfert()">+ Initier un transfert</button></div>
    ${renderTransfertsTable(false)}
  </div>`;

PAGE_RENDERERS['medecin_alertes'] = () => `
  <div class="page-header"><h3>Alertes actives</h3><p>Alertes concernant votre service</p></div>
  <div class="card"><div class="card-header"><div class="card-title">🚨 Alertes en cours</div></div>${renderAlertesCommunes(false)}</div>`;

PAGE_RENDERERS['infirmier_dashboard'] = () => `
  <div class="grid4 mb16">
    <div class="kpi-card"><div class="kpi-top"><div class="kpi-icon kpi-icon-blue">🧑‍🤝‍🧑</div><span class="chip chip-blue">Service</span></div><div class="kpi-value">6<span> pts</span></div><div class="kpi-label">Patients — Réanimation</div></div>
    <div class="kpi-card"><div class="kpi-top"><div class="kpi-icon kpi-icon-orange">📝</div><span class="chip chip-orange">3 à faire</span></div><div class="kpi-value">3</div><div class="kpi-label">Observations à saisir</div></div>
    <div class="kpi-card"><div class="kpi-top"><div class="kpi-icon kpi-icon-green">💉</div><span class="chip chip-green">OK</span></div><div class="kpi-value">8<span> dispo</span></div><div class="kpi-label">Équipements service</div></div>
    <div class="kpi-card"><div class="kpi-top"><div class="kpi-icon kpi-icon-red">🔴</div><span class="chip chip-red">1 panne</span></div><div class="kpi-value">1</div><div class="kpi-label">Pannes signalées</div></div>
  </div>
  <div class="grid2 mb16" style="grid-template-columns:1.6fr 1fr;">
    <div class="card"><div class="card-header"><div class="card-title">🧑‍🤝‍🧑 Patients du service</div><span class="chip chip-blue">Réanimation</span></div>${renderPatientsTable(false,'Réanimation')}</div>
    <div class="card"><div class="card-header"><div class="card-title">🚨 Alertes</div></div>${renderAlertesCommunes(true)}</div>
  </div>
  <div class="card"><div class="card-header"><div class="card-title">🕓 Activité récente</div></div>${renderActiviteCommune()}</div>`;

PAGE_RENDERERS['infirmier_patients'] = () => `
  <div class="page-header"><h3>Patients du service</h3><p>Réanimation — Accès limité à votre périmètre</p></div>
  <div class="card">
    <div class="card-header">
      <input class="search-input" placeholder="🔍 Rechercher..." style="width:240px">
      <button class="btn btn-blue btn-sm" onclick="openObservation()">+ Ajouter observation</button>
    </div>
    ${renderPatientsTable(false,'Réanimation')}
  </div>`;

PAGE_RENDERERS['infirmier_equipements'] = () => `
  <div class="page-header"><h3>Équipements du service</h3><p>Localisation et état — Réanimation</p></div>
  <div class="card">
    <div class="card-header">
      <div class="card-title">💉 Équipements disponibles</div>
      <div class="flex gap8">
        <button class="btn btn-orange-light btn-sm" onclick="openSignalerProbleme()">⚠ Signaler un problème</button>
        <button class="btn btn-blue btn-sm" onclick="toast('Demande équipement envoyée')">+ Demander</button>
      </div>
    </div>
    ${renderEquipTable(false)}
  </div>`;

PAGE_RENDERERS['infirmier_alertes'] = PAGE_RENDERERS['medecin_alertes'];

PAGE_RENDERERS['admin_dashboard'] = () => `
  <div class="grid4 mb16">
    <div class="kpi-card"><div class="kpi-top"><div class="kpi-icon kpi-icon-green">🛏️</div><span class="chip chip-green">42/100</span></div><div class="kpi-value">42<span>/100</span></div><div class="kpi-bar"><div class="kpi-bar-fill" style="width:58%;background:#43a047"></div></div><div class="kpi-label">Lits Disponibles</div></div>
    <div class="kpi-card"><div class="kpi-top"><div class="kpi-icon kpi-icon-blue">💉</div><span class="chip chip-blue">89%</span></div><div class="kpi-value">89<span>/100</span></div><div class="kpi-bar"><div class="kpi-bar-fill" style="width:89%;background:var(--blue)"></div></div><div class="kpi-label">Équipements Opérationnels</div></div>
    <div class="kpi-card"><div class="kpi-top"><div class="kpi-icon kpi-icon-orange">🚨</div><span class="chip chip-orange">Actif</span></div><div class="kpi-value">3</div><div class="kpi-sub">2 critiques · 1 moyenne</div><div class="kpi-label">Alertes en Cours</div></div>
    <div class="kpi-card"><div class="kpi-top"><div class="kpi-icon kpi-icon-teal">🔄</div><span class="chip chip-orange">+2</span></div><div class="kpi-value">7</div><div class="kpi-sub">3 en attente · 4 validés</div><div class="kpi-label">Transferts Aujourd'hui</div></div>
  </div>
  <div class="grid2 mb16" style="grid-template-columns:1.4fr 1fr;">
    <div class="card">
      <div class="card-header"><div class="card-title">🏢 Répartition des Lits par Service</div></div>
      <div class="pie-wrap mb16">
        <div class="css-pie" style="background:conic-gradient(#1565c0 0% 25%,#e53935 25% 43%,#fb8c00 43% 58%,#43a047 58% 68%,#26c6da 68% 80%,#7e57c2 80% 100%);"></div>
        <div class="pie-legend">
          <div class="pie-legend-item"><div class="pie-legend-dot" style="background:#1565c0"></div>Chirurgie — 25%</div>
          <div class="pie-legend-item"><div class="pie-legend-dot" style="background:#e53935"></div>Pédiatrie — 18%</div>
          <div class="pie-legend-item"><div class="pie-legend-dot" style="background:#fb8c00"></div>Réanimation — 15%</div>
          <div class="pie-legend-item"><div class="pie-legend-dot" style="background:#43a047"></div>Cardiologie — 12%</div>
          <div class="pie-legend-item"><div class="pie-legend-dot" style="background:#26c6da"></div>Urgences — 10%</div>
          <div class="pie-legend-item"><div class="pie-legend-dot" style="background:#7e57c2"></div>Autres — 20%</div>
        </div>
      </div>
      ${renderSvcBars()}
    </div>
    <div style="display:flex;flex-direction:column;gap:16px;">
      <div class="card"><div class="card-header"><div class="card-title">🚨 Alertes Récentes</div></div>${renderAlertesCommunes(true)}</div>
      <div class="card"><div class="card-header"><div class="card-title">🕓 Activités</div></div>${renderActiviteCommune()}</div>
    </div>
  </div>`;

PAGE_RENDERERS['admin_lits'] = PAGE_RENDERERS['medecin_lits'];
PAGE_RENDERERS['admin_equipements'] = PAGE_RENDERERS['medecin_equipements'];

PAGE_RENDERERS['admin_affectation'] = () => `
  <div class="page-header"><h3>Module d'Affectation</h3><p>Affecter lits et équipements aux patients</p></div>
  <div class="grid2 mb16">
    <div class="card">
      <div class="card-header"><div class="card-title">📋 Demandes en attente</div><span class="chip chip-orange">3 demandes</span></div>
      ${[
        {patient:'Leroux Jules, 8 ans',type:'Lit',service:'Pédiatrie',urgence:'medical'},
        {patient:'Petit Lucie, 29 ans',type:'Lit + Équipement',service:'Urgences',urgence:'urgent'},
        {patient:'Thomas André, 82 ans',type:'Équipement',service:'Gériatrie',urgence:'planifie'},
      ].map(d => `
        <div class="transfer-item">
          <div class="transfer-info"><strong>${d.patient}</strong><span>${d.type} · ${d.service}</span></div>
          <div class="transfer-btns">
            ${renderUrgence(d.urgence)}
            <button class="btn btn-xs btn-green-light" onclick="toast('Affectation validée ✓')">Affecter →</button>
          </div>
        </div>`).join('')}
    </div>
    <div class="card">
      <div class="card-header"><div class="card-title">🛏️ Lits disponibles</div></div>
      <div class="lit-grid" style="grid-template-columns:repeat(auto-fill,minmax(70px,1fr))">
        ${LITS.filter(l => l.statut === 'libre').slice(0,12).map(l => `
          <div class="lit-cell libre" onclick="toast('Lit ${l.id} sélectionné')">
            <span class="lit-num">${l.id}</span><span class="lit-status">Libre</span>
          </div>`).join('')}
      </div>
    </div>
  </div>
  <div class="card"><div class="card-header"><div class="card-title">✅ Historique des affectations</div></div>${renderActiviteCommune()}</div>`;

PAGE_RENDERERS['admin_transferts'] = () => `
  <div class="page-header"><h3>Module Transferts</h3><p>Création et suivi des demandes de transfert</p></div>
  <div class="card">
    <div class="card-header"><div class="card-title">🔄 Toutes les demandes</div><button class="btn btn-blue btn-sm" onclick="openDemandeTransfert()">+ Nouvelle demande</button></div>
    ${renderTransfertsTable(false)}
  </div>`;

PAGE_RENDERERS['admin_alertes'] = () => `
  <div class="page-header"><h3>Module Alertes</h3><p>Gestion des alertes et incidents</p></div>
  <div class="card">
    <div class="card-header"><div class="card-title">🚨 Alertes actives</div><button class="btn btn-orange btn-sm" onclick="toast('Alerte saturation envoyée')">📢 Créer alerte</button></div>
    ${renderAlertesCommunes(false)}
  </div>`;

PAGE_RENDERERS['admin_historique'] = () => `
  <div class="page-header"><h3>Historique & Traçabilité</h3><p>Journal des actions réalisées</p></div>
  <div class="card">
    <div class="card-header"><div class="card-title">📋 Journal des actions</div><input class="search-input" placeholder="🔍 Filtrer..." style="width:220px"></div>
    <table class="data-table w100">
      <thead><tr><th>Date/Heure</th><th>Utilisateur</th><th>Action</th><th>Ressource</th><th>Statut</th></tr></thead>
      <tbody>
        <tr><td class="c4">10/03 10:45</td><td>Benali Karl</td><td>Affectation lit</td><td>Lit C-08 → Garcia Rafael</td><td><span class="chip chip-green">OK</span></td></tr>
        <tr><td class="c4">10/03 09:20</td><td>Benali Karl</td><td>Validation transfert</td><td>Leroux Jules → Pellegrin</td><td><span class="chip chip-green">OK</span></td></tr>
        <tr><td class="c4">10/03 08:52</td><td>Benali Karl</td><td>Acquittement alerte</td><td>Saturation Réanimation</td><td><span class="chip chip-green">OK</span></td></tr>
        <tr><td class="c4">10/03 07:30</td><td>Benali Karl</td><td>Réaffectation équip.</td><td>Ventilateur #04</td><td><span class="chip chip-green">OK</span></td></tr>
        <tr><td class="c4">10/03 07:15</td><td>Diallo Moussa</td><td>Panne signalée</td><td>Respirateur #12</td><td><span class="chip chip-orange">En cours</span></td></tr>
      </tbody>
    </table>
  </div>`;

PAGE_RENDERERS['directeur_dashboard'] = () => `
  <div class="grid4 mb16">
    <div class="kpi-card"><div class="kpi-top"><div class="kpi-icon kpi-icon-orange">🏥</div><span class="chip chip-orange">84%</span></div><div class="kpi-value">84<span>%</span></div><div class="kpi-bar"><div class="kpi-bar-fill" style="width:84%;background:var(--orange)"></div></div><div class="kpi-label">Taux d'occupation global</div></div>
    <div class="kpi-card"><div class="kpi-top"><div class="kpi-icon kpi-icon-blue">⏳</div><span class="chip chip-blue">+12</span></div><div class="kpi-value">47<span> patients</span></div><div class="kpi-label">En attente</div></div>
    <div class="kpi-card"><div class="kpi-top"><div class="kpi-icon kpi-icon-green">⏱️</div><span class="chip chip-green">−5min</span></div><div class="kpi-value">38<span> min</span></div><div class="kpi-label">Temps moyen d'attente</div></div>
    <div class="kpi-card"><div class="kpi-top"><div class="kpi-icon kpi-icon-red">⚠️</div><span class="chip chip-red">3 critiques</span></div><div class="kpi-value">7<span> HS</span></div><div class="kpi-label">Équipements hors service</div></div>
  </div>
  <div class="grid2 mb16" style="grid-template-columns:1.4fr 1fr;">
    <div class="card">
      <div class="card-header"><div class="card-title">🏢 Occupation par service</div></div>
      ${renderSvcBars()}
      <div style="border-top:1px solid var(--border);padding-top:14px;margin-top:4px;">
        <div style="font-size:13px;font-weight:700;margin-bottom:8px;">📈 Tendance 7 jours</div>
        <div class="mini-chart"><div class="mini-bar" style="height:55%"></div><div class="mini-bar" style="height:62%"></div><div class="mini-bar" style="height:48%"></div><div class="mini-bar" style="height:70%"></div><div class="mini-bar" style="height:65%"></div><div class="mini-bar" style="height:40%"></div><div class="mini-bar today" style="height:68%"></div></div>
        <div class="mini-labels"><span class="mini-label">L</span><span class="mini-label">M</span><span class="mini-label">M</span><span class="mini-label">J</span><span class="mini-label">V</span><span class="mini-label">S</span><span class="mini-label today">Auj</span></div>
      </div>
    </div>
    <div style="display:flex;flex-direction:column;gap:16px;">
      <div class="card"><div class="card-header"><div class="card-title">🚨 Alertes — Validation</div><span class="chip chip-red">3 critiques</span></div>${renderAlertesCommunes(true)}</div>
      <div class="card">
        <div class="card-header"><div class="card-title">🔄 Transferts — Validation</div><span class="chip chip-orange">3 en attente</span></div>
        ${TRANSFERTS.filter(t => t.statut === 'en-attente').map(t => `
          <div class="transfer-item">
            <div class="transfer-info"><strong>${t.patient}</strong><span>${t.from} → ${t.to}</span></div>
            <div class="flex gap4">${renderUrgence(t.urgence)}<button class="btn btn-xs btn-green-light" onclick="toast('Transfert validé ✓')">✓</button><button class="btn btn-xs btn-red-light" onclick="toast('Refusé','err')">✗</button></div>
          </div>`).join('')}
      </div>
    </div>
  </div>
  <div class="grid2">
    <div class="card">
      <div class="card-header"><div class="card-title">🔐 Mes permissions</div></div>
      <div class="perm-item"><span style="color:var(--green)">✓</span> Consulter tableau de bord</div>
      <div class="perm-item"><span style="color:var(--green)">✓</span> Valider transferts sortants</div>
      <div class="perm-item"><span style="color:var(--green)">✓</span> Valider alertes critiques</div>
      <div class="perm-item"><span style="color:var(--green)">✓</span> Réallouer équipements</div>
      <div class="perm-item"><span style="color:var(--green)">✓</span> Mettre à jour capacités</div>
      <div style="height:1px;background:var(--border);margin:6px 0;"></div>
      <div class="perm-item"><span style="color:var(--red)">✗</span> Modifier dossiers patients</div>
      <div class="perm-item"><span style="color:var(--red)">✗</span> Administration système</div>
    </div>
    <div class="card"><div class="card-header"><div class="card-title">🕓 Activité récente</div></div>${renderActiviteCommune()}</div>
  </div>`;

PAGE_RENDERERS['directeur_stats'] = () => `
  <div class="page-header"><h3>Statistiques & Tendances</h3><p>Indicateurs de pilotage — Aide à la décision</p></div>
  <div class="grid4 mb16">
    <div class="card"><div class="card-title mb8">📊 Occupation</div><div class="stat-row"><span>Urgences</span><span class="stat-val" style="color:var(--red)">96%</span></div><div class="stat-row"><span>Réanimation</span><span class="stat-val" style="color:var(--orange)">78%</span></div><div class="stat-row"><span>Gériatrie</span><span class="stat-val" style="color:var(--orange)">89%</span></div><div class="stat-row"><span>Cardiologie</span><span class="stat-val" style="color:var(--green)">65%</span></div></div>
    <div class="card"><div class="card-title mb8">⏱️ Temps d'attente</div><div class="stat-row"><span>Moyen global</span><span class="stat-val">38 min</span></div><div class="stat-row"><span>Urgences P1</span><span class="stat-val" style="color:var(--red)">12 min</span></div><div class="stat-row"><span>Urgences P2</span><span class="stat-val">28 min</span></div><div class="stat-row"><span>Consultation</span><span class="stat-val">52 min</span></div></div>
    <div class="card"><div class="card-title mb8">💉 Équipements</div><div class="stat-row"><span>Opérationnels</span><span class="stat-val" style="color:var(--green)">89%</span></div><div class="stat-row"><span>Hors service</span><span class="stat-val" style="color:var(--red)">7</span></div><div class="stat-row"><span>En maintenance</span><span class="stat-val" style="color:var(--orange)">4</span></div><div class="stat-row"><span>Taux dispos</span><span class="stat-val">84%</span></div></div>
    <div class="card"><div class="card-title mb8">🔄 Transferts</div><div class="stat-row"><span>Ce mois</span><span class="stat-val">42</span></div><div class="stat-row"><span>Acceptés</span><span class="stat-val" style="color:var(--green)">38</span></div><div class="stat-row"><span>Refusés</span><span class="stat-val" style="color:var(--red)">4</span></div><div class="stat-row"><span>Taux acceptation</span><span class="stat-val">90%</span></div></div>
  </div>`;

PAGE_RENDERERS['directeur_transferts'] = () => `
  <div class="page-header"><h3>Validation des Transferts</h3><p>Transferts sortants soumis à votre validation</p></div>
  <div class="card"><div class="card-header"><div class="card-title">🔄 Demandes en attente</div><span class="chip chip-orange">3 en attente</span></div>${renderTransfertsTable(true)}</div>`;

PAGE_RENDERERS['directeur_alertes'] = PAGE_RENDERERS['admin_alertes'];

PAGE_RENDERERS['directeur_ressources'] = () => `
  <div class="page-header"><h3>Réallocation des Équipements</h3><p>Décision de réaffectation inter-services</p></div>
  <div class="card"><div class="card-header"><div class="card-title">⚙️ Équipements</div></div>${renderEquipTable(true)}</div>`;

PAGE_RENDERERS['directeur_patients'] = () => `
  <div class="page-header"><h3>Dossiers Patients</h3><p>Accès lecture seule — Aucune modification autorisée pour ce rôle</p></div>
  <div class="card">
    <div class="card-header">
      <input class="search-input" placeholder="🔍 Rechercher un patient..." style="width:260px">
      <span class="chip chip-grey">🔒 Lecture seule</span>
    </div>
    ${renderPatientsTable(true)}
  </div>`;

PAGE_RENDERERS['directeur_capacites'] = () => `
  <div class="page-header"><h3>Capacités Déclarées</h3><p>Mise à jour des capacités d'accueil</p></div>
  <div class="grid2">
    <div class="card">
      <div class="card-header"><div class="card-title">🏥 Capacités par service</div></div>
      ${[['Urgences',48],['Réanimation',24],['Cardiologie',36],['Chirurgie',42],['Pédiatrie',30],['Gériatrie',56],['Maternité',28]].map(([s,v]) => `
        <div class="cap-row"><span class="cap-label">${s}</span><span class="cap-cur c4">act. ${v}</span><input class="cap-input" type="number" value="${v}"></div>`).join('')}
      <button class="btn btn-blue w100 mt12" onclick="toast('Capacités mises à jour et enregistrées')">💾 Enregistrer les capacités</button>
    </div>
    <div class="card">
      <div class="card-header"><div class="card-title">📊 Vue synthèse</div></div>
      <div class="stat-row"><span>Capacité totale déclarée</span><span class="stat-val">264 lits</span></div>
      <div class="stat-row"><span>Lits occupés actuellement</span><span class="stat-val">221</span></div>
      <div class="stat-row"><span>Taux d'occupation</span><span class="stat-val" style="color:var(--orange)">84%</span></div>
      <div class="stat-row"><span>Lits libres</span><span class="stat-val" style="color:var(--green)">43</span></div>
    </div>
  </div>`;

PAGE_RENDERERS['technicien_dashboard'] = () => `
  <div class="grid4 mb16">
    <div class="kpi-card"><div class="kpi-top"><div class="kpi-icon kpi-icon-green">💉</div><span class="chip chip-green">OK</span></div><div class="kpi-value">89<span>/100</span></div><div class="kpi-label">Équipements opérationnels</div></div>
    <div class="kpi-card"><div class="kpi-top"><div class="kpi-icon kpi-icon-red">🔴</div><span class="chip chip-red">Urgent</span></div><div class="kpi-value">3</div><div class="kpi-label">Pannes signalées</div></div>
    <div class="kpi-card"><div class="kpi-top"><div class="kpi-icon kpi-icon-orange">🔧</div><span class="chip chip-orange">En cours</span></div><div class="kpi-value">4</div><div class="kpi-label">En maintenance</div></div>
    <div class="kpi-card"><div class="kpi-top"><div class="kpi-icon kpi-icon-blue">✅</div><span class="chip chip-blue">Ce mois</span></div><div class="kpi-value">12</div><div class="kpi-label">Interventions réalisées</div></div>
  </div>
  <div class="grid2 mb16">
    <div class="card">
      <div class="card-header"><div class="card-title">🔴 Pannes à traiter</div><span class="chip chip-red">3 pannes</span></div>
      ${EQUIPEMENTS.filter(e => e.statut === 'panne' || e.statut === 'hors-service').map(e => `
        <div class="alert-strip red mb8">
          <span class="alert-strip-icon">🔴</span>
          <div class="alert-strip-body"><div class="title">${e.nom} — ${e.type}</div><div class="sub">Service : ${e.service} · Localisation : ${e.serie}</div></div>
          <div class="alert-strip-action"><button class="btn btn-sm btn-orange-light" onclick="openDiagnostic(${e.id})">Diagnostiquer</button></div>
        </div>`).join('')}
      ${EQUIPEMENTS.filter(e => e.statut === 'maintenance').map(e => `
        <div class="alert-strip orange">
          <span class="alert-strip-icon">🟠</span>
          <div class="alert-strip-body"><div class="title">${e.nom} — Maintenance en cours</div><div class="sub">Service : ${e.service}</div></div>
          <div class="alert-strip-action"><button class="btn btn-sm btn-green-light" onclick="toast('${e.nom} remis en service ✓')">✓ Remettre en service</button></div>
        </div>`).join('')}
    </div>
    <div class="card"><div class="card-header"><div class="card-title">💉 Équipements</div></div>${renderEquipTable(true)}</div>
  </div>`;

PAGE_RENDERERS['technicien_equipements'] = () => `
  <div class="page-header"><h3>Tous les équipements</h3><p>Inventaire complet — État et localisation</p></div>
  <div class="card">
    <div class="card-header">
      <input class="search-input" placeholder="🔍 Rechercher..." style="width:220px">
      <div class="flex gap8"><span class="chip chip-green">✓ opérationnels</span><span class="chip chip-orange">⚠ maintenance</span><span class="chip chip-red">✗ HS/panne</span></div>
    </div>
    ${renderEquipTable(true)}
  </div>`;

PAGE_RENDERERS['technicien_pannes'] = () => `
  <div class="page-header"><h3>Pannes Signalées</h3><p>Demandes de diagnostic à traiter</p></div>
  <div class="card">
    <div class="card-header"><div class="card-title">🔴 Pannes actives</div></div>
    <table class="data-table w100">
      <thead><tr><th>Équipement</th><th>Service</th><th>Signalé le</th><th>Signalé par</th><th>Statut</th><th>Action</th></tr></thead>
      <tbody>
        <tr><td class="fw500">Respirateur #12</td><td>Réanimation</td><td>10/03 07:15</td><td>Leclerc Emma</td><td><span class="chip chip-red">Panne</span></td><td><button class="btn btn-xs btn-orange-light" onclick="openDiagnostic(2)">Diagnostiquer</button></td></tr>
        <tr><td class="fw500">Scanner IRM</td><td>Cardiologie</td><td>10/03 07:30</td><td>Système IoT</td><td><span class="chip chip-red">Hors service</span></td><td><button class="btn btn-xs btn-orange-light" onclick="openDiagnostic(3)">Diagnostiquer</button></td></tr>
        <tr><td class="fw500">Couveuse néonatale</td><td>Psychiatrie</td><td>09/03 14:20</td><td>Martin Sophie</td><td><span class="chip chip-orange">Maintenance</span></td><td><button class="btn btn-xs btn-green-light" onclick="toast('Couveuse remise en service ✓')">✓ Remettre</button></td></tr>
      </tbody>
    </table>
  </div>`;

PAGE_RENDERERS['technicien_maintenance'] = () => `
  <div class="page-header"><h3>Planning Maintenance</h3><p>Interventions planifiées et en cours</p></div>
  <div class="card">
    <div class="card-header"><div class="card-title">🔧 Interventions</div><button class="btn btn-blue btn-sm" onclick="toast('Nouvelle intervention créée')">+ Planifier</button></div>
    <table class="data-table w100">
      <thead><tr><th>Équipement</th><th>Type intervention</th><th>Date prévue</th><th>Technicien</th><th>Statut</th></tr></thead>
      <tbody>
        <tr><td class="fw500">Scanner IRM</td><td>Réparation urgente</td><td>10/03 14:00</td><td>Mercier Alexis</td><td><span class="chip chip-orange">En cours</span></td></tr>
        <tr><td class="fw500">Couveuse néonatale</td><td>Maintenance préventive</td><td>11/03 09:00</td><td>Chevalier Emma</td><td><span class="chip chip-blue">Planifié</span></td></tr>
        <tr><td class="fw500">Respirateur</td><td>Vérification annuelle</td><td>15/03 08:00</td><td>Mercier Alexis</td><td><span class="chip chip-grey">À venir</span></td></tr>
        <tr><td class="fw500">Défibrillateur</td><td>Diagnostic panne</td><td>10/03 11:00</td><td>Chevalier Emma</td><td><span class="chip chip-red">Urgent</span></td></tr>
      </tbody>
    </table>
  </div>`;

PAGE_RENDERERS['technicien_historique'] = PAGE_RENDERERS['admin_historique'];

PAGE_RENDERERS['coordinateur_dashboard'] = () => `
  <div class="grid4 mb16">
    <div class="kpi-card"><div class="kpi-top"><div class="kpi-icon kpi-icon-orange">🔄</div><span class="chip chip-orange">5 en attente</span></div><div class="kpi-value">5</div><div class="kpi-label">Demandes à traiter</div></div>
    <div class="kpi-card"><div class="kpi-top"><div class="kpi-icon kpi-icon-green">✅</div><span class="chip chip-green">Aujourd'hui</span></div><div class="kpi-value">8</div><div class="kpi-label">Transferts organisés</div></div>
    <div class="kpi-card"><div class="kpi-top"><div class="kpi-icon kpi-icon-blue">🏥</div><span class="chip chip-blue">Région</span></div><div class="kpi-value">${HOPITAUX.length}<span> hôp.</span></div><div class="kpi-label">Hôpitaux connectés</div></div>
    <div class="kpi-card"><div class="kpi-top"><div class="kpi-icon kpi-icon-teal">🛏️</div><span class="chip chip-teal">Région</span></div><div class="kpi-value">${HOPITAUX.reduce((s,h)=>s+h.lits.dispos,0)}<span> lits</span></div><div class="kpi-label">Lits disponibles région</div></div>
  </div>
  <div class="grid2 mb16" style="grid-template-columns:1.3fr 1fr;">
    <div class="card">
      <div class="card-header"><div class="card-title">🗺️ Carte régionale</div><span class="chip chip-blue">${HOPITAUX.length} hôpitaux</span></div>
      <div class="map-placeholder">
        <div style="font-size:40px">🗺️</div>
        <div style="font-size:15px;font-weight:600">Carte interactive — Région</div>
        <div style="font-size:12px;opacity:.7">Disponibilité en temps réel par zone</div>
        <div class="flex gap8 mt8" style="flex-wrap:wrap;justify-content:center;">
          ${HOPITAUX.map(h => `<span class="chip ${h.statut === 'critique' ? 'chip-red' : h.statut === 'tension' ? 'chip-orange' : 'chip-green'}">${h.nom.split(' ')[0]} ${h.lits.dispos}🛏</span>`).join('')}
        </div>
      </div>
    </div>
    <div class="card">
      <div class="card-header"><div class="card-title">🔄 Demandes en attente</div><span class="chip chip-orange">${TRANSFERTS.filter(t=>t.statut==='en-attente').length}</span></div>
      ${TRANSFERTS.slice(0,4).map(t => `
        <div class="transfer-item">
          <div class="transfer-info"><strong>${t.patient}</strong><span>${t.from} → ${t.to}</span></div>
          <div class="flex gap4">${renderUrgence(t.urgence)}${renderTransfertStatut(t.statut)}<button class="btn btn-xs btn-blue-light" onclick="toast('Gestion transfert')">Gérer</button></div>
        </div>`).join('')}
    </div>
  </div>
  <div class="card"><div class="card-header"><div class="card-title">🏥 Capacités par hôpital</div></div>${renderHopitaux()}</div>`;

PAGE_RENDERERS['coordinateur_carte'] = () => `
  <div class="page-header"><h3>Carte Régionale Interactive</h3></div>
  <div class="card">
    <div class="map-placeholder" style="height:340px">
      <div style="font-size:52px">🗺️</div>
      <div style="font-size:17px;font-weight:700">Carte interactive — Régions couvertes</div>
      <div style="font-size:13px;opacity:.7">Intégration carte à connecter (Leaflet / Google Maps)</div>
      <div class="flex gap8 mt12" style="flex-wrap:wrap;justify-content:center;">
        ${HOPITAUX.map(h => `<div style="background:rgba(255,255,255,.9);border-radius:8px;padding:8px 14px;text-align:center;min-width:120px;">
          <div style="font-size:12px;font-weight:700;color:var(--text)">${h.nom}</div>
          <div class="flex gap4 mt4" style="justify-content:center"><span class="chip chip-green">${h.lits.dispos} 🛏</span><span class="chip ${h.statut === 'critique' ? 'chip-red' : h.statut === 'tension' ? 'chip-orange' : 'chip-green'}">${h.occupation}%</span></div>
        </div>`).join('')}
      </div>
    </div>
  </div>`;

PAGE_RENDERERS['coordinateur_transferts'] = () => `
  <div class="page-header"><h3>Gestion des Transferts</h3></div>
  <div class="card">
    <div class="card-header"><div class="card-title">🔄 Toutes les demandes</div><button class="btn btn-blue btn-sm" onclick="openDemandeTransfert()">+ Nouvelle demande</button></div>
    ${renderTransfertsTable(true)}
  </div>`;

PAGE_RENDERERS['coordinateur_hopitaux'] = () => `
  <div class="page-header"><h3>Capacités par Hôpital</h3></div>${renderHopitaux()}`;

PAGE_RENDERERS['coordinateur_historique'] = () => `
  <div class="page-header"><h3>Historique & Reçus</h3></div>
  <div class="card">
    <table class="data-table w100">
      <thead><tr><th>Date</th><th>Patient</th><th>Hôp. source</th><th>Hôp. receveur</th><th>Statut</th><th>Reçu</th></tr></thead>
      <tbody>
        ${TRANSFERTS.map(t => `
          <tr>
            <td class="c4">--/--</td>
            <td class="fw500">${t.patient}</td>
            <td>${t.from}</td>
            <td>${t.to}</td>
            <td>${renderTransfertStatut(t.statut)}</td>
            <td><button class="btn btn-xs btn-blue-light" onclick="toast('Reçu téléchargé')">📄 Reçu</button></td>
          </tr>`).join('')}
      </tbody>
    </table>
  </div>`;

PAGE_RENDERERS['regional_dashboard'] = () => `
  <div class="grid4 mb16">
    <div class="kpi-card"><div class="kpi-top"><div class="kpi-icon kpi-icon-blue">🏥</div><span class="chip chip-blue">Région</span></div><div class="kpi-value">${HOPITAUX.length}<span> hôp.</span></div><div class="kpi-label">Établissements suivis</div></div>
    <div class="kpi-card"><div class="kpi-top"><div class="kpi-icon kpi-icon-green">🛏️</div><span class="chip chip-green">Dispo</span></div><div class="kpi-value">${HOPITAUX.reduce((s,h)=>s+h.lits.dispos,0)}</div><div class="kpi-label">Lits disponibles région</div></div>
    <div class="kpi-card"><div class="kpi-top"><div class="kpi-icon kpi-icon-red">🚨</div><span class="chip chip-red">Critique</span></div><div class="kpi-value">${TRANSFERTS.filter(t=>t.urgence==='urgent').length}</div><div class="kpi-label">Transferts en crise</div></div>
    <div class="kpi-card"><div class="kpi-top"><div class="kpi-icon kpi-icon-orange">⚠️</div><span class="chip chip-orange">Actives</span></div><div class="kpi-value">4</div><div class="kpi-label">Alertes régionales</div></div>
  </div>
  <div class="card mb16"><div class="card-header"><div class="card-title">🏥 Vue multi-hôpitaux — Région</div></div>${renderHopitaux()}</div>
  <div class="grid2">
    <div class="card"><div class="card-header"><div class="card-title">🚨 Alertes régionales</div><span class="chip chip-red">4</span></div>${renderAlertesCommunes(false)}</div>
    <div class="card">
      <div class="card-header"><div class="card-title">🔄 Transferts en crise</div></div>
      ${TRANSFERTS.filter(t => t.urgence === 'urgent').map(t => `
        <div class="transfer-item">
          <div class="transfer-info"><strong>${t.patient}</strong><span>${t.from} → ${t.to}</span></div>
          <div class="flex gap4">${renderUrgence(t.urgence)}<button class="btn btn-xs btn-green-light" onclick="toast('Transfert validé ✓')">✓</button><button class="btn btn-xs btn-red-light" onclick="toast('Refusé','err')">✗</button></div>
        </div>`).join('')}
    </div>
  </div>`;

PAGE_RENDERERS['regional_hopitaux'] = PAGE_RENDERERS['coordinateur_hopitaux'];
PAGE_RENDERERS['regional_transferts'] = PAGE_RENDERERS['coordinateur_transferts'];
PAGE_RENDERERS['regional_alertes'] = PAGE_RENDERERS['admin_alertes'];
PAGE_RENDERERS['regional_ressources'] = PAGE_RENDERERS['directeur_ressources'];

PAGE_RENDERERS['source_dashboard'] = () => `
  <div class="grid4 mb16">
    <div class="kpi-card"><div class="kpi-top"><div class="kpi-icon kpi-icon-red">🧑‍🤝‍🧑</div><span class="chip chip-red">Urgent</span></div><div class="kpi-value">${PATIENTS.filter(p=>p.lit==='-').length}</div><div class="kpi-label">Patients sans solution locale</div></div>
    <div class="kpi-card"><div class="kpi-top"><div class="kpi-icon kpi-icon-orange">📤</div><span class="chip chip-orange">${TRANSFERTS.filter(t=>t.statut==='en-attente').length} en attente</span></div><div class="kpi-value">${TRANSFERTS.filter(t=>t.statut==='en-attente').length}</div><div class="kpi-label">Demandes envoyées</div></div>
    <div class="kpi-card"><div class="kpi-top"><div class="kpi-icon kpi-icon-green">🛏️</div><span class="chip chip-orange">Tension</span></div><div class="kpi-value">${HOPITAUX.reduce((s,h)=>s+h.lits.dispos,0)}<span> dispo</span></div><div class="kpi-label">Lits disponibles région</div></div>
    <div class="kpi-card"><div class="kpi-top"><div class="kpi-icon kpi-icon-blue">📋</div><span class="chip chip-blue">Ce mois</span></div><div class="kpi-value">${TRANSFERTS.length}</div><div class="kpi-label">Transferts sortants</div></div>
  </div>
  <div class="grid2 mb16">
    <div class="card">
      <div class="card-header"><div class="card-title">🧑‍🤝‍🧑 Patients sans solution locale</div></div>
      ${PATIENTS.filter(p => p.lit === '-').map(p => `
        <div class="transfer-item">
          <div class="p-av">${p.ip}</div>
          <div class="transfer-info"><strong>${p.nom}</strong><span>${p.service} · Priorité ${p.priorite}</span></div>
          <div class="flex gap4"><span class="priority-badge p${p.priorite}">P${p.priorite}</span><button class="btn btn-xs btn-blue-light" onclick="openDemandeTransfert()">Transférer →</button></div>
        </div>`).join('')}
    </div>
    <div class="card">
      <div class="card-header"><div class="card-title">📤 Demandes envoyées</div></div>
      ${TRANSFERTS.map(t => `
        <div class="transfer-item">
          <div class="transfer-info"><strong>${t.patient}</strong><span>→ ${t.to} · ${t.motif}</span></div>
          <div class="flex gap4">${renderUrgence(t.urgence)}${renderTransfertStatut(t.statut)}</div>
        </div>`).join('')}
    </div>
  </div>`;

PAGE_RENDERERS['source_patients'] = PAGE_RENDERERS['medecin_patients'];
PAGE_RENDERERS['source_transferts'] = PAGE_RENDERERS['admin_transferts'];
PAGE_RENDERERS['source_historique'] = PAGE_RENDERERS['admin_historique'];

function openModal(size = 'modal-sm') {
  document.getElementById('modal').classList.add('show');
  document.getElementById('modal-box').className = `modal ${size}`;
}
function closeModal() {
  document.getElementById('modal').classList.remove('show');
}

function openCreatePatient() {
  document.getElementById('modal-title').textContent = '🧑‍🤝‍🧑 Créer un dossier patient';
  document.getElementById('modal-body').innerHTML = `
    <div class="grid2">
      <div class="form-group"><label class="form-label">Nom</label><input class="form-control" placeholder="Dupont"></div>
      <div class="form-group"><label class="form-label">Prénom</label><input class="form-control" placeholder="Marie"></div>
    </div>
    <div class="grid2">
      <div class="form-group"><label class="form-label">Date de naissance</label><input class="form-control" type="date"></div>
      <div class="form-group"><label class="form-label">Priorité (1-5)</label><select class="form-control"><option value="1">P1 — Critique</option><option value="2">P2 — Urgent</option><option value="3">P3 — Semi-urgent</option><option value="4">P4 — Non urgent</option><option value="5">P5 — Routine</option></select></div>
    </div>
    <div class="form-group"><label class="form-label">État de santé</label><textarea class="form-control" placeholder="Description de l'état initial..."></textarea></div>`;
  document.getElementById('modal-actions').innerHTML = `
    <button class="btn btn-outline" onclick="closeModal()">Annuler</button>
    <button class="btn btn-blue" onclick="toast('Dossier patient créé avec succès ✓');closeModal()">✓ Créer le dossier</button>`;
  openModal('modal-lg');
}

function openPatientFile(id) {
  const p = PATIENTS.find(x => x.id === id);
  if (!p) return;
  const readonly = currentRole === 'directeur';
  document.getElementById('modal-title').textContent = `📋 Dossier — ${p.nom}`;
  document.getElementById('modal-body').innerHTML = `
    <div class="flex gap12 items-center mb16">
      <div class="p-av" style="width:48px;height:48px;font-size:16px">${p.ip}</div>
      <div><div style="font-size:16px;font-weight:700">${p.nom}</div><div class="c4 f12">${p.age} ans · Admis le ${p.date}</div></div>
      <span class="priority-badge p${p.priorite}" style="margin-left:auto">P${p.priorite}</span>
    </div>
    <div class="grid2 mb12">
      <div class="cap-row"><span class="cap-label">Service</span><span class="fw600">${p.service}</span></div>
      <div class="cap-row"><span class="cap-label">Lit attribué</span><span class="fw600">${p.lit}</span></div>
      <div class="cap-row"><span class="cap-label">État</span><span class="chip ${p.etat === 'Critique' ? 'chip-red' : p.etat === 'En attente' ? 'chip-orange' : 'chip-blue'}">${p.etat}</span></div>
      <div class="cap-row"><span class="cap-label">Admission</span><span class="fw600">${p.date}</span></div>
    </div>
    ${!readonly ? `<div class="form-group"><label class="form-label">Observation / Mise à jour</label><textarea class="form-control" placeholder="Ajouter une observation médicale..."></textarea></div>`
    : `<div style="background:var(--bg);border:1px solid var(--border);border-radius:8px;padding:12px;font-size:12px;color:var(--text4);text-align:center">🔒 Accès lecture seule — Aucune modification autorisée</div>`}`;
  document.getElementById('modal-actions').innerHTML = `
    <button class="btn btn-outline" onclick="closeModal()">Fermer</button>
    ${!readonly ? `<button class="btn btn-blue" onclick="toast('Dossier ${p.nom} mis à jour ✓');closeModal()">💾 Enregistrer</button>` : ''}`;
  openModal('modal-md');
}

function openEquipDetail(id) {
  const e = EQUIPEMENTS.find(x => x.id === id);
  if (!e) return;
  document.getElementById('modal-title').textContent = `💉 ${e.nom}`;
  document.getElementById('modal-body').innerHTML = `
    <div class="grid2 mb12">
      <div class="cap-row"><span class="cap-label">Type</span><span class="fw600">${e.type}</span></div>
      <div class="cap-row"><span class="cap-label">Service</span><span class="fw600">${e.service}</span></div>
      <div class="cap-row"><span class="cap-label">Localisation</span><span class="fw600 c4">${e.serie}</span></div>
      <div class="cap-row"><span class="cap-label">Statut</span>${renderEquipStatus(e.statut)}</div>
    </div>`;
  document.getElementById('modal-actions').innerHTML = `<button class="btn btn-outline" onclick="closeModal()">Fermer</button>`;
  openModal('modal-sm');
}

function openEquipStatus(id) {
  const e = EQUIPEMENTS.find(x => x.id === id);
  if (!e) return;
  document.getElementById('modal-title').textContent = `🔧 Modifier statut — ${e.nom}`;
  document.getElementById('modal-body').innerHTML = `
    <p>Statut actuel : ${renderEquipStatus(e.statut)}</p>
    <div class="form-group"><label class="form-label">Nouveau statut</label>
    <select class="form-control" id="new-status">
      <option value="disponible">✅ Disponible — En service</option>
      <option value="maintenance">🔧 Maintenance — En cours</option>
      <option value="hors-service">🔴 Hors service</option>
      <option value="panne">⚠️ Panne signalée</option>
    </select></div>
    <div class="form-group"><label class="form-label">Commentaire technique</label><textarea class="form-control" placeholder="Détails de l'intervention..."></textarea></div>`;
  document.getElementById('modal-actions').innerHTML = `
    <button class="btn btn-outline" onclick="closeModal()">Annuler</button>
    <button class="btn btn-blue" onclick="toast('Statut de ${e.nom} mis à jour ✓');closeModal()">💾 Enregistrer</button>`;
  openModal('modal-md');
}

function openDiagnostic(id) {
  const e = EQUIPEMENTS.find(x => x.id === id);
  if (!e) return;
  document.getElementById('modal-title').textContent = `🔍 Diagnostic — ${e.nom}`;
  document.getElementById('modal-body').innerHTML = `
    <p>Équipement : <strong>${e.nom}</strong> · Service : <strong>${e.service}</strong></p>
    <div class="form-group"><label class="form-label">Nature de la panne</label>
    <select class="form-control"><option>Défaillance électrique</option><option>Panne mécanique</option><option>Défaut capteur</option><option>Calibration nécessaire</option><option>Usure normale</option></select></div>
    <div class="form-group"><label class="form-label">Diagnostic</label><textarea class="form-control" placeholder="Description technique du problème..."></textarea></div>
    <div class="form-group"><label class="form-label">Action préconisée</label>
    <select class="form-control"><option>Réparation sur site</option><option>Remplacement pièce</option><option>Mise hors service</option><option>Retour fabricant</option></select></div>`;
  document.getElementById('modal-actions').innerHTML = `
    <button class="btn btn-outline" onclick="closeModal()">Annuler</button>
    <button class="btn btn-orange" onclick="toast('Diagnostic enregistré — intervention planifiée');closeModal()">📋 Enregistrer diagnostic</button>
    <button class="btn btn-green" onclick="toast('${e.nom} remis en service ✓');closeModal()">✓ Remettre en service</button>`;
  openModal('modal-lg');
}

function openDemandeTransfert() {
  document.getElementById('modal-title').textContent = '🔄 Nouvelle demande de transfert';
  document.getElementById('modal-body').innerHTML = `
    <div class="form-group"><label class="form-label">Patient</label>
    <select class="form-control">${PATIENTS.map(p => `<option>${p.nom} — ${p.service}</option>`).join('')}</select></div>
    <div class="grid2">
      <div class="form-group"><label class="form-label">Service d'origine</label><select class="form-control"><option>Urgences</option><option>Réanimation</option><option>Cardiologie</option><option>Pédiatrie</option><option>Psychiatrie</option></select></div>
      <div class="form-group"><label class="form-label">Niveau d'urgence</label><select class="form-control"><option value="urgent">🔴 Urgent</option><option value="medical">🔵 Médical</option><option value="planifie">⚫ Planifié</option></select></div>
    </div>
    <div class="form-group"><label class="form-label">Hôpital receveur</label>
    <select class="form-control">${HOPITAUX.map(h => `<option>${h.nom} (${h.lits.dispos} lits dispo)</option>`).join('')}</select></div>
    <div class="form-group"><label class="form-label">Ressources nécessaires</label><input class="form-control" placeholder="Ex: lit réanimation + ventilateur"></div>
    <div class="form-group"><label class="form-label">Motif du transfert</label><textarea class="form-control" placeholder="Expliquez le motif..."></textarea></div>`;
  document.getElementById('modal-actions').innerHTML = `
    <button class="btn btn-outline" onclick="closeModal()">Annuler</button>
    <button class="btn btn-blue" onclick="toast('Demande de transfert envoyée au coordinateur ✓');closeModal()">📤 Envoyer la demande</button>`;
  openModal('modal-lg');
}

function openAffectation() {
  document.getElementById('modal-title').textContent = '✅ Affecter une ressource';
  document.getElementById('modal-body').innerHTML = `
    <div class="form-group"><label class="form-label">Patient</label>
    <select class="form-control">${PATIENTS.map(p => `<option>${p.nom} — ${p.service}</option>`).join('')}</select></div>
    <div class="form-group"><label class="form-label">Lit à affecter</label>
    <select class="form-control">${LITS.filter(l => l.statut === 'libre').slice(0,8).map(l => `<option>${l.id} — ${l.service}</option>`).join('')}</select></div>
    <div class="form-group"><label class="form-label">Équipement (optionnel)</label>
    <select class="form-control"><option>— Aucun —</option>${EQUIPEMENTS.filter(e => e.statut === 'disponible').map(e => `<option>${e.nom} — ${e.service}</option>`).join('')}</select></div>`;
  document.getElementById('modal-actions').innerHTML = `
    <button class="btn btn-outline" onclick="closeModal()">Annuler</button>
    <button class="btn btn-green" onclick="toast('Ressource affectée avec succès ✓');closeModal()">✓ Valider l'affectation</button>`;
  openModal('modal-lg');
}

function openObservation() {
  document.getElementById('modal-title').textContent = '📝 Ajouter une observation';
  document.getElementById('modal-body').innerHTML = `
    <div class="form-group"><label class="form-label">Patient</label>
    <select class="form-control">${PATIENTS.map(p => `<option>${p.nom}</option>`).join('')}</select></div>
    <div class="form-group"><label class="form-label">Type</label>
    <select class="form-control"><option>Constantes vitales</option><option>Soin réalisé</option><option>Observation clinique</option><option>Administration médicament</option></select></div>
    <div class="form-group"><label class="form-label">Observation</label><textarea class="form-control" placeholder="Détails de l'observation ou du soin..."></textarea></div>`;
  document.getElementById('modal-actions').innerHTML = `
    <button class="btn btn-outline" onclick="closeModal()">Annuler</button>
    <button class="btn btn-blue" onclick="toast('Observation enregistrée ✓');closeModal()">💾 Enregistrer</button>`;
  openModal('modal-md');
}

function openSignalerProbleme() {
  document.getElementById('modal-title').textContent = '⚠️ Signaler un problème';
  document.getElementById('modal-body').innerHTML = `
    <div class="form-group"><label class="form-label">Équipement concerné</label>
    <select class="form-control">${EQUIPEMENTS.map(e => `<option>${e.nom} — ${e.service}</option>`).join('')}</select></div>
    <div class="form-group"><label class="form-label">Nature du problème</label>
    <select class="form-control"><option>Dysfonctionnement</option><option>Panne totale</option><option>Consommable manquant</option><option>Alarme intempestive</option></select></div>
    <div class="form-group"><label class="form-label">Description</label><textarea class="form-control" placeholder="Décrivez le problème observé..."></textarea></div>`;
  document.getElementById('modal-actions').innerHTML = `
    <button class="btn btn-outline" onclick="closeModal()">Annuler</button>
    <button class="btn btn-orange" onclick="toast('Problème signalé au technicien biomédical ✓');closeModal()">📢 Signaler</button>`;
  openModal('modal-md');
}

function onLitClick(id, statut) {
  if (currentRole === 'admin') {
    if (statut === 'libre') {
      document.getElementById('modal-title').textContent = `🛏️ Affecter le lit ${id}`;
      document.getElementById('modal-body').innerHTML = `
        <div class="form-group"><label class="form-label">Patient à affecter</label>
        <select class="form-control">${PATIENTS.filter(p => p.lit === '-').map(p => `<option>${p.nom}</option>`).join('') || '<option>— Aucun patient en attente —</option>'}</select></div>`;
      document.getElementById('modal-actions').innerHTML = `
        <button class="btn btn-outline" onclick="closeModal()">Annuler</button>
        <button class="btn btn-green" onclick="toast('Lit ${id} affecté ✓');closeModal()">✓ Affecter</button>`;
      openModal('modal-sm');
    } else {
      toast(`Lit ${id} — ${statut === 'occupe' ? 'occupé' : 'en maintenance'}`, 'warn');
    }
  } else {
    toast(`Lit ${id} — ${statut}`);
  }
}

let _toastT;
function toast(msg, type = '') {
  const t = document.getElementById('toast');
  t.textContent = (type === '' ? '✓ ' : type === 'warn' ? 'ℹ️ ' : type === 'err' ? '✗ ' : '') + msg;
  t.className = 'toast show' + (type === 'err' ? ' err' : type === 'warn' ? ' warn' : '');
  clearTimeout(_toastT);
  _toastT = setTimeout(() => t.classList.remove('show'), 3200);
}
</script>
<?php endif; ?>
</body>
</html>
