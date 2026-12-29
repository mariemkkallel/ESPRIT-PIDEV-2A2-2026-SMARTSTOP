<?php
declare(strict_types=1);
date_default_timezone_set('Africa/Tunis');
ini_set('session.use_strict_mode','1'); ini_set('session.cookie_httponly','1'); ini_set('session.cookie_samesite','Lax'); ini_set('session.use_only_cookies','1');
if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off') ini_set('session.cookie_secure','1');
session_start();
if (isset($_SESSION['last_activity']) && time()-$_SESSION['last_activity']>1800) { $_SESSION=[]; session_regenerate_id(true); }
$_SESSION['last_activity'] = time();
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data: https://thumb.wikimedia.org https://tile.openstreetmap.org https://unpkg.com; script-src 'self' https://unpkg.com; style-src 'self' https://unpkg.com 'unsafe-inline'; connect-src 'self' https://photon.komoot.io https://router.project-osrm.org; frame-ancestors 'none'; form-action 'self' https://checkout.stripe.com; base-uri 'self'");
header('Cache-Control: no-store');
require_once __DIR__ . '/Controllers/Controllers.php';
function e($value): string { return htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8'); }
function go(string $action): void { header('Location: index.php?action='.$action); exit; }
try {
$authController=new AuthController(); $current=$authController->currentUser(); $roles=AuthController::ROLES; $csrfToken=$authController->getCsrfToken(); $action=$_GET['action']??'home'; $post=$_SERVER['REQUEST_METHOD']==='POST'; $errors=[]; $old=[]; $adminLayout=false; $target=null;

if (in_array($action,['ss_language','ss_photo','ss_photo_save','ss_stats','ss_presence','ss_review'],true)) {
    try { SmartStopOptionsController::handle($action,$authController,$current); }
    catch (PDOException $ex) { error_log($ex->getMessage()); http_response_code(503); exit('Options indisponibles. Importez les nouvelles tables de smartstop.sql.'); }
}
switch ($action) {
case 'iot':
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    $iotRespond = static function (int $status, array $data): void {
        http_response_code($status);
        echo json_encode($data);
        exit;
    };
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $iotRespond(405, ['error' => 'POST requis']);
    }
    $authorization = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    if (!preg_match('/^Bearer ([a-f0-9]{64})$/D', $authorization, $iotMatch)) {
        $iotRespond(401, ['error' => 'Authentification requise']);
    }
    $iotRaw = file_get_contents('php://input', false, null, 0, 4097);
    if (!is_string($iotRaw) || strlen($iotRaw) > 4096) {
        $iotRespond(413, ['error' => 'Requête trop grande']);
    }
    try {
        $iotPayload = json_decode($iotRaw, true, 16, JSON_THROW_ON_ERROR);
        if (!is_array($iotPayload)) {
            $iotRespond(400, ['error' => 'JSON invalide']);
        }
        $iotResult = (new ReglageController())->ingest($iotPayload, $iotMatch[1]);
        if (!$iotResult) {
            $iotRespond(403, ['error' => 'Station ou clé invalide']);
        }
        $iotRespond(200, $iotResult);
    } catch (InvalidArgumentException | JsonException $exception) {
        $iotRespond(422, ['error' => 'Données invalides']);
    } catch (Throwable $exception) {
        error_log($exception->getMessage());
        $iotRespond(500, ['error' => 'Service indisponible']);
    }
    break;
case 'green_day':
    require_once __DIR__ . '/Controllers/Controllers.php'; $gm=new CommunityModel(); $green=$gm->green(); if(!$green){if($post){http_response_code(403);exit("Inscriptions fermées.");}go("home");}
    if($post){$current=$authController->requireAuth();$authController->checkPost();try{if(!$green)throw new InvalidArgumentException('Inscriptions fermées.');$sent=(new CommunityController())->register($gm,$green,$current,$_POST);$_SESSION['green_flash']=$sent?'Inscription enregistrée. Email envoyé.':'Inscription enregistrée. Email non envoyé.';go('green_day');}catch(InvalidArgumentException $ex){$errors=[$ex->getMessage()];}}
    require __DIR__.'/Views/Publicite/observations_green_day.php';break;

case 'incident_photo':
    $current=$authController->requireAuth();
    if ($current->getRole() === 'user') { http_response_code(403); exit('Les détails des incidents ne sont pas accessibles avec ce compte.'); }
    require_once __DIR__ . '/Models/Models.php';
    IncidentPhotoModel::afficher($current,(int)($_GET['id']??0),false); break;
case 'incident_notification_count':
    $current=$authController->requireAuth(); require_once __DIR__ . '/Models/Models.php';
    header('Content-Type: application/json'); try { echo json_encode(['count'=>(new IncidentNotificationModel())->count($current->getId(),$current->getRole())]); } catch(PDOException $ex){http_response_code(503);echo json_encode(['count'=>null]);} exit;
case 'incident_notifications':
    $current=$authController->requireAuth();
    require_once __DIR__ . '/Controllers/Controllers.php';
    (new IncidentNotificationController())->inbox($current,$authController,$post,$csrfToken);
    break;


case 'incident_partenaires':
    $current = $authController->requireRole('admin');
    (new IncidentNotificationController())->partenaires($current, $authController, $post, $csrfToken);
    break;
case 'community':
    $current = $authController->requireRole('admin');
    $gm = new CommunityModel();
    if ($post) {
        $authController->checkPost();
        try { (new CommunityController())->save($gm, $_POST); go('community'); }
        catch (InvalidArgumentException $ex) { $errors = [$ex->getMessage()]; }
    }
    require __DIR__ . '/Views/Publicite/observations_community.php';
    break;
case 'observation':
    $current = $authController->requireAuth();
    if (!in_array($current->getRole(), ['admin','user'], true)) { http_response_code(403); exit('Accès interdit.'); }
    $oc = new ObservationController();
    if ($post) {
        if ($current->getRole() !== 'admin') { http_response_code(403); exit('Consultation uniquement.'); }
        $authController->checkPost();
        try { $oc->save($_POST); go('observation'); }
        catch (InvalidArgumentException $ex) { $errors = [$ex->getMessage()]; }
    }
    require __DIR__ . ($current->getRole() === 'user' ? '/Views/Publicite/observations_consultation.php' : '/Views/Publicite/observations_liste.php');
    break;
case 'admin_abonnements':
    $current = $authController->requireRole('admin');
    $ac = new AbonnementController();
    $result = '';
    if ($post) {
        $authController->checkPost();
        try { $ac->admin($_POST); go('admin_abonnements'); }
        catch (InvalidArgumentException $ex) { $errors = [$ex->getMessage()]; }
    }
    require __DIR__ . '/Views/Abonnement/abonnements_gestion.php';
    break;
case 'trajets':
    $current = $authController->requireAuth();
    if (!in_array($current->getRole(), ['admin','user'], true)) { http_response_code(403); exit('Accès interdit.'); }
    if ($post && $current->getRole() !== 'admin') { http_response_code(403); exit('Consultation uniquement.'); }
    $tc = new TrajetController();
    $stations = (new StationController())->all();
    if ($post) {
        $authController->checkPost();
        try {
            if (($_POST['op'] ?? '') === 'delete') $tc->delete((int)($_POST['id'] ?? 0));
            else $tc->save($_POST);
            go('trajets');
        } catch (InvalidArgumentException $ex) { $errors = [$ex->getMessage()]; }
    }
    $trajets = $tc->all();
    require __DIR__ . ($current->getRole() === 'user' ? '/Views/StationsBus/trajets_consultation.php' : '/Views/StationsBus/trajets_liste.php');
    break;
case 'admin_stations': case 'reglages': case 'station_history':
    $current = $authController->requireAuth();
    if ($action === 'admin_stations' && $current->getRole() !== 'admin') { http_response_code(403); exit('Accès interdit.'); }
    if (!in_array($current->getRole(), ['admin','user'], true)) { http_response_code(403); exit('Accès interdit.'); }
    if ($post && $current->getRole() !== 'admin') { http_response_code(403); exit('Consultation uniquement.'); }
    $reglageController = new ReglageController();
    $stationController = new StationController();
    $secret = null;
    $notice = $_SESSION['station_notice'] ?? '';
    unset($_SESSION['station_notice']);
    if ($post) {
        $authController->checkPost();
        $id = (int)($_POST['id'] ?? 0);
        $op = $_POST['op'] ?? '';
        if (!in_array($op, $action === 'admin_stations' ? ['save','delete','add_bus'] : ($action === 'reglages' ? ['threshold','remove_threshold','status'] : []), true)) {
            http_response_code(400); exit('Action invalide.');
        }
        switch ($op) {
            case 'save': $errors = $stationController->save($_POST); break;
            case 'delete': $errors = $stationController->delete($id); break;
            case 'add_bus': $errors = $stationController->saveBus($_POST); break;
            case 'threshold': $errors = $reglageController->reglage($id, $_POST['seuil'] ?? null, $_POST['seuil_chauffage'] ?? null); break;
            case 'remove_threshold': $reglageController->removeReglage($id); break;
            case 'status': $errors = $reglageController->updateStatus($id, $_POST['statut'] ?? null); break;
        }
        if (!$errors && !$secret) { $_SESSION['station_notice'] = 'Opération enregistrée.'; go($action === 'admin_stations' ? 'admin_stations' : 'reglages'); }
    }
    if (!$post) $reglageController->refresh();
    $stations = $stationController->all();
    try { $buses = $action === 'admin_stations' ? $stationController->busesAvecIncidents() : []; } catch (Throwable $e) { $buses = []; }
    $selected = null;
    foreach ($stations as $station) if ($station->getId() === (int)($_GET['id'] ?? 0)) $selected = $station;
    if ($action === 'station_history') {
        if (!$selected) { http_response_code(404); exit('Station introuvable.'); }
        $reglageStats = (new ReglageStatistiquesController())->data((int)$selected->getId(), $_GET);
        if (($_GET['export'] ?? '') === 'csv') { ReglageStatistiquesController::csv($reglageStats); exit; }
    }
    $adminStationView = $action === 'admin_stations' ? 'StationsBus/stations_gestion' : ($action === 'reglages' ? 'Reglages/reglages_liste' : 'Reglages/reglages_historique');
    if ($action === 'reglages' && $current->getRole() === 'user') {
        require __DIR__ . '/Views/Reglages/reglages_consultation.php';
    } else {
        require __DIR__ . '/Views/' . $adminStationView . '.php';
    }
    break;
case 'incidents':
    $current = $authController->requireAuth();
    if (!in_array($current->getRole(), ['admin','driver','security'], true)) { http_response_code(403); exit('La consultation des incidents est réservée aux chauffeurs, agents de sécurité et administrateurs.'); }
    $incidentController = new IncidentController();
    $incidentErrorAction = '';
    if ($post) {
        $authController->checkPost();
        try {
            $incidentController->traiter($current, $_POST);
            $_SESSION['incident_notice'] = 'L’opération sur l’incident a été enregistrée.';
            $returnTo = is_string($_POST['return_to'] ?? null) ? $_POST['return_to'] : 'incidents';
            go($current->getRole() === 'admin' && $returnTo === 'admin' ? 'admin' : 'incidents');
        } catch (InvalidArgumentException $ex) { $errors[] = $ex->getMessage(); }
        catch (Throwable $ex) { error_log('SmartStop incident action: ' . $ex->getMessage()); $incidentErrorAction = 'La modification n’a pas pu être enregistrée. Vérifiez la base smartstop.'; }
    }
    $incidentPageData = $incidentController->listeData($current);
    extract($incidentPageData, EXTR_SKIP);
    if ($incidentErrorAction !== '') $incidentError = $incidentErrorAction;
    $title = 'Gestion des incidents';
    $action = 'incidents';
    $csrfToken = $authController->getCsrfToken();
    require __DIR__ . '/Views/Incidents/incidents_liste.php';
    break;
case 'reservations_speciales':
    $current = $authController->requireAuth();
    if (!in_array($current->getRole(), ['admin','driver'], true)) { http_response_code(403); exit('La consultation des réservations spéciales est réservée aux chauffeurs et administrateurs.'); }
    $reservationController = new ReservationSpecialeController();
    $reservationErrorAction = '';
    if ($post) {
        try {
            $reservationController->enregistrerResultat($current, $authController, $_POST);
            $_SESSION['reservation_notice'] = 'Le résultat de la réservation a été enregistré.';
            go('reservations_speciales');
        } catch (InvalidArgumentException $ex) { $errors[] = $ex->getMessage(); }
        catch (Throwable $ex) { error_log('SmartStop reservation status update: ' . $ex->getMessage()); $reservationErrorAction = 'La modification du résultat n’a pas pu être enregistrée. Vérifiez la table reservations_speciales.'; }
    }
    $reservationPageData = $reservationController->listeData($current);
    extract($reservationPageData, EXTR_SKIP);
    if ($reservationErrorAction !== '') $reservationError = $reservationErrorAction;
    $title = 'Réservations spéciales';
    $action = 'reservations_speciales';
    $csrfToken = $authController->getCsrfToken();
    require __DIR__ . '/Views/ReservationsSpeciales/reservations_speciales_liste.php';
    break;

case 'interventions':
    $current = $authController->requireAuth();
    if ($current->getRole() === 'user') { http_response_code(403); exit('Le suivi détaillé des incidents n’est pas accessible avec ce compte.'); }
    require_once __DIR__ . '/Controllers/Controllers.php';
    (new InterventionController())->page($current, $authController, $post, $csrfToken);
    break;

case 'stripe_success':
$current=$authController->requireAuth(); require_once __DIR__ . '/Controllers/Controllers.php'; $ac=new AbonnementController();
try { $id=$ac->confirmerCheckoutStripe($current->getId(),(string)($_GET['session_id']??'')); go('paiement_confirmation&id='.$id); }
catch(Throwable $ex){ $_SESSION['abonnement_error']=$ex->getMessage(); go('abonnements'); }
break;
case 'stripe_cancel':
$current=$authController->requireAuth(); $_SESSION['abonnement_notice']='Paiement annulé. Aucun abonnement n’a été activé et aucun paiement n’a été enregistré.'; go('abonnements'); break;
case 'paiement_confirmation':
$current=$authController->requireAuth(); require_once __DIR__ . '/Controllers/Controllers.php'; $ac=new AbonnementController(); $receipt=null; foreach($ac->m->liste($current->getId()) as $a){if((int)$a['id']===(int)($_GET['id']??0)){$receipt=$a;break;}} if(!$receipt){http_response_code(404);exit('Reçu introuvable.');} require __DIR__.'/Views/Abonnement/abonnements_confirmation.php';break;
case 'abonnements':
case 'controle_acces':
    $current = $authController->requireAuth();
    $ac = new AbonnementController();
    $result = '';

    if ($action === 'controle_acces' && !in_array($current->getRole(), ['admin', 'security'], true)) {
        http_response_code(403);
        exit('Accès interdit.');
    }

    if ($post) {
        
        
        $authController->checkPost();

        try {
            if ($action === 'controle_acces') {
                $result = $ac->verifier($current->getId(), $_POST);
            } elseif (($_POST['op'] ?? '') === 'cancel_own') {
                $ac->m->cancelForUser((int) ($_POST['id'] ?? 0), $current->getId());
                $_SESSION['abonnement_notice'] = 'Votre abonnement a été annulé. Votre SmartPass+ et son QR Code ne sont plus valides.';
                go('abonnements');
            } elseif (($_POST['mode'] ?? '') === 'carte') {
                $checkoutUrl = $ac->creerCheckoutStripe($current->getId(), $_POST);

                
                header('Location: ' . $checkoutUrl, true, 303);
                exit;
            } else {
                $id = $ac->souscrire($current->getId(), $_POST);
                go('paiement_confirmation&id=' . $id);
            }
        } catch (Throwable $ex) {
            $errors[] = $ex->getMessage();
        }
    }

    if (!empty($_SESSION['abonnement_error'])) {
        $errors[] = $_SESSION['abonnement_error'];
        unset($_SESSION['abonnement_error']);
    }

    if (!empty($_SESSION['abonnement_notice'])) {
        $result = $_SESSION['abonnement_notice'];
        unset($_SESSION['abonnement_notice']);
    }

    require __DIR__ . '/Views/Abonnement/abonnements_' .
        ($action === 'controle_acces' ? 'controle' : 'liste') . '.php';
    break;

case 'signaler_incident':
    $current = $authController->requireAuth();
    if (!in_array($current->getRole(), ['user', 'driver', 'admin'], true)) {
        http_response_code(403);
        exit('Les utilisateurs, les chauffeurs et les administrateurs peuvent signaler un incident.');
    }
    require_once __DIR__ . '/Controllers/Controllers.php';
    $incidentController = new IncidentController();
    $incidentStation = $incidentController->station((int) ($_GET['id'] ?? 0));
    if (!$incidentStation) { http_response_code(404); exit('Station introuvable.'); }
    $availableBuses = $incidentController->buses();
    if ($post) {
        $authController->checkPost();
        try {
            $incidentId = $incidentController->signaler($current, $_POST, $_FILES);
            $_SESSION['incident_notice'] = 'Votre signalement n°' . $incidentId . ' a été enregistré et les notifications internes ont été créées.';
            go('stations');
        } catch (InvalidArgumentException $exception) {
            $errors[] = $exception->getMessage();
            $old = $_POST;
        }
    }
    require __DIR__ . '/Views/Incidents/incidents_signaler.php';
    break;

case 'favorite_toggle': $current=$authController->requireAuth(); $authController->checkPost(); require_once __DIR__ . '/Controllers/Controllers.php'; (new FavoriController())->set($current->getId(),(int)($_POST['id']??0),($_POST['op']??'')==='add'); $favId=(int)($_POST['id']??0); $retour=$_POST['retour']??'favoris'; go($retour==='station_details'?'station_details&id='.$favId:($retour==='stations'?'stations#station-'.$favId:'favoris')); break;
case 'reservation_speciale':
    $current=$authController->requireRole('user');
    require_once __DIR__ . '/Controllers/Controllers.php';
    $reservationController=new ReservationController();
    $availableStations=$reservationController->model->stationsDisponibles();
    $occupiedSpecialSeats=$reservationController->model->placesOccupees();
    $reservationBlocked=$reservationController->model->possedeAbonnementActif($current->getId());
    if($post){
        $authController->checkPost();
        if(!$reservationBlocked){
            try{
                $reservation=$reservationController->creer($current->getId(),$_POST);
                $typeLabels=['livraison'=>'livraison','touristique'=>'touristique','prioritaire'=>'prioritaire'];
                $_SESSION['reservation_notice']='Réservation effectuée avec succès ! Votre réservation n°'.$reservation['id'].' ('.($typeLabels[$reservation['type']]??'assistance').') a été enregistrée pour '.number_format((float)$reservation['montant'],3,',',' ').' DT.';
                go('home');
            }catch(InvalidArgumentException $ex){$errors=[$ex->getMessage()];$old=$_POST;}
        }
    }
    require __DIR__.'/Views/ReservationsSpeciales/reservation_speciale.php';
    break;
case 'favoris': case 'stations': case 'station_details': $incidentNotice=$_SESSION['incident_notice']??''; unset($_SESSION['incident_notice']); require_once __DIR__ . '/Controllers/Controllers.php'; $stationController=new StationController(); (new ReglageController())->refresh(); $stations=$stationController->all(); try{$buses=$stationController->busesAvecIncidents();}catch(Throwable $e){$buses=[];} try{$incidentsOuverts=$stationController->incidentsOuverts();}catch(Throwable $e){$incidentsOuverts=[];} require_once __DIR__ . '/Controllers/Controllers.php'; $favoriteIds=$current?(new FavoriController())->ids($current->getId()):[]; if($action==='favoris'){ $current=$authController->requireAuth(); $stations=array_values(array_filter($stations,fn($s)=>in_array($s->getId(),$favoriteIds,true))); } $selected=null; foreach($stations as $s) if($s->getId()===(int)($_GET['id']??0)) $selected=$s; if($action==='station_details'&&!$selected){http_response_code(404);exit('Station introuvable.');} $trajetsStation=$selected?array_values(array_filter((new TrajetController())->all(),fn($t)=>in_array($selected->getId(),[(int)$t['depart'],(int)$t['destination']],true))):[]; require __DIR__.'/Views/StationsBus/stations_'.($action==='station_details'?'details':'liste').'.php'; break;
case 'home': require __DIR__.'/Views/Utilisateur/home.php'; break;
case 'login': case 'register':
    if ($current) {
        if ($current->getRole() === 'admin') go('admin');
        if (in_array($current->getRole(), ['driver', 'security'], true)) go('dashboard');
        go('home');
    }
    if ($post) {
        if ($action === 'login') {
            $ssPreviousLanguage=$_SESSION['ss_language']??null;
            $ssPreviousVisit=$_SESSION['ss_visit_token']??null;
            $errors = $authController->login($_POST);
            if (!$errors) {
                if ($ssPreviousLanguage!==null) $_SESSION['ss_language']=$ssPreviousLanguage;
                if ($ssPreviousVisit!==null) $_SESSION['ss_visit_token']=$ssPreviousVisit;
                $loggedRole = $_SESSION['role'] ?? 'user';
                if ($loggedRole === 'admin') go('admin');
                if (in_array($loggedRole, ['driver', 'security'], true)) go('dashboard');
                go('home');
            }
        } else {
            $errors = $authController->register($_POST);
            $pendingRegistration = $_SESSION['registration_otp'] ?? null;
            $submittedEmail = strtolower(trim((string)($_POST['email'] ?? '')));
            $pendingEmail = strtolower((string)($pendingRegistration['data']['email'] ?? ''));
            $pendingValid = $pendingRegistration
                && $pendingEmail === $submittedEmail
                && (int)($pendingRegistration['expires'] ?? 0) >= time()
                && (int)($pendingRegistration['attempts'] ?? 0) < 5;
            if (!$errors && $pendingValid) {
                go('verify_registration');
            }
        }
        $old = $_POST;
    }
    require __DIR__.'/Views/Utilisateur/'.($action==='login'?'login':'register').'.php';
    break;
case 'verify_registration':
    if ($current) go('profile');
    if (empty($_SESSION['registration_otp'])) go('register');
    if ($post) {
        if (isset($_POST['resend'])) { $errors=$authController->resendRegistrationCode(); if (!$errors) go('verify_registration'); }
        else { $errors=$authController->verifyRegistrationCode($_POST); if (!$errors) go('login&registered=1'); }
    }
    require __DIR__.'/Views/Utilisateur/verify_registration.php'; break;
case 'forgot_password':
    if ($current) go('profile');
    if ($post) { $errors=$authController->requestPasswordReset($_POST); $old=$_POST; if (!$errors) go('verify_code'); }
    require __DIR__.'/Views/Utilisateur/forgot_password.php'; break;
case 'verify_code':
    if ($current) go('profile');
    if (empty($_SESSION['otp'])) go('forgot_password');
    if ($post) { if (isset($_POST['resend'])) { $errors=$authController->resendResetCode(); if (!$errors) go('verify_code'); } else { $errors=$authController->verifyResetCode($_POST); if (!$errors) go('reset_password'); } }
    require __DIR__.'/Views/Utilisateur/verify_code.php'; break;
case 'reset_password':
    if ($current) go('profile');
    if (!$authController->hasResetGrant()) go('forgot_password');
    if ($post) { $errors=$authController->resetPassword($_POST); if (!$errors) go('login&reset=1'); }
    require __DIR__.'/Views/Utilisateur/reset_password.php'; break;
case 'dashboard':
     
     
     
    $current = $authController->requireAuth();
    $dashboardRole = $current->getRole();
    if ($dashboardRole === 'admin') {
        go('admin');
    }
    if (!in_array($dashboardRole, ['driver', 'security'], true)) {
        http_response_code(403);
        exit('Accès au tableau de bord interdit pour ce rôle.');
    }
    $roles = AuthController::ROLES;
    $csrfToken = $authController->getCsrfToken();
    $title = 'Tableau de bord';
    $action = 'dashboard';
    require __DIR__ . '/Views/Utilisateur/user_space.php';
    break;
case 'admin': require_once __DIR__ . '/Controllers/Controllers.php'; (new AdminController($authController))->dashboard(); break;
case 'show': require_once __DIR__ . '/Controllers/Controllers.php'; (new AdminController($authController))->show((int)($_GET['id']??0)); break;
case 'users':
    $current=$authController->requireRole('admin'); $adminLayout=true; $search=is_string($_GET['q']??null)?trim($_GET['q']):''; $users=$authController->getAllUsers($search); $filterRole=is_string($_GET['role']??null)&&isset($roles[$_GET['role']])?$_GET['role']:''; if ($filterRole!=='') $users=array_values(array_filter($users,fn($u)=>$u->getRole()===$filterRole)); $counts=[]; foreach ($roles as $key=>$label) $counts[$key]=$authController->countByRole($key); require __DIR__.'/Views/Utilisateur/admin_space.php'; break;
case 'profile':
    $current=$authController->requireAuth(); $adminLayout=$current->getRole()==='admin'; $notice=$_SESSION['profile_notice']??''; unset($_SESSION['profile_notice']); require __DIR__.'/Views/Utilisateur/profile.php'; break;
case 'profile_delete':
    $current=$authController->requireAuth();
    if ($post) { $errors=$authController->deleteOwnAccount($_POST); if (!$errors) go('login&deleted=1'); }
    require __DIR__.'/Views/Utilisateur/profile_delete.php'; break;
case 'create_admin': case 'create': case 'edit': case 'profile_edit':
    $adminLayout=$action!=='profile_edit'; $current=$adminLayout?$authController->requireRole('admin'):$authController->requireAuth(); if ($current->getRole()==='admin') $adminLayout=true;
    if ($action==='profile_edit') $target=$current; elseif ($action==='edit') { $target=$authController->findById((int)($_GET['id']??0)); if (!$target) { http_response_code(404); exit('Compte introuvable.'); } }
    if ($post) { $errors=$action==='create_admin' ? $authController->createAdmin($_POST) : $authController->save($_POST,$target,$action!=='profile_edit'); if (!$errors) { if ($action==='profile_edit') { $_SESSION['profile_notice']='Vos informations ont été modifiées avec succès.'; go('profile'); } go('users'); } $old=$_POST; }
    require __DIR__.'/Views/Utilisateur/user_form.php'; break;
case 'delete': $authController->delete((int)($_POST['id']??0)); go('users'); break;
case 'logout': $authController->requireAuth(); $authController->checkPost(); SmartStopOptionsController::leave(); $authController->logout(); go('login'); break;
default: http_response_code(404); echo 'Page introuvable.';
}
} catch (PDOException $ex) { error_log($ex->getMessage()); http_response_code(500); echo 'Base de données indisponible. Vérifiez config.php et importez le fichier SQL.'; }
