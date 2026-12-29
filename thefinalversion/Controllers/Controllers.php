<?php
 
require_once __DIR__ . '/../Models/Models.php';

 
class AuthController {
    private PDO $db;
    public const ROLES = ['user'=>'Utilisateur simple','admin'=>'Administrateur','driver'=>'Chauffeur','security'=>'Agent de sécurité'];
    public function __construct() { $this->db = Database::getConnexion(); }
    private function query(string $sql, array $params = []): PDOStatement { $stmt=$this->db->prepare($sql); $stmt->execute($params); return $stmt; }
    public static function isAuthenticated(): bool { return !empty($_SESSION['user_id']); }
    public function getCsrfToken(): string { return $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32)); }
    private function verifyCsrfToken($token): bool { return is_string($token) && isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'],$token); }
    public function checkPost(): void { if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->verifyCsrfToken($_POST['csrf_token'] ?? null)) { http_response_code(403); exit('Requête ou jeton de sécurité invalide.'); } }
    public function findById(int $id): ?UserModel { $row=$this->query('SELECT * FROM users WHERE id=?',[$id])->fetch(); return $row ? UserModel::fromArray($row) : null; }
    private function findByEmail(string $email): ?UserModel { $row=$this->query('SELECT * FROM users WHERE email=?',[$email])->fetch(); return $row ? UserModel::fromArray($row) : null; }
    private function accountIsActive(int $id): bool { $status=$this->query('SELECT account_status FROM users WHERE id=?',[$id])->fetchColumn(); return $status===false || $status==='active'; }
    public function currentUser(): ?UserModel { if (!self::isAuthenticated()) return null; $u=$this->findById((int)$_SESSION['user_id']); if (!$u || !$this->accountIsActive($u->getId())) { $this->logout(); header('Location: index.php?action=login'); exit; } $_SESSION['role']=$u->getRole(); $_SESSION['username']=$u->getUsername(); return $u; }
    public function requireAuth(): UserModel { $u=$this->currentUser(); if (!$u) { header('Location: index.php?action=login'); exit; } return $u; }
    public function requireRole(string $role): UserModel { $u=$this->requireAuth(); if ($u->getRole()!==$role) { http_response_code(403); exit('Accès interdit.'); } return $u; }
    public function login(array $post): array { $this->checkPost(); $email=trim($this->field($post,'email')); $password=$this->field($post,'password'); if ((!filter_var($email,FILTER_VALIDATE_EMAIL) || !preg_match('/^[^\s@]+@[^\s@]+\.[^\s@]+$/D',$email)) || strlen($email)>150 || $password==='' || strlen($password)>72 || str_contains($password,"\0")) return ['Email ou mot de passe incorrect.']; $u=$this->findByEmail($email); if (!$u || !password_verify($password,$u->getPassword()) || !$this->accountIsActive($u->getId())) return ['Email ou mot de passe incorrect.']; session_regenerate_id(true); $_SESSION=['user_id'=>$u->getId(),'username'=>$u->getUsername(),'role'=>$u->getRole(),'last_activity'=>time()]; return []; }
    public function logout(): void { $_SESSION=[]; $p=session_get_cookie_params(); setcookie(session_name(),'', ['expires'=>time()-42000,'path'=>$p['path'],'domain'=>$p['domain'],'secure'=>$p['secure'],'httponly'=>true,'samesite'=>'Lax']); session_destroy(); }
    private function field(array $p,string $key): string { return is_string($p[$key] ?? null) ? $p[$key] : ''; }
    public function register(array $post): array {
        return $this->save($post,null,false);
    }
    public function save(array $post, ?UserModel $target, bool $admin): array {
        $this->checkPost(); if ($admin) $actor=$this->requireRole('admin'); elseif ($target) { $actor=$this->requireAuth(); if ($actor->getId()!==$target->getId()) { http_response_code(403); exit; } }
        $phone=$this->field($post,'phone'); $name=trim($this->field($post,'username')); $email=trim($this->field($post,'email')); $password=$this->field($post,'password'); $role=($admin && $target)?$this->field($post,'role'):($target?$target->getRole():$this->field($post,'role')); $errors=[];
        if (!preg_match('/^[a-zA-Z0-9_-]{3,50}$/D',$name)) $errors[]='Nom : 3 à 50 lettres, chiffres, tirets ou underscores.';
        if ((!filter_var($email,FILTER_VALIDATE_EMAIL) || !preg_match('/^[^\s@]+@[^\s@]+\.[^\s@]+$/D',$email))||strlen($email)>150) $errors[]='Email invalide.';
        if (!preg_match('/^[0-9]{8}$/D',$phone)) $errors[]='Téléphone : exactement 8 chiffres.';
        if ((!$target || $password!=='') && (preg_match_all('/./us',$password)<6 || strlen($password)>72 || preg_match('/[\s\x00]/u',$password) || !preg_match('/[A-Z]/',$password) || !preg_match('/[a-z]/',$password) || !preg_match('/[0-9]/',$password) || !preg_match('/[^A-Za-z0-9\s]/u',$password))) $errors[]='Mot de passe : minimum 6 caractères, une majuscule, une minuscule, un chiffre et un symbole, sans espace (72 octets max).';
        if ($password!==$this->field($post,'password_confirm')) $errors[]='Les mots de passe ne correspondent pas.';
        if (!isset(self::ROLES[$role]) || (!$admin && !$target && !in_array($role,['user'],true))) $errors[]='Rôle invalide.';
        if ($admin && $target && $actor->getId()===$target->getId() && $role!=='admin') $errors[]='Vous ne pouvez pas retirer votre propre rôle administrateur.';
        if ($this->query('SELECT id FROM users WHERE (email=? OR username=?) AND id<>?',[$email,$name,$target?$target->getId():0])->fetch()) $errors[]='Email ou nom déjà utilisé.';
        if ($errors) return $errors;
        $u=$target??new UserModel(); $u->setUsername($name); $u->setEmail($email); $u->setPhone($phone); $u->setRole($role); if ($password!=='') $u->setPassword(password_hash($password,PASSWORD_DEFAULT));
        if (!$target && !$admin) {
            if (!$this->mailConfigured()) return [$this->mailConfigurationError()];
            $data=['username'=>$name,'email'=>$email,'phone'=>$phone,'role'=>$role,'password'=>$u->getPassword()];
            return $this->issueRegistrationCode($data);
        }
        try { if ($target) { if ($password==='') $this->query('UPDATE users SET username=?,email=?,phone=?,role=? WHERE id=?',[$name,$email,$phone,$role,$u->getId()]); else $this->query('UPDATE users SET username=?,email=?,phone=?,role=?,password=? WHERE id=?',[$name,$email,$phone,$role,$u->getPassword(),$u->getId()]); } else $this->query('INSERT INTO users(username,email,phone,password,role) VALUES(?,?,?,?,?)',[$name,$email,$phone,$u->getPassword(),$role]); } catch (PDOException $e) { if ($e->getCode()==='23000') return ['Email ou nom déjà utilisé.']; throw $e; }
        return [];
    }
     
    public function deleteOwnAccount(array $post): array {
        $actor=$this->requireAuth(); $this->checkPost();
        if ($actor->getRole()==='admin') return ['La suppression personnelle du compte administrateur est interdite.'];
        $password=$this->field($post,'password');
        if (!password_verify($password,$actor->getPassword())) return ['Mot de passe incorrect.'];
        $this->query('DELETE FROM users WHERE id=?',[$actor->getId()]);
        $this->logout(); return [];
    }

    public function createAdmin(array $post): array {
        $this->requireRole('admin');
        $post['role'] = 'admin';
        return $this->save($post, null, true);
    }

    public function delete(int $id): void { $actor=$this->requireRole('admin'); $this->checkPost(); if ($actor->getId()===$id) { http_response_code(400); exit('Impossible de supprimer votre propre compte.'); } $this->query('DELETE FROM users WHERE id=?',[$id]); }
    public function getAllUsers(string $search=''): array { $this->requireRole('admin'); $rows=$this->query('SELECT id,username,email,phone,role,created_at FROM users WHERE username LIKE ? OR email LIKE ? ORDER BY id DESC',['%'.$search.'%','%'.$search.'%'])->fetchAll(); return array_map([UserModel::class,'fromArray'],$rows); }
    public function countByRole(string $role): int { return (int)$this->query('SELECT COUNT(*) FROM users WHERE role=?',[$role])->fetchColumn(); }
     
    private function mailConfigured(): bool {
        return SmtpMailer::isConfigured();
    }

    private function mailConfigurationError(): string {
        return SmtpMailer::configurationError();
    }
    private function issueRegistrationCode(array $data, bool $isResend = false): array {
        if (!$this->mailConfigured()) return [$this->mailConfigurationError()];
         
         
        if ($isResend && time()-(int)($_SESSION['registration_request_at']??0)<59) return ['Veuillez patienter 59 secondes avant de renvoyer le code à cette adresse.'];
         
        $key=hash('sha256',strtolower($data['email']));
        $this->db->beginTransaction();
        try {
            $this->query('INSERT IGNORE INTO registration_limits(email_key, requested_at) VALUES (?,0)',[$key]);
            $last=(int)$this->query('SELECT requested_at FROM registration_limits WHERE email_key=? FOR UPDATE',[$key])->fetchColumn();
            if (time()-$last<59) {
                $pending=$_SESSION['registration_otp']??null;
                $sameEmail=$pending && strtolower((string)($pending['data']['email']??''))===strtolower($data['email']);
                $pendingValid=$sameEmail && (int)($pending['expires']??0)>=time() && (int)($pending['attempts']??0)<5;
                if ($pendingValid && !$isResend) {
                    $_SESSION['registration_otp']['data']=$data;
                    $this->db->rollBack();
                    return [];
                }
                $this->db->rollBack();
                return ['Veuillez patienter avant de renvoyer le code.'];
            }
            $requestedAt=time();
            $this->query('UPDATE registration_limits SET requested_at=? WHERE email_key=?',[$requestedAt,$key]);
            $this->db->commit();
        } catch (Throwable $ex) { if ($this->db->inTransaction()) $this->db->rollBack(); throw $ex; }
        $code=sprintf('%06d',random_int(0,999999));
        $secret=bin2hex(random_bytes(32));
        if (isset($_SESSION['registration_otp'])) $_SESSION['registration_otp']['expires']=0;
         
        if (!$this->sendCode($data['email'],$code,'inscription')) {
             
            $this->query('UPDATE registration_limits SET requested_at=0 WHERE email_key=? AND requested_at=?',[$key,$requestedAt]);
            return ['Le code n’a pas pu être envoyé à '.$data['email'].'. Vérifiez une seule fois les paramètres Gmail expéditeur dans SmartStop/config.php, puis contrôlez le journal PHP de XAMPP.'];
        }
        $_SESSION['registration_request_at']=$requestedAt;
        $_SESSION['registration_otp']=['data'=>$data,'secret'=>$secret,'hash'=>hash_hmac('sha256',$code,$secret),'expires'=>time()+600,'attempts'=>0];
        return [];
    }
    public function resendRegistrationCode(): array {
        $this->checkPost();
        $pending=$_SESSION['registration_otp']??null;
        if (!$pending) return ['Recommencez votre inscription.'];
        return $this->issueRegistrationCode($pending['data'], true);
    }
    public function verifyRegistrationCode(array $post): array {
        $this->checkPost();
        $pending=$_SESSION['registration_otp']??null;
        if (!$pending || $pending['expires']<time() || $pending['attempts']>=5) return ['Code expiré ou nombre de tentatives atteint. Renvoyez le code.'];
        $code=$this->field($post,'code');
        if (!preg_match('/^[0-9]{6}$/D',$code) || !hash_equals($pending['hash'],hash_hmac('sha256',$code,$pending['secret']))) {
            $_SESSION['registration_otp']['attempts']++;
            return ['Code de vérification incorrect.'];
        }
        $d=$pending['data'];
        try {
             
            $this->query('INSERT INTO users(username,email,phone,password,role) VALUES(?,?,?,?,?)',[$d['username'],$d['email'],$d['phone'],$d['password'],$d['role']]);
        } catch (PDOException $ex) {
            if ($ex->getCode()==='23000') {
                unset($_SESSION['registration_otp']);
                return ['Email ou nom déjà utilisé. Recommencez votre inscription.'];
            }
            throw $ex;
        }
        unset($_SESSION['registration_otp']);
        session_regenerate_id(true);
        return [];
    }
    public function resendResetCode(): array {
        $this->checkPost();
        $email=$_SESSION['reset_email']??'';
        return $this->requestPasswordReset(['email'=>$email]);
    }
     
     
    private function sendCode(string $recipient, string $code, string $purpose='reinitialisation'): bool {
        return SmtpMailer::sendVerificationCode($recipient, $code, $purpose);
    }
    public function requestPasswordReset(array $post): array {
        $this->checkPost();
        unset($_SESSION['reset_grant']);
        $email=trim($this->field($post,'email'));
        if (!filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>150 || !preg_match('/^[^\s@]+@[^\s@]+\.[^\s@]+$/D',$email)) return ['Email invalide.'];
        if (!$this->mailConfigured()) return [$this->mailConfigurationError()];
        if (time()-(int)($_SESSION['reset_request_at']??0)<59) return ['Veuillez patienter 59 secondes avant une nouvelle demande.'];
        $_SESSION['reset_request_at']=time(); $_SESSION['reset_email']=$email;
        $user=$this->findByEmail($email);
         
        $secret=bin2hex(random_bytes(32));
        $code=sprintf('%06d',random_int(0,999999));
        $hash=hash_hmac('sha256',$code,$secret);
        if (!$user) { $_SESSION['otp']=['id'=>0,'secret'=>$secret,'hash'=>$hash]; return []; }
        $this->db->beginTransaction();
        try {
            $this->query('SELECT id FROM users WHERE id=? FOR UPDATE',[$user->getId()]);
            $recent=$this->query('SELECT user_id FROM login_codes WHERE user_id=? AND requested_at > UTC_TIMESTAMP()-INTERVAL 59 SECOND',[$user->getId()])->fetch();
            if ($recent) { $this->db->commit(); if (!isset($_SESSION['otp']) || $_SESSION['otp']['id']!==$user->getId()) $_SESSION['otp']=['id'=>0,'secret'=>$secret,'hash'=>$hash]; return []; }
            $this->query('DELETE FROM login_codes WHERE user_id=?',[$user->getId()]);
            $this->query('INSERT INTO login_codes (user_id,code_hash,password_fingerprint,email,expires_at,requested_at,attempts) VALUES (?,?,?,?,UTC_TIMESTAMP()+INTERVAL 10 MINUTE,UTC_TIMESTAMP(),0)',[$user->getId(),$hash,hash('sha256',$user->getPassword()),$user->getEmail()]);
            $this->db->commit();
        } catch (Throwable $ex) { if ($this->db->inTransaction()) $this->db->rollBack(); throw $ex; }
        $_SESSION['otp']=['id'=>$user->getId(),'secret'=>$secret,'hash'=>$hash];
        if (!$this->sendCode($user->getEmail(),$code)) { $this->query('UPDATE login_codes SET attempts=5 WHERE user_id=? AND code_hash=?',[$user->getId(),$hash]); unset($_SESSION['otp']); return ['Envoi impossible. Vérifiez la configuration SMTP et le journal PHP, puis réessayez après 59 secondes.']; }
        $_SESSION['reset_request_at']=time();
        return [];
    }
    public function verifyResetCode(array $post): array {
        $this->checkPost();
        $code=$this->field($post,'code'); $pending=$_SESSION['otp']??null;
        $invalid=['Code incorrect, expiré ou indisponible. Demandez un nouveau code si nécessaire.'];
        if (!$pending || !preg_match('/^[0-9]{6}$/D',$code)) return $invalid;
        if (empty($pending['id'])) return $invalid;
        $this->db->beginTransaction();
        try {
            $row=$this->query('SELECT c.*,u.password,u.username,u.role,u.email AS current_email FROM login_codes c JOIN users u ON u.id=c.user_id WHERE c.user_id=? AND c.code_hash=? AND c.expires_at>UTC_TIMESTAMP() FOR UPDATE',[$pending['id'],$pending['hash']])->fetch();
            if (!$row || $row['attempts']>=5 || !hash_equals($row['password_fingerprint'],hash('sha256',$row['password'])) || $row['email']!==$row['current_email']) { $this->db->rollBack(); return $invalid; }
            if (!hash_equals($row['code_hash'],hash_hmac('sha256',$code,$pending['secret']))) {
                $this->query('UPDATE login_codes SET attempts=attempts+1 WHERE user_id=?',[$row['user_id']]); $this->db->commit(); return $invalid;
            }
            $this->query('UPDATE login_codes SET attempts=5 WHERE user_id=?',[$row['user_id']]); $this->db->commit();
            session_regenerate_id(true);
            $_SESSION=['reset_grant'=>['id'=>(int)$row['user_id'],'fingerprint'=>$row['password_fingerprint'],'email'=>$row['current_email'],'expires'=>time()+600],'last_activity'=>time()];
            return [];
        } catch (Throwable $ex) { if ($this->db->inTransaction()) $this->db->rollBack(); throw $ex; }
    }
    public function hasResetGrant(): bool {
        $grant=$_SESSION['reset_grant']??null;
        return is_array($grant) && $grant['expires']>=time();
    }
    public function resetPassword(array $post): array {
        $this->checkPost();
        if (!$this->hasResetGrant()) return ['Autorisation expirée. Demandez un nouveau code.'];
        $password=$this->field($post,'password');
        $errors=[];
        if (preg_match_all('/./us',$password)<6 || strlen($password)>72 || preg_match('/[\s\x00]/u',$password) || !preg_match('/[A-Z]/',$password) || !preg_match('/[a-z]/',$password) || !preg_match('/[0-9]/',$password) || !preg_match('/[^A-Za-z0-9\s]/u',$password)) $errors[]='Mot de passe : minimum 6 caractères, une majuscule, une minuscule, un chiffre et un symbole, sans espace (72 octets max).';
        if ($password!==$this->field($post,'password_confirm')) $errors[]='Les mots de passe ne correspondent pas.';
        if ($errors) return $errors;
        $grant=$_SESSION['reset_grant'];
        $this->db->beginTransaction();
        try {
            $row=$this->query('SELECT password,email FROM users WHERE id=? FOR UPDATE',[$grant['id']])->fetch();
            if (!$row || !hash_equals($grant['fingerprint'],hash('sha256',$row['password'])) || $grant['email']!==$row['email']) {
                $this->db->rollBack(); unset($_SESSION['reset_grant']); return ['Autorisation invalide. Demandez un nouveau code.'];
            }
            $this->query('UPDATE users SET password=? WHERE id=?',[password_hash($password,PASSWORD_DEFAULT),$grant['id']]);
            $this->query('DELETE FROM login_codes WHERE user_id=?',[$grant['id']]);
            $this->db->commit();
            $this->logout(); return [];
        } catch (Throwable $ex) { if ($this->db->inTransaction()) $this->db->rollBack(); throw $ex; }
    }
}

 
class AbonnementController {
 public AbonnementModel $m;
 public function __construct(){ $this->m=new AbonnementModel(); }

 private function stripeRequest(string $method, string $path, array $data=[]): array {
  if (!defined('STRIPE_SECRET_KEY') || !str_starts_with((string)STRIPE_SECRET_KEY, 'sk_test_')) {
   throw new RuntimeException('Configurez votre clé secrète Stripe de test (sk_test_...) dans config.php.');
  }
  if (!function_exists('curl_init')) throw new RuntimeException('Activez l’extension PHP cURL dans XAMPP puis redémarrez Apache.');
  $url='https://api.stripe.com/v1/'.$path;
  $ch=curl_init();
  $opts=[CURLOPT_URL=>$url,CURLOPT_RETURNTRANSFER=>true,CURLOPT_USERPWD=>STRIPE_SECRET_KEY.':',CURLOPT_HTTPAUTH=>CURLAUTH_BASIC,CURLOPT_CONNECTTIMEOUT=>15,CURLOPT_TIMEOUT=>35,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_HTTPHEADER=>['Accept: application/json']];
  if($method==='POST'){$opts[CURLOPT_POST]=true;$opts[CURLOPT_POSTFIELDS]=http_build_query($data);}
  elseif($method==='GET' && $data){$opts[CURLOPT_URL].='?'.http_build_query($data);}
  curl_setopt_array($ch,$opts);$raw=curl_exec($ch);$errno=curl_errno($ch);$error=curl_error($ch);$status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
  if($raw===false || $errno) throw new RuntimeException('Connexion Stripe impossible : '.$error.' (cURL '.$errno.').');
  $json=json_decode($raw,true);
  if(!is_array($json)) throw new RuntimeException('Réponse Stripe illisible.');
  if($status<200 || $status>=300){$message=$json['error']['message']??'Erreur API Stripe.';throw new RuntimeException('Stripe : '.$message);}
  return $json;
 }
 private function appUrl(): string {
  $https=(!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off');$scheme=$https?'https':'http';
  $host=$_SERVER['HTTP_HOST']??'localhost';$script=str_replace('\\','/',dirname($_SERVER['SCRIPT_NAME']??'/index.php'));$base=rtrim($script,'/');
  return $scheme.'://'.$host.($base?'/'.ltrim($base,'/'):'');
 }
 public function creerCheckoutStripe(int $uid,array $p): string {
  $type=(int)($p['type']??0);$plan=$this->m->q('SELECT * FROM types_abonnements WHERE id=? AND actif=1',[$type])->fetch();
  if(!$plan) throw new InvalidArgumentException('Formule indisponible.');
  if(!defined('STRIPE_TND_TO_USD') || STRIPE_TND_TO_USD<=0) throw new RuntimeException('Configurez un taux de conversion TND vers USD positif dans config.php.');
  if(strtolower((string)STRIPE_CURRENCY)!=='usd') throw new RuntimeException('La devise Stripe doit être USD pour cette configuration.');
  [$code,$discount]=$this->m->reduction($uid,$plan);
  $amountTnd=round((float)$plan['prix']*(100-$discount)/100,3);
  $amountUsdCents=(int)round($amountTnd*(float)STRIPE_TND_TO_USD*100);
  if($amountUsdCents<50) throw new InvalidArgumentException('Le montant converti est inférieur au minimum accepté par Stripe.');
  $user=$this->m->q('SELECT email FROM users WHERE id=?',[$uid])->fetch();if(!$user)throw new InvalidArgumentException('Utilisateur introuvable.');
  $base=$this->appUrl();
  $payload=[
   'mode'=>'payment',
   'allowed_payment_method_types' => ['card'],
   'success_url'=>$base.'/index.php?action=stripe_success&session_id={CHECKOUT_SESSION_ID}',
   'cancel_url'=>$base.'/index.php?action=stripe_cancel',
   'customer_email'=>$user['email'],
   'client_reference_id'=>(string)$uid,
   'line_items'=>[['price_data'=>['currency'=>'usd','unit_amount'=>$amountUsdCents,'product_data'=>['name'=>'Abonnement SmartStop - '.$plan['nom'],'description'=>(int)$plan['mois'].' mois']], 'quantity'=>1]],
   'metadata'=>['user_id'=>(string)$uid,'type_id'=>(string)$type,'plan_name'=>(string)$plan['nom'],'duration_months'=>(string)$plan['mois'],'amount_tnd'=>number_format($amountTnd,3,'.',''),'amount_usd_cents'=>(string)$amountUsdCents,'offer_code'=>(string)($code??''),'discount_percent'=>(string)$discount]
  ];
  $session=$this->stripeRequest('POST','checkout/sessions',$payload);
  if(empty($session['id'])||empty($session['url'])) throw new RuntimeException('Stripe n’a pas retourné de lien Checkout.');
  $this->m->q("INSERT INTO stripe_checkout_pending(stripe_session_id,user_id,type_id,plan_name,duration_months,amount_tnd,amount_usd_cents,offer_code,discount_percent,status,created_at) VALUES(?,?,?,?,?,?,?,?,?,'pending',NOW())",[$session['id'],$uid,$type,$plan['nom'],(int)$plan['mois'],$amountTnd,$amountUsdCents,$code,$discount]);
  return $session['url'];
 }
 public function confirmerCheckoutStripe(int $uid,string $sessionId): int {
  if(!preg_match('/^cs_test_[A-Za-z0-9_]+$/',$sessionId)) throw new InvalidArgumentException('Identifiant de paiement Stripe invalide.');
  $pending=$this->m->q('SELECT * FROM stripe_checkout_pending WHERE stripe_session_id=? AND user_id=?',[$sessionId,$uid])->fetch();
  if(!$pending) throw new InvalidArgumentException('Session de paiement introuvable pour cet utilisateur.');
  if($pending['status']==='paid' && !empty($pending['abonnement_id'])) return (int)$pending['abonnement_id'];
  $session=$this->stripeRequest('GET','checkout/sessions/'.rawurlencode($sessionId));
  if(($session['payment_status']??'')!=='paid' || ($session['status']??'')!=='complete' || ($session['mode']??'')!=='payment') throw new InvalidArgumentException('Le paiement Stripe n’est pas encore confirmé. Aucun abonnement n’a été activé.');
  if((int)($session['metadata']['user_id']??0)!==$uid || (int)($session['metadata']['type_id']??0)!==(int)$pending['type_id'] || (int)($session['amount_total']??0)!==(int)$pending['amount_usd_cents'] || strtolower((string)($session['currency']??''))!=='usd') throw new RuntimeException('Les informations du paiement Stripe ne correspondent pas à la commande.');
  $db=$this->m->db;$db->beginTransaction();try{
   $lock=$this->m->q('SELECT * FROM stripe_checkout_pending WHERE id=? FOR UPDATE',[$pending['id']])->fetch();
   if($lock['status']==='paid'){$id=(int)$lock['abonnement_id'];$db->commit();return $id;}
   $plan=$this->m->q('SELECT * FROM types_abonnements WHERE id=?',[$pending['type_id']])->fetch();if(!$plan)throw new RuntimeException('La formule associée au paiement est introuvable.');
   $start=new DateTimeImmutable('now');
   $target=$start->modify('first day of this month')->modify('+'.(int)$pending['duration_months'].' months');$end=$target->setDate((int)$target->format('Y'),(int)$target->format('m'),min((int)$start->format('d'),(int)$target->format('t')))->setTime((int)$start->format('H'),(int)$start->format('i'),(int)$start->format('s'));
   $token=bin2hex(random_bytes(32));
   $this->m->q('INSERT INTO abonnements(user_id,type_id,nom,debut,fin,token,offre,montant) VALUES(?,?,?,?,?,?,?,?)',[$uid,$pending['type_id'],$pending['plan_name'],$start->format('Y-m-d H:i:s'),$end->format('Y-m-d H:i:s'),$token,$pending['offer_code']?:null,$pending['amount_tnd']]);
   $id=(int)$db->lastInsertId();$reference=bin2hex(random_bytes(16));
   $this->m->q('INSERT INTO paiements(abonnement_id,reference,montant,mode,date_paiement) VALUES(?,?,?,?,NOW())',[$id,$reference,$pending['amount_tnd'],'stripe']);
   $this->m->q("UPDATE stripe_checkout_pending SET status='paid',abonnement_id=?,payment_intent_id=?,completed_at=NOW() WHERE id=?",[$id,is_string($session['payment_intent']??null)?$session['payment_intent']:null,$pending['id']]);
   $event=$this->m->event();if($event)(new ObservationModel())->record($id,$pending['amount_tnd'],(int)$pending['discount_percent'],$event);
   $db->commit();return $id;
  }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
 }
 public function annulerCheckoutStripe(int $uid): void { $this->m->q("UPDATE stripe_checkout_pending SET status='cancelled' WHERE user_id=? AND status='pending' AND created_at<NOW() - INTERVAL 1 MINUTE",[$uid]); }
 public function souscrire(int $uid,array $p):int {
 $m=$this->m;$db=$m->db;$db->beginTransaction();try{
 $m->q('SELECT id FROM users WHERE id=? FOR UPDATE',[$uid]);
 $plan=$m->q('SELECT * FROM types_abonnements WHERE id=? AND actif=1',[(int)($p['type']??0)])->fetch();if(!$plan)throw new InvalidArgumentException('Formule indisponible.');
 $mode=$p['mode']??'';if(!in_array($mode,['mobile','cash'],true))throw new InvalidArgumentException('Pour payer par carte, utilisez Stripe Checkout.');
 [$code,$reduc]=$m->reduction($uid,$plan);$start=new DateTimeImmutable('now');
 $target=$start->modify('first day of this month')->modify('+'.(int)$plan['mois'].' months');$end=$target->setDate((int)$target->format('Y'),(int)$target->format('m'),min((int)$start->format('d'),(int)$target->format('t')))->setTime((int)$start->format('H'),(int)$start->format('i'),(int)$start->format('s'));
 $amount=number_format(round((float)$plan['prix']*(100-$reduc)/100,3),3,'.','');$token=bin2hex(random_bytes(32));
 $m->q('INSERT INTO abonnements(user_id,type_id,nom,debut,fin,token,offre,montant) VALUES(?,?,?,?,?,?,?,?)',[$uid,$plan['id'],$plan['nom'],$start->format('Y-m-d H:i:s'),$end->format('Y-m-d H:i:s'),$token,$code?:null,$amount]);$id=$db->lastInsertId();$m->q('INSERT INTO paiements(abonnement_id,reference,montant,mode,date_paiement) VALUES(?,?,?,?,NOW())',[$id,bin2hex(random_bytes(16)),$amount,$mode]);$event=$m->event();if($event)(new ObservationModel())->record($id,$amount,$reduc,$event);$db->commit();return (int)$id;
 }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}}
 public function verifier(int $agent,array $p):string {$m=$this->m;$station=$m->q('SELECT * FROM stations WHERE id=?',[(int)($p['station']??0)])->fetch();if(!$station)throw new InvalidArgumentException('Station invalide.');$token=trim((string)($p['token']??''));$a=$m->q('SELECT * FROM abonnements WHERE token=?',[$token])->fetch();$now=date('Y-m-d H:i:s');$ok=$a&&$a['statut']==='active'&&$a['debut']<=$now&&$a['fin']>$now&&$station['statut']==='operational';$motif=$ok?'Accès autorisé':($station['statut']!=='operational'?'Station indisponible':'Abonnement invalide ou non actif');$m->q('INSERT INTO historique_acces(abonnement_id,station_id,agent_id,date_acces,autorise,motif) VALUES(?,?,?,NOW(),?,?)',[$a?$a['id']:null,$station['id'],$agent,(int)$ok,$motif]);return $motif;}
 public function admin(array $p):void {
  $m=$this->m; $op=(string)($p['op']??'');
  if(in_array($op,['plan_create','plan_update'],true)){
   $nom=trim((string)($p['nom']??'')); $mois=filter_var($p['mois']??null,FILTER_VALIDATE_INT); $prix=filter_var($p['prix']??null,FILTER_VALIDATE_FLOAT);
   if($nom===''||mb_strlen($nom)>80) throw new InvalidArgumentException('Le nom de la formule est obligatoire (80 caractères maximum).');
   if(!preg_match('/^\\p{L}+(?:\\s+\\p{L}+)*$/u',$nom)) throw new InvalidArgumentException('Le nom de la formule doit contenir uniquement des lettres et des espaces.');
   if(!$mois||$mois<1||$mois>60) throw new InvalidArgumentException('La durée doit être comprise entre 1 et 60 mois.');
   if($prix===false||$prix<=0||$prix>999999) throw new InvalidArgumentException('Le prix doit être supérieur à zéro.');
   if($op==='plan_create') $m->planCreate($nom,$mois,(float)$prix);
   else $m->planUpdate((int)($p['id']??0),$nom,$mois,(float)$prix,isset($p['actif'])?1:0);
  } elseif($op==='plan_delete') { $m->planDelete((int)($p['id']??0)); }
  elseif($op==='statut') { if(!in_array($p['statut']??'',['active','suspended','cancelled'],true)) throw new InvalidArgumentException('État invalide.'); $m->q('UPDATE abonnements SET statut=? WHERE id=?',[$p['statut'],(int)$p['id']]); }
  elseif($op==='sub_delete') { $m->q('DELETE FROM abonnements WHERE id=?',[(int)($p['id']??0)]); }
  else throw new InvalidArgumentException('Action invalide.');
 }
}

 
class AdminController
{
    public function __construct(private AuthController $auth) {}

    private function render(string $view, array $data): void
    {
        extract($data, EXTR_SKIP);
        ob_start();
        $viewDirectory = ['admin_dashboard' => 'Utilisateur', 'admin_detail' => 'Utilisateur'][$view] ?? 'Utilisateur';
        require __DIR__ . '/../Views/' . $viewDirectory . '/' . $view . '.php';
        $content = ob_get_clean();
        require __DIR__ . '/../Views/Utilisateur/Commun/layout_admin.php';
    }

    public function dashboard(): void
    {
        $current = $this->auth->requireRole('admin');
        $roles = AuthController::ROLES;
        $csrfToken = $this->auth->getCsrfToken();
        $counts = [];
        foreach ($roles as $key => $label) {
            $counts[$key] = $this->auth->countByRole($key);
        }
        $recent = array_slice($this->auth->getAllUsers(), 0, 5);
        $title = 'Tableau de bord';
        $action = 'admin';

         
$reservationData = (new ReservationSpecialeController())->dashboardData();
        $reservationStats = $reservationData['reservationStats'];
        $recentSpecialReservations = $reservationData['recentSpecialReservations'];
        $reservationError = $reservationData['reservationError'];

         
$incidentData = (new IncidentController())->dashboardData();
        $incidentStats = $incidentData['incidentStats'];
        $recentIncidents = $incidentData['recentIncidents'];
        $incidentError = $incidentData['incidentError'];
(new ReglageController())->refresh();
        $stations = (new StationController())->all();

        $this->render('admin_dashboard', compact(
            'stations', 'current', 'roles', 'csrfToken', 'counts', 'recent',
            'title', 'action', 'reservationStats', 'recentSpecialReservations',
            'reservationError', 'incidentStats', 'recentIncidents', 'incidentError'
        ));
    }

    public function show(int $id): void
    {
        $current = $this->auth->requireRole('admin');
        $target = $this->auth->findById($id);
        if (!$target) {
            http_response_code(404);
            exit('Compte introuvable.');
        }
        $roles = AuthController::ROLES;
        $csrfToken = $this->auth->getCsrfToken();
        $title = 'Fiche utilisateur';
        $action = 'show';
        $this->render('admin_detail', compact('current', 'target', 'roles', 'csrfToken', 'title', 'action'));
    }
}

 
class CommunityController {
 private function length($value){$n=preg_match_all('/./us',$value);return $n===false?PHP_INT_MAX:$n;}
 private function meaningfulText($value,$minimum=3){$n=preg_match_all('/\\p{L}/u',$value);return $n!==false&&$n>=$minimum&&preg_match('/^[\\p{L}\\p{M}\\p{N}\\s.,\'’\\-!?():]+$/u',$value)===1;}
 private function hasMeaningfulLetters($value,$minimum=3){$n=preg_match_all('/\p{L}/u',$value);return $n!==false&&$n>=$minimum&&preg_match('/^[\p{L}\p{M}\s.\'’\-]+$/u',$value)===1;}
 private function validDate($value){return is_string($value)&&preg_match('/^\d{4}-\d{2}-\d{2}$/D',$value)&&checkdate((int)substr($value,5,2),(int)substr($value,8,2),(int)substr($value,0,4));}
 function register($m,$event,$user,$p){
  $get=fn($k)=>is_string($p[$k]??null)?trim($p[$k]):'';
  $name=$get('full_name');$phone=$get('phone');$gov=$get('governorate');$act=$get('activity');$comment=$get('comment');$zone=filter_var($get('zone'),FILTER_VALIDATE_INT);$rawTrees=$get('trees');$trees=$act==='plantation'?filter_var($rawTrees,FILTER_VALIDATE_INT):0;
  if(!$this->hasMeaningfulLetters($name)||$this->length($name)>120||!preg_match('/^[0-9]{8}$/D',$phone)||!in_array($gov,CommunityModel::GOV,true)||!isset(CommunityModel::ACTIVITIES[$act])||$this->length($comment)>500||$zone===false||$zone<0||$trees===false||$trees<0||$trees>100||($act==='plantation'&&$trees<1))throw new InvalidArgumentException('Vérifiez le nom, le téléphone, le gouvernorat, l’activité, le nombre d’arbres et le commentaire.');
  if($zone&&!$m->q('SELECT id FROM community_zones WHERE id=? AND event_id=? AND governorate=?',[$zone,$event['id'],$gov])->fetchColumn())throw new InvalidArgumentException('Zone incompatible avec le gouvernorat.');
  if($m->own($event['id'],$user->getId()))throw new InvalidArgumentException('Vous êtes déjà inscrit.');
  try{$m->q('INSERT INTO community_participants(event_id,user_id,zone_id,full_name,email,phone,governorate,activity,trees,comment) VALUES(?,?,?,?,?,?,?,?,?,?)',[$event['id'],$user->getId(),$zone?:null,$name,$user->getEmail(),$phone,$gov,$act,$trees,$comment]);}catch(PDOException $e){if($e->getCode()==='23000')throw new InvalidArgumentException('Inscription déjà enregistrée ou zone indisponible.');throw $e;}
  return SmtpMailer::sendCommunityConfirmation($user->getEmail(),$event['start_date']);
 }
 function save($m,$p){
  $f=fn($k)=>is_string($p[$k]??null)?trim($p[$k]):'';$id=filter_var($f('id'),FILTER_VALIDATE_INT);$op=$f('op');
  if($id===false||$id<0)throw new InvalidArgumentException('Identifiant invalide.');
  if($op==='save'){
   $theme=$f('theme');$title=$f('title');$start=$f('start');$end=$f('end');$goal=filter_var($f('goal'),FILTER_VALIDATE_INT);$planted=filter_var($f('planted'),FILTER_VALIDATE_INT);
   if(!in_array($theme,['fitr','adha','tree'],true)||!$this->meaningfulText($title)||$this->length($title)>100||!$this->validDate($start)||!$this->validDate($end)||$start!==$end||$goal===false||$planted===false||$goal<0||$planted<0||$goal>10000000||$planted>10000000)throw new InvalidArgumentException('Événement invalide : vérifiez le titre, les dates identiques et les objectifs.');
   $v=[$theme,$title,$start,$end,isset($p['active'])?1:0,$goal,$planted];
   try{if($id)$m->q('UPDATE community_events SET theme=?,title=?,start_date=?,end_date=?,active=?,goal=?,planted=? WHERE id=?',[...$v,$id]);else $m->q('INSERT INTO community_events(theme,title,start_date,end_date,active,goal,planted) VALUES(?,?,?,?,?,?,?)',$v);}catch(PDOException $ex){if($ex->getCode()==='23000')throw new InvalidArgumentException('Un événement de ce thème existe déjà à cette date.');throw $ex;}return;
  }
  if($op==='delete'){if($id<1)throw new InvalidArgumentException('Événement introuvable.');if($m->q('SELECT COUNT(*) FROM community_participants WHERE event_id=?',[$id])->fetchColumn())throw new InvalidArgumentException('Désactivez cet événement pour conserver les inscriptions.');$m->q('DELETE FROM community_events WHERE id=?',[$id]);return;}
  if($op==='status'){if($id<1)throw new InvalidArgumentException('Participant introuvable.');$status=$f('status');if(!in_array($status,['pending','approved','rejected'],true))throw new InvalidArgumentException('Statut invalide.');$m->q('UPDATE community_participants SET status=? WHERE id=?',[$status,$id]);return;}
  if($op==='zone_delete'){if($id<1)throw new InvalidArgumentException('Zone introuvable.');$m->q('DELETE FROM community_zones WHERE id=?',[$id]);return;}
  if($op==='zone_save'){
   $event=filter_var($f('event'),FILTER_VALIDATE_INT);$name=$f('name');$gov=$f('governorate');$latRaw=$f('lat');$lonRaw=$f('lon');
   $lat=filter_var(str_replace(',','.',$latRaw),FILTER_VALIDATE_FLOAT);$lon=filter_var(str_replace(',','.',$lonRaw),FILTER_VALIDATE_FLOAT);
   if($event===false||$event<1||!$this->meaningfulText($name,2)||$this->length($name)>150||!in_array($gov,CommunityModel::GOV,true)||!preg_match('/^-?\d{1,2}(?:[.,]\d{1,8})?$/D',$latRaw)||!preg_match('/^-?\d{1,3}(?:[.,]\d{1,8})?$/D',$lonRaw)||$lat===false||$lon===false||$lat<30||$lat>38||$lon<7||$lon>12||!$m->q("SELECT id FROM community_events WHERE id=? AND theme='tree'",[$event])->fetchColumn())throw new InvalidArgumentException('Zone invalide : vérifiez le lieu, le gouvernorat et les coordonnées.');
   if($id){$exists=$m->q('SELECT id FROM community_zones WHERE id=? AND event_id=?',[$id,$event])->fetchColumn();if(!$exists)throw new InvalidArgumentException('Zone introuvable pour cet événement.');$m->q('UPDATE community_zones SET name=?,governorate=?,latitude=?,longitude=? WHERE id=? AND event_id=?',[$name,$gov,$lat,$lon,$id,$event]);}
   else $m->q('INSERT INTO community_zones(event_id,name,governorate,latitude,longitude) VALUES(?,?,?,?,?)',[$event,$name,$gov,$lat,$lon]);return;
  }
  throw new InvalidArgumentException('Action invalide.');
 }
}

 
final class FavoriController {private FavoriModel $model;public function __construct(){$this->model=new FavoriModel(Database::getConnexion());}public function ids(int $u):array{return $this->model->ids($u);}public function set(int $u,int $s,bool $add):void{$this->model->set($u,$s,$add);}}

 
final class IncidentNotificationController {
 public function inbox(UserModel $current,AuthController $auth,bool $post,string $csrfToken): void {
  $m=new IncidentNotificationModel(); $action='incident_notifications'; $errors=[]; $title='Notifications';
  if($post){$auth->checkPost();$m->lire($current->getId(),(int)($_POST['id']??0),(string)($_POST['type']??''),$current->getRole());go($action);}
  $notifications=$m->liste($current->getId(),$current->getRole()); require __DIR__.'/../Views/Incidents/incidents_notifications.php';
 }
 public function partenaires(UserModel $current,AuthController $auth,bool $post,string $csrfToken): void {
  $auth->requireRole('admin');$m=new IncidentNotificationModel();$action='incident_partenaires';$title='Partenaires conventionnés';$errors=[];
  if($post){$auth->checkPost();try{if(($_POST['op']??'')==='disable')$m->desactiver((int)($_POST['id']??0));else $m->save($_POST);go($action);}catch(InvalidArgumentException $ex){$errors[]=$ex->getMessage();}}
  $partenaires=$m->partenaires();$comptes=$m->comptes();$selected=null;foreach($partenaires as $p)if((int)$p['id']===(int)($_GET['id']??0))$selected=$p;
  require __DIR__.'/../Views/Incidents/incidents_partenaires.php';
 }
}

 
final class InterventionController
{
    public function page(UserModel $current, AuthController $auth, bool $post, string $csrfToken): void
    {
        $model = new InterventionModel();
        $errors = [];
        $uid = $current->getId();
        $role = $current->getRole();
        if ($role === 'user') { http_response_code(403); exit('Le suivi détaillé des incidents n’est pas accessible avec ce compte.'); }
        $title = 'Suivi des interventions';
        $action = 'interventions';

        if ($post) {
            $auth->checkPost();
            try {
                $operation = is_string($_POST['op'] ?? null) ? $_POST['op'] : '';
                if ($operation === 'etat' && $role === 'user') {
                    $model->avancer($uid, (int)($_POST['id'] ?? 0), (string)($_POST['etat'] ?? ''));
                } elseif ($operation === 'evaluation') {
                    $model->evaluer(
                        $uid,
                        (int)($_POST['id'] ?? 0),
                        (int)($_POST['note'] ?? 0),
                        trim(is_string($_POST['commentaire'] ?? null) ? $_POST['commentaire'] : '')
                    );
                } else {
                    throw new InvalidArgumentException('Action non autorisée.');
                }
                go('interventions');
            } catch (InvalidArgumentException $exception) {
                $errors[] = $exception->getMessage();
            }
        }

        $rows = $model->liste($uid, $role);
        if (($_GET['format'] ?? '') === 'json') {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'rows' => array_map(
                    static fn(array $row): array => [
                        'id' => (int)$row['id'],
                        'statut' => $row['statut'],
                        'etat' => $row['etat']
                    ],
                    $rows
                ),
                'stations' => $model->carte()
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        require __DIR__ . '/../Views/Incidents/incidents_interventions.php';
    }
}

 
class ObservationController {
 public ObservationModel $m;
 public function __construct(){ $this->m=new ObservationModel(); }
 private function dateValid($d){return is_string($d)&&preg_match('/^\d{4}-\d{2}-\d{2}$/D',$d)&&checkdate((int)substr($d,5,2),(int)substr($d,8,2),(int)substr($d,0,4));}
 private function monthDayValid($d){return is_string($d)&&preg_match('/^\d{2}-\d{2}$/D',$d)&&checkdate((int)substr($d,0,2),(int)substr($d,3,2),2000);}
 private function textLength($value){$n=preg_match_all('/./us',$value);return $n===false?PHP_INT_MAX:$n;}
 private function meaningfulText($value,$minLetters=3){$count=preg_match_all('/\p{L}/u',$value);return $count!==false&&$count>=$minLetters&&preg_match('/^[\p{L}\p{M}\p{N}\s.,\'’\-!?():]+$/u',$value)===1;}
 public function save($p){
  $m=$this->m;$op=is_string($p['op']??null)?$p['op']:'';$id=filter_var($p['id']??0,FILTER_VALIDATE_INT);
  if($id===false||$id<0)throw new InvalidArgumentException('Identifiant invalide.');
  if($op==='date'){ $d=is_string($p['date']??null)?trim($p['date']):'';if($d!==''&&!$this->dateValid($d))throw new InvalidArgumentException('Date invalide. Format attendu : AAAA-MM-JJ.');$m->q('UPDATE observation_config SET date_simulation=? WHERE id=1',[$d?:null]);return;}
  if($op==='event_delete'||$op==='ad_delete'){if($id<1)throw new InvalidArgumentException('Élément à supprimer introuvable.');$table=$op==='event_delete'?'observation_events':'observation_ads';$m->q("DELETE FROM {$table} WHERE id=?",[$id]);return;}
  if($op==='event_save'){
   $title=is_string($p['titre']??null)?trim($p['titre']):'';$a=is_string($p['debut']??null)?trim($p['debut']):'';$b=is_string($p['fin']??null)?trim($p['fin']):'';$r=filter_var($p['reduction']??null,FILTER_VALIDATE_INT);$theme=is_string($p['theme']??null)?$p['theme']:'';
   if(!$this->meaningfulText($title)||$this->textLength($title)>80||!$this->monthDayValid($a)||!$this->monthDayValid($b)||$r===false||$r<0||$r>100||!in_array($theme,['black','white','summer','winter','normal'],true))throw new InvalidArgumentException('Événement invalide : vérifiez le titre, les dates MM-JJ, la réduction et le thème.');
   $v=[$title,$a,$b,$r,$theme,isset($p['actif'])?1:0];
   if($id)$m->q('UPDATE observation_events SET titre=?,debut=?,fin=?,reduction=?,theme=?,actif=? WHERE id=?',[...$v,$id]);
   else $m->q('INSERT INTO observation_events(titre,debut,fin,reduction,theme,actif,code) VALUES(?,?,?,?,?,?,?)',[...$v,bin2hex(random_bytes(8))]);
   return;
  }
  if($op==='ad_save'){
   $brand=is_string($p['marque']??null)?trim($p['marque']):'';$body=is_string($p['texte']??null)?trim($p['texte']):'';$url=is_string($p['lien']??null)?trim($p['lien']):'';$a=is_string($p['debut']??null)?trim($p['debut']):'';$b=is_string($p['fin']??null)?trim($p['fin']):'';
   $validUrl=filter_var($url,FILTER_VALIDATE_URL)&&parse_url($url,PHP_URL_SCHEME)==='https'&&strlen($url)<=255;
   if(!$this->meaningfulText($brand,2)||$this->textLength($brand)>80||!$this->meaningfulText($body)||$this->textLength($body)>200||!$validUrl||($a!==''&&!$this->dateValid($a))||($b!==''&&!$this->dateValid($b))||($a!==''&&$b!==''&&$a>$b))throw new InvalidArgumentException('Publication invalide : vérifiez la marque, le texte, le lien HTTPS et les dates.');
   $v=[$brand,$body,$url,$a?:null,$b?:null,isset($p['actif'])?1:0];
   if($id)$m->q('UPDATE observation_ads SET marque=?,texte=?,lien=?,debut=?,fin=?,actif=? WHERE id=?',[...$v,$id]);
   else $m->q('INSERT INTO observation_ads(marque,texte,lien,debut,fin,actif) VALUES(?,?,?,?,?,?)',$v);
   return;
  }
  throw new InvalidArgumentException('Action invalide.');
 }
}

 
final class ReglageController {
 private PDO $db; private StationController $stations;
 public function __construct(){ $this->db=Database::getConnexion(); $this->db->exec("SET time_zone = '+01:00'"); $this->stations=new StationController(); }
 private function station(int $id): ?array { return $this->stations->station($id); }
 public static function commande(float $t, ?float $s, string $status='operational'): int { return $status==='operational' && $s!==null && $t>$s ? 1:0; }
    public function reglage(int $id, $value, $heat=15): array {
        if (!$this->station($id)) return ['Station introuvable.'];
        if (!is_numeric($value)||!is_finite((float)$value)||(float)$value<20||(float)$value>50||abs((float)$value*10-round((float)$value*10))>0.000001) return ['Le seuil doit être compris entre 20 et 50 °C.'];
        if(!is_numeric($heat)||!is_finite((float)$heat)||$heat<5||$heat>30||round((float)$heat,1)>=round((float)$value,1)) return ['Seuil de chauffage entre 5 et 30 °C, inférieur au seuil de climatisation.'];
        $q=$this->db->prepare('INSERT INTO reglages(station_id,seuil,seuil_chauffage) VALUES(?,?,?) ON DUPLICATE KEY UPDATE seuil=VALUES(seuil),seuil_chauffage=VALUES(seuil_chauffage)');
        $q->execute([$id,round((float)$value,1),round((float)$heat,1)]);
        return [];
    }
    public function updateStatus(int $id, $status): array {
        if (!$this->station($id)) return ['Station introuvable.'];
        if (!is_string($status) || !in_array($status,['operational','maintenance','fault'],true)) return ['État de station invalide.'];
        $q=$this->db->prepare('UPDATE stations SET statut=? WHERE id=?');
        $q->execute([$status,$id]);
        return [];
    }
    public function removeReglage(int $id): void { $q=$this->db->prepare('DELETE FROM reglages WHERE station_id=?'); $q->execute([$id]); }
    public function ingest(array $p,string $key): ?array { return null; }
    private function record(int $id,float $t,float $h,string $origin='weather',?string $ref=null): array {
        $q=$this->db->prepare('SELECT seuil,seuil_chauffage FROM reglages WHERE station_id=?');
        $q->execute([$id]);
        $v=$q->fetch(PDO::FETCH_ASSOC);
        $seuil=$v===false?null:(float)$v['seuil'];
        $station=$this->station($id);
        $cmd=self::commande($t,$seuil,$station['statut']??'maintenance');
        $heat=(int)($v!==false && ($station['statut']??'maintenance')==='operational' && $t<(float)$v['seuil_chauffage']);
        $q=$this->db->prepare('INSERT INTO mesures(station_id,temperature,humidite,climatisation,commande,chauffage,origine,date_reference) VALUES(?,?,?,?,?,?,?,?)');
        $q->execute([$id,$t,$h,$cmd,$cmd,$heat,$origin,$ref??date('Y-m-d H:i:s')]);
        return ['seuil'=>$seuil,'commande'=>$cmd,'mode'=>'automatique','intervalle_secondes'=>300];
    }
    public function refresh(): void {
         
        $lock='smartstop_weather_refresh';
        $q=$this->db->prepare('SELECT GET_LOCK(?,0)'); $q->execute([$lock]);
        if (!(int)$q->fetchColumn()) return;
        try {
            $rows=$this->db->query("SELECT id,latitude,longitude FROM stations WHERE latitude IS NOT NULL AND longitude IS NOT NULL AND (meteo_essai IS NULL OR meteo_essai < NOW()-INTERVAL 5 MINUTE) ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
            foreach(array_chunk($rows,40) as $batch){
                $stations=[];
                foreach($batch as $r){
                    $q=$this->db->prepare('UPDATE stations SET meteo_essai=NOW() WHERE id=?'); $q->execute([$r['id']]);
                    $stations[]=['id'=>(int)$r['id'],'lat'=>(float)$r['latitude'],'lon'=>(float)$r['longitude']];
                }
                foreach(WeatherModel::current($stations) as $id=>$v){
                     
                    $q=$this->db->prepare("SELECT id FROM mesures WHERE station_id=? AND origine='weather' AND date_reference=? LIMIT 1"); $q->execute([$id,$v[2]]);
                    if (!$q->fetchColumn()) $this->record($id,$v[0],$v[1],'weather',$v[2]);
                }
            }
        } finally { $q=$this->db->prepare('SELECT RELEASE_LOCK(?)'); $q->execute([$lock]); }
    }
    public function history(int $id): array { return (new MesureModel($this->db))->history($id); }
}

 
final class ReservationController
{
    public ReservationModel $model;

    public function __construct()
    {
        $this->model = new ReservationModel();
    }

    public function creer(int $userId, array $post): array
    {
        return $this->model->creer($userId, $post);
    }
}

 




final class ReservationSpecialeController
{
    private ?ReservationSpecialeModel $model;

    public function __construct(?ReservationSpecialeModel $model = null)
    {
         
         
        $this->model = $model;
    }

    private function model(): ReservationSpecialeModel
    {
        return $this->model ??= new ReservationSpecialeModel();
    }

     
    public function dashboardData(): array
    {
        $data = [
            'reservationStats' => [
                'total' => 0,
                'en_attente' => 0,
                'effectuees' => 0,
                'non_effectuees' => 0,
                'annulees' => 0,
            ],
            'recentSpecialReservations' => [],
            'reservationError' => '',
        ];

        try {
            $data['reservationStats'] = $this->model()->statistiques();
             
            $data['recentSpecialReservations'] = $this->model()->liste();
        } catch (Throwable $exception) {
            error_log('SmartStop special reservations dashboard: ' . $exception->getMessage());
            $data['reservationError'] = 'Impossible de charger les réservations spéciales. Vérifiez la table reservations_speciales et ses colonnes dans la base smartstop, puis importez le fichier complet smartstop.sql.';
        }

        return $data;
    }

     
    public function listeData(UserModel $current): array
    {
        if (!in_array($current->getRole(), ['admin', 'driver'], true)) {
            http_response_code(403);
            exit('Accès réservé aux chauffeurs et administrateurs.');
        }

        $data = [
            'canUpdateReservations' => $current->getRole() === 'driver',
            'reservationNotice' => $_SESSION['reservation_notice'] ?? '',
            'reservationError' => '',
            'reservations' => [],
            'reservationStats' => [
                'total' => 0,
                'en_attente' => 0,
                'effectuees' => 0,
                'non_effectuees' => 0,
                'annulees' => 0,
            ],
        ];
        unset($_SESSION['reservation_notice']);

        try {
            $onlyUserId = $current->getRole() === 'user' ? $current->getId() : null;
            $data['reservations'] = $this->model()->liste(0, $onlyUserId);
            $data['reservationStats'] = $this->model()->statistiques($onlyUserId);
        } catch (Throwable $exception) {
            error_log('SmartStop special reservations list: ' . $exception->getMessage());
            $data['reservationError'] = 'Impossible de lire les réservations. Vérifiez que la table reservations_speciales a été créée dans la base smartstop avec le fichier complet smartstop.sql.';
        }

        return $data;
    }

     
    public function enregistrerResultat(UserModel $current, AuthController $auth, array $input): void
    {
        if ($current->getRole() !== 'driver') {
            http_response_code(403);
            exit('Seul un chauffeur peut modifier le résultat d’une réservation.');
        }

        $auth->checkPost();
        $reservationId = filter_var($input['reservation_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($reservationId === false) {
            throw new InvalidArgumentException('La réservation sélectionnée est invalide.');
        }

        $status = is_string($input['statut'] ?? null) ? $input['statut'] : '';
        $this->model()->changerStatut((int) $reservationId, $status);
    }
}

 
final class StationController {
    private PDO $db;
    public function __construct() { $this->db=Database::getConnexion(); $this->db->exec("SET time_zone = '+01:00'"); }
    public function all(): array {
        $sql="SELECT s.id,s.nom,s.localisation,s.source,s.latitude,s.longitude,s.statut,r.seuil,r.seuil_chauffage,m.origine,m.date_reference,m.commande,m.temperature,m.humidite,m.climatisation,m.date_mesure,(m.date_reference >= NOW()-INTERVAL 30 MINUTE) AS fresh FROM stations s LEFT JOIN reglages r ON r.station_id=s.id LEFT JOIN mesures m ON m.id=(SELECT MAX(id) FROM mesures WHERE station_id=s.id AND origine='weather') ORDER BY s.nom";
        return array_map(fn($row)=>new StationModel($row),$this->db->query($sql)->fetchAll());
    }
    public function station(int $id): ?array { $q=$this->db->prepare('SELECT * FROM stations WHERE id=?'); $q->execute([$id]); return $q->fetch()?:null; }
    public function save(array $p): array {
        $id=(int)($p['id']??0);
        $nom=is_string($p['nom']??null)?trim($p['nom']):'';
        $loc=is_string($p['localisation']??null)?trim($p['localisation']):'';
        $longueur=static fn(string $v): int => function_exists('mb_strlen') ? mb_strlen($v,'UTF-8') : strlen($v);
        if ($nom==='' || $longueur($nom)>100 || $loc==='' || $longueur($loc)>200) return ['Nom et localisation obligatoires (100 et 200 caractères maximum).'];
        if (!preg_match(LieuModel::CARACTERES,$nom) || !preg_match(LieuModel::CARACTERES,$loc)) return ['Caractères non autorisés (ex. * # @ < >). Utilisez des lettres, des chiffres, des espaces et des tirets.'];
        if (!preg_match('/\p{L}.*\p{L}/u',$nom) || !preg_match('/\p{L}.*\p{L}/u',$loc)) return ['Le nom et la localisation doivent contenir au moins deux lettres.'];
        $statut=$p['statut']??null;
        if ($statut!==null && (!is_string($statut) || !in_array($statut,['operational','maintenance','fault'],true))) return ['État de station invalide.'];
         $lat=$p['latitude']??''; $lon=$p['longitude']??'';
        if (!is_numeric($lat)||!is_numeric($lon)||!is_finite((float)$lat)||!is_finite((float)$lon)||abs((float)$lat)>85||abs((float)$lon)>180||((float)$lat===0.0&&(float)$lon===0.0)) return ['Position GPS obligatoire et valide. Choisissez un point sur la carte.'];
        $lat=round((float)$lat,6); $lon=round((float)$lon,6);
        if ($lat<30||$lat>38||$lon<7||$lon>12) return ['La station doit être en Tunisie : latitude entre 30 et 38, longitude entre 7 et 12.'];
        $existante=$id?$this->station($id):null;
        if ($id && !$existante) return ['Station introuvable.'];
        $q=$this->db->prepare('SELECT id FROM stations WHERE nom=? AND id<>? LIMIT 1');
        $q->execute([$nom,$id]);
        if ($q->fetchColumn()) return ['Une station porte déjà ce nom.'];
        
        if (!$existante || $existante['localisation']!==$loc || abs((float)$existante['latitude']-$lat)>0.000001 || abs((float)$existante['longitude']-$lon)>0.000001) {
            $erreurLieu=LieuModel::verifier($loc,$lat,$lon);
            if ($erreurLieu!=='') return [$erreurLieu];
        }
        if ($id) {
            $q=$this->db->prepare("UPDATE stations SET nom=?,localisation=?,latitude=?,longitude=?,statut=?,meteo_essai=NULL WHERE id=?");
            $q->execute([$nom,$loc,$lat,$lon,$statut??$existante['statut'],$id]);
        } else {
            
            $this->db->beginTransaction();
            try {
                $q=$this->db->prepare("INSERT INTO stations(nom,localisation,source,latitude,longitude,statut,api_hash) VALUES(?,?,'weather',?,?,?,NULL)");
                $q->execute([$nom,$loc,$lat,$lon,$statut??'operational']);
                $q=$this->db->prepare('INSERT INTO reglages(station_id,seuil,seuil_chauffage) VALUES(?,35,15)');
                $q->execute([(int)$this->db->lastInsertId()]);
                $this->db->commit();
            } catch (Throwable $exception) { $this->db->rollBack(); throw $exception; }
        }
        return [];
    }
    public function delete(int $id): array {
        if (!$this->station($id)) return ['Station introuvable.'];
        $q=$this->db->prepare('SELECT COUNT(*) FROM alertes WHERE station_id=?');
        $q->execute([$id]); $incidents=(int)$q->fetchColumn();
        $q=$this->db->prepare('SELECT COUNT(*) FROM reservations_speciales WHERE station_depart_id=? OR station_arrivee_id=?');
        $q->execute([$id,$id]); $reservations=(int)$q->fetchColumn();
        if ($incidents || $reservations) return ['Suppression impossible : cette station est liée à '.$incidents.' incident(s) et '.$reservations.' réservation(s). Passez-la plutôt « En maintenance ».'];
        $q=$this->db->prepare('DELETE FROM stations WHERE id=?'); $q->execute([$id]);
        return [];
    }
    
    public function incidentsOuverts(): array {
        $rows=$this->db->query("SELECT station_id,COUNT(*) AS n FROM alertes WHERE statut<>'resolu' GROUP BY station_id")->fetchAll();
        return array_map('intval',array_column($rows,'n','station_id'));
    }
    public function key(int $id): ?string { return null; }
    public function buses(): array { return (new BusModel())->actifs(); }
    public function busesAvecIncidents(): array { return (new BusModel())->actifsAvecIncidents(); }
    public function saveBus(array $p): array {
        try {
            (new BusModel())->ajouter(
                is_string($p['code_bus'] ?? null) ? $p['code_bus'] : '',
                is_string($p['immatriculation'] ?? null) ? $p['immatriculation'] : '',
                is_string($p['ligne'] ?? null) ? $p['ligne'] : ''
            );
        } catch (InvalidArgumentException $exception) {
            return [$exception->getMessage()];
        }
        return [];
    }
}

 
final class TrajetController {private TrajetModel $model;public function __construct(){$this->model=new TrajetModel(Database::getConnexion());}public function all():array{return $this->model->all();}public function save(array $p):void{$this->model->save((int)($p['id']??0),(int)($p['depart']??0),(int)($p['destination']??0));}public function delete(int $id):void{$this->model->delete($id);}}

 
final class IncidentController
{
    private AlertModel $alerts;
    private IncidentModel $model;
    private BusModel $buses;

    public function __construct(?IncidentModel $model = null, ?BusModel $buses = null)
    {
        $this->alerts = new AlertModel();
        $this->model = $model ?? new IncidentModel();
        $this->buses = $buses ?? new BusModel();
    }

    public function station(int $id): ?array { return $this->alerts->station($id); }
    public function buses(): array { return $this->buses->actifs(); }

    public function signaler(UserModel $current, array $input, array $files = []): int
    {
        if (!in_array($current->getRole(), ['user', 'driver', 'admin'], true)) {
            http_response_code(403);
            exit('Les utilisateurs, les chauffeurs et les administrateurs peuvent signaler un incident.');
        }
        $stationId = filter_var($input['station_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($stationId === false || !$this->station((int) $stationId)) {
            throw new InvalidArgumentException('La station sélectionnée est invalide.');
        }
        $type = is_string($input['type_incident'] ?? null) ? $input['type_incident'] : '';
        if (!in_array($type, ['accident', 'panne', 'securite', 'equipement', 'autre'], true)) {
            throw new InvalidArgumentException('Choisissez un type d’incident valide.');
        }
        $busIdRaw = $input['bus_id'] ?? '';
        $busId = null;
        if ($busIdRaw !== '' && $busIdRaw !== null) {
            $busId = filter_var($busIdRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($busId === false) throw new InvalidArgumentException('Le bus sélectionné est invalide.');
        }
        $station = $this->station((int) $stationId);
        $lieu = trim(is_string($input['lieu'] ?? null) ? $input['lieu'] : '');
        if ($lieu === '') $lieu = (string) $station['localisation'];
        $description = trim(is_string($input['description'] ?? null) ? $input['description'] : '');
        $length = function_exists('mb_strlen') ? mb_strlen($description) : strlen($description);
        if ($length < 5 || $length > 2000) throw new InvalidArgumentException('Décrivez le problème en 5 à 2 000 caractères.');
        $placeLength = function_exists('mb_strlen') ? mb_strlen($lieu) : strlen($lieu);
        if ($placeLength > 200) throw new InvalidArgumentException('Le lieu ne doit pas dépasser 200 caractères.');
        $photo = IncidentPhotoModel::lireUpload($files['photo'] ?? []);
        return $this->alerts->creer($current->getId(), (int) $stationId, $busId, $type, $lieu, $description, $photo);
    }

    public function dashboardData(): array
    {
        $data = [
            'incidentStats' => ['total'=>0,'en_attente'=>0,'resolus'=>0,'non_resolus'=>0],
            'recentIncidents' => [], 'incidentError' => ''
        ];
        try {
            $data['incidentStats'] = $this->model->statistiques();
            $data['recentIncidents'] = $this->model->liste('admin', 0, 6);
        } catch (Throwable $exception) {
            error_log('SmartStop incidents dashboard: ' . $exception->getMessage());
            $data['incidentError'] = 'Impossible de charger les incidents. Vérifiez les tables alertes et buses dans la base smartstop.';
        }
        return $data;
    }

    public function listeData(UserModel $current): array
    {
        $role = $current->getRole();
        if (!in_array($role, ['admin', 'driver', 'security'], true)) {
            http_response_code(403); exit('Accès réservé aux chauffeurs, administrateurs et agents de sécurité.');
        }
        $data = [
            'incidents' => [],
            'incidentStats' => ['total'=>0,'en_attente'=>0,'resolus'=>0,'non_resolus'=>0],
            'buses' => [], 'canManageBuses' => $role === 'admin',
            'canUpdateIncidentStatus' => $role === 'security',
            'canViewOnlyIncidents' => $role === 'driver',
            'incidentNotice' => $_SESSION['incident_notice'] ?? '', 'incidentError' => ''
        ];
        unset($_SESSION['incident_notice']);
        try {
            $data['incidents'] = $this->model->liste($role, $current->getId());
            $data['incidentStats'] = $this->model->statistiques($role, $current->getId());
            if ($role === 'admin') $data['buses'] = $this->buses->actifs();
        } catch (Throwable $exception) {
            error_log('SmartStop incidents list: ' . $exception->getMessage());
            $data['incidentError'] = 'La table alertes ou buses est absente. Vérifiez la base smartstop.';
        }
        return $data;
    }

    public function traiter(UserModel $current, array $input): void
    {
        $op = is_string($input['op'] ?? null) ? $input['op'] : '';
        if ($op === 'add_bus') {
            if ($current->getRole() !== 'admin') { http_response_code(403); exit('Seul l’administrateur peut ajouter un bus.'); }
            $this->buses->ajouter(
                is_string($input['code_bus'] ?? null) ? $input['code_bus'] : '',
                is_string($input['immatriculation'] ?? null) ? $input['immatriculation'] : '',
                is_string($input['ligne'] ?? null) ? $input['ligne'] : ''
            );
            return;
        }
        $id = filter_var($input['alerte_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) throw new InvalidArgumentException('Incident sélectionné invalide.');
        if ($op === 'update_status') {
            if ($current->getRole() !== 'security') { http_response_code(403); exit('Seul un agent de sécurité peut modifier l’état d’un incident.'); }
            $status = is_string($input['statut'] ?? null) ? $input['statut'] : '';
            $this->model->mettreAJourEtatParAgent((int) $id, $current->getId(), $status);
            return;
        }
        throw new InvalidArgumentException('Action incident inconnue.');
    }
}



final class ReglageStatistiquesController {
    public function data(int $id,array $query): array {
        $m=new ReglageStatistiquesModel(Database::getConnexion());
        [$period,$from,$to]=ReglageStatistiquesModel::period($query);
        $stations=$m->stations(); $station=null; foreach($stations as $s) if((int)$s['id']===$id) $station=$s;
        if(!$station) throw new InvalidArgumentException('Station introuvable.');
        $recorded=$m->recorded($id,$from,$to); $origin=$station['source']==='iot'?'iot':'weather';
        $local=array_values(array_filter($recorded,static fn($r)=>$r['origine']===$origin));
        $weather=$origin==='weather'?ReglageStatistiquesModel::weather($station,$from,$to):[];
        $rows=$weather?:$local;
        $source=$weather?'Open-Meteo · estimations météo horaires extérieures':($origin==='iot'?'Capteur IoT · mesures enregistrées':'Open-Meteo · mesures enregistrées localement (historique horaire indisponible)');
        $counts=['heat'=>0,'cool'=>0,'idle'=>0,'unknown'=>0];
        foreach($local as $r) { if($r['chauffage']===null||$r['commande']===null) $counts['unknown']++; elseif($r['chauffage']) $counts['heat']++; elseif($r['commande']) $counts['cool']++; else $counts['idle']++; }
        return compact('period','from','to','stations','station','rows','source','counts','local')+['temperature'=>ReglageStatistiquesModel::stats($rows,'temperature'),'humidite'=>ReglageStatistiquesModel::stats($rows,'humidite'),'comparison'=>$m->comparison($from,$to)];
    }
    public static function csv(array $d): void {
        header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="station-'.(int)$d['station']['id'].'-historique.csv"');
        $f=fopen('php://output','w'); fwrite($f,"\xEF\xBB\xBF"); fputcsv($f,['Date (Africa/Tunis)','Temperature C','Humidite %','Source'],';','"','');
        foreach($d['rows'] as $r) fputcsv($f,[$r['date'],$r['temperature'],$r['humidite'],$r['origine']],';','"',''); fclose($f);
    }
}


final class SmartStopOptionsController
{
    public const LANGUAGES=['fr'=>'Français','ar'=>'العربية','en'=>'English','es'=>'Español','de'=>'Deutsch'];
    private static ?array $pref=null;
    public static function preference(?UserModel $user): array {
        if (self::$pref!==null) return self::$pref;
        try { return self::$pref=$user?(new SmartStopOptionsModel())->preference($user->getId()):[]; }
        catch (PDOException $e) { return self::$pref=[]; }
    }
    public static function language(?UserModel $user): string {
        $lang=self::preference($user)['language'] ?? ($_SESSION['ss_language']??'fr');
        return isset(self::LANGUAGES[$lang])?$lang:'fr';
    }
    public static function token(): string {
        return $_SESSION['ss_visit_token'] ??= bin2hex(random_bytes(32));
    }
    public static function leave(): void {
        if (isset($_SESSION['ss_visit_token'])) {
            try { (new SmartStopOptionsModel())->leave($_SESSION['ss_visit_token']); } catch (PDOException $e) {}
        }
    }
    public static function eligible(?UserModel $user): bool {
        if (!$user || $user->getRole()!=='user') return false;
        try { return (new SmartStopOptionsModel())->canReview($user->getId()); } catch (PDOException $e) { return false; }
    }
    public static function handle(string $action, AuthController $auth, ?UserModel $current): void {
        $model=new SmartStopOptionsModel();
        if ($action==='ss_photo') {
            $user=$auth->requireAuth(); $image=$model->photo($user->getId());
            if (empty($image['photo']) || !in_array($image['photo_mime'],['image/jpeg','image/png','image/webp'],true)) { http_response_code(404); exit; }
            header('Content-Type: '.$image['photo_mime']); header('Content-Length: '.strlen($image['photo'])); echo $image['photo']; exit;
        }
        if ($action==='ss_stats') {
            $current=$auth->requireRole('admin'); $csrfToken=$auth->getCsrfToken(); $title='Fréquentation et satisfaction'; $stats=$model->dashboard();
            ob_start(); require __DIR__.'/../Views/Utilisateur/options_stats.php'; $content=ob_get_clean();
            require __DIR__.'/../Views/Utilisateur/Commun/layout_admin.php'; exit;
        }
        $auth->checkPost();
        if ($action==='ss_language') {
            $lang=$_POST['language']??'';
            if (!is_string($lang)||!isset(self::LANGUAGES[$lang])) { http_response_code(400); exit; }
            if ($current) $model->language($current->getId(),$lang);
            $_SESSION['ss_language']=$lang;
            $return=$_POST['return']??'';
            
            $allowed=['home','stations','station_details','profile','profile_edit','reglages','station_history','admin','users','admin_stations','trajets','observation','abonnements','admin_abonnements','reservation_speciale','reservations_speciales','incidents','interventions','incident_notifications','incident_partenaires','controle_acces','favoris','login','register','dashboard','community','green_day','ss_stats'];
            $params=[]; if (is_string($return)) parse_str($return,$params);
            if (!isset($params['action']) || !is_string($params['action']) || !in_array($params['action'],$allowed,true)) $params=['action'=>'home'];
            $params=array_filter($params,fn($v)=>is_string($v)&&strlen($v)<=150);
            header('Location: index.php?'.http_build_query($params)); exit;
        }
        if ($action==='ss_presence') {
            $model->visit(self::token(),$current?$current->getId():null); http_response_code(204); exit;
        }
        if ($action==='ss_review') {
            $user=$auth->requireRole('user'); $score=filter_var($_POST['score']??null,FILTER_VALIDATE_INT);
            $comment=$_POST['comment']??'';
            if ($score===false||$score<1||$score>4||!is_string($comment)||!preg_match('//u',$comment)||preg_match_all('/./us',$comment)>500) { http_response_code(400); exit; }
            $model->review($user->getId(),$score,trim($comment)); http_response_code(204); exit;
        }
        if ($action==='ss_photo_save') {
            $user=$auth->requireAuth();
            try {
                if (($_POST['remove']??'')==='1') $model->savePhoto($user->getId(),null,null);
                else {
                    $f=$_FILES['photo']??null;
                    if (!is_array($f)||($f['error']??null)!==UPLOAD_ERR_OK||!is_int($f['size']??null)||$f['size']>2*1024*1024||!is_string($f['tmp_name']??null)||!is_uploaded_file($f['tmp_name'])) throw new InvalidArgumentException('Sélectionnez une image de 2 Mo maximum.');
                    $info=@getimagesize($f['tmp_name']); $mime=$info['mime']??'';
                    if (!$info||!in_array($mime,['image/jpeg','image/png','image/webp'],true)||$info[0]>4096||$info[1]>4096||$info[0]*$info[1]>12000000) throw new InvalidArgumentException('Format ou dimensions de photo invalides.');
                    if (!function_exists('imagecreatefromstring')) throw new InvalidArgumentException('Activez l’extension GD de PHP pour les photos.');
                    $image=@imagecreatefromstring(file_get_contents($f['tmp_name']));
                    if (!$image) throw new InvalidArgumentException('Image invalide.');
                    $side=min(imagesx($image),imagesy($image)); $avatar=imagecreatetruecolor(256,256);
                    imagefill($avatar,0,0,imagecolorallocate($avatar,255,255,255));
                    imagecopyresampled($avatar,$image,0,0,(int)((imagesx($image)-$side)/2),(int)((imagesy($image)-$side)/2),256,256,$side,$side);
                    ob_start(); imagejpeg($avatar,null,88); $bytes=ob_get_clean(); imagedestroy($image); imagedestroy($avatar);
                    $model->savePhoto($user->getId(),$bytes,'image/jpeg');
                }
                $_SESSION['profile_notice']='Photo de profil mise à jour.';
            } catch (InvalidArgumentException $e) { $_SESSION['profile_notice']=$e->getMessage(); }
            header('Location: index.php?action=profile'); exit;
        }
    }
}
