<?php
 
require_once __DIR__ . '/../config.php';

 
class UserModel {
    private int $id = 0;
    private string $username = '';
    private string $email = '';
    private string $phone = '';
    public function getPhone(): string { return $this->phone; }
    public function setPhone(string $value): void { $this->phone = $value; }
    private string $password = '';
    private string $role = 'user';
    private string $createdAt = '';
    public function getId(): int { return $this->id; }
    public function setId(int $value): void { $this->id = $value; }
    public function getUsername(): string { return $this->username; }
    public function setUsername(string $value): void { $this->username = $value; }
    public function getEmail(): string { return $this->email; }
    public function setEmail(string $value): void { $this->email = $value; }
    public function getPassword(): string { return $this->password; }
    public function setPassword(string $value): void { $this->password = $value; }
    public function getRole(): string { return $this->role; }
    public function setRole(string $value): void { $this->role = $value; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function setCreatedAt(string $value): void { $this->createdAt = $value; }
    public static function fromArray(array $row): self {
        $user = new self();
        $user->setId((int) ($row['id'] ?? 0));
        $user->setUsername((string) ($row['username'] ?? ''));
        $user->setEmail((string) ($row['email'] ?? ''));
        $user->setPhone((string) ($row['phone'] ?? ''));
        $user->setPassword((string) ($row['password'] ?? ''));
        $user->setRole((string) ($row['role'] ?? 'user'));
        $user->setCreatedAt((string) ($row['created_at'] ?? ''));
        return $user;
    }
}

 







final class SmtpMailer
{
    private const HOST = 'smtp.gmail.com';
    private const PORT = 587;
    private const TIMEOUT = 20;

    public static function isConfigured(): bool
    {
        $sender = defined('GMAIL_EMAIL') ? trim((string) GMAIL_EMAIL) : '';
        $appPassword = defined('GMAIL_APP_PASSWORD')
            ? preg_replace('/\s+/', '', (string) GMAIL_APP_PASSWORD)
            : '';

        return filter_var($sender, FILTER_VALIDATE_EMAIL) !== false
            && strlen($appPassword) === 16
            && extension_loaded('openssl')
            && function_exists('stream_socket_client');
    }

    public static function configurationError(): string
    {
        if (!extension_loaded('openssl')) {
            return 'L’extension PHP OpenSSL est désactivée. Activez extension=openssl dans php.ini de XAMPP, puis redémarrez Apache.';
        }

        $sender = defined('GMAIL_EMAIL') ? trim((string) GMAIL_EMAIL) : '';
        $appPassword = defined('GMAIL_APP_PASSWORD')
            ? preg_replace('/\s+/', '', (string) GMAIL_APP_PASSWORD)
            : '';

        if (filter_var($sender, FILTER_VALIDATE_EMAIL) === false) {
            return 'Configurez une seule fois le Gmail expéditeur de SmartStop dans SmartStop/config.php (GMAIL_EMAIL). Les emails des membres sont récupérés automatiquement depuis le formulaire.';
        }
        if (strlen($appPassword) !== 16) {
            return 'Configurez une seule fois le mot de passe d’application Google (16 caractères) dans SmartStop/config.php (GMAIL_APP_PASSWORD). Ne mettez pas votre mot de passe Gmail habituel.';
        }
        return 'La configuration de l’envoi Gmail est incomplète. Vérifiez GMAIL_EMAIL et GMAIL_APP_PASSWORD dans SmartStop/config.php.';
    }

    public static function sendVerificationCode(string $recipient, string $code, string $purpose = 'reinitialisation'): bool
    {
        return self::sendMessage($recipient,$code,$purpose);
    }

    public static function sendCommunityConfirmation(string $recipient,string $date): bool { return self::sendMessage($recipient,$date,'community'); }

    private static function sendMessage(string $recipient,string $code,string $purpose): bool {
        $recipient = trim($recipient);
        if (!self::isConfigured() || filter_var($recipient, FILTER_VALIDATE_EMAIL) === false) {
            error_log('SmartStop SMTP: configuration absente ou adresse destinataire invalide.');
            return false;
        }

        $sender = trim((string) GMAIL_EMAIL);
        $appPassword = preg_replace('/\s+/', '', (string) GMAIL_APP_PASSWORD);
        $subject = $purpose === 'inscription'
            ? 'SmartStop - Verification de votre adresse email'
            : 'SmartStop - Code de reinitialisation';

        $body = "Bonjour,\r\n\r\n"
            . ($purpose === 'inscription'
                ? "Merci de vous inscrire sur SmartStop. Pour confirmer cette adresse email et creer votre compte, saisissez le code suivant :\r\n\r\n"
                : "Voici votre code de securite SmartStop :\r\n\r\n")
            . $code . "\r\n\r\n"
            . "Ce code est valable pendant 10 minutes et ne peut etre utilise qu'une seule fois.\r\n"
            . "Ne le communiquez a personne. Si vous n'etes pas a l'origine de cette demande, ignorez cet email.\r\n\r\n"
            . "L'equipe SmartStop\r\n";

        if ($purpose === 'community') { $subject = 'SmartStop Green Day - Inscription recue'; $body = "Bonjour,\r\nVotre inscription au Green Day du $code est enregistree, en attente de validation. Consultez votre espace SmartStop pour le suivi.\r\n"; }
        $messageId = sprintf('<%s@smartstop.local>', bin2hex(random_bytes(12)));
        $headers = [
            'Date: ' . date(DATE_RFC2822),
            'From: SmartStop <' . $sender . '>',
            'To: <' . $recipient . '>',
            'Subject: ' . $subject,
            'Message-ID: ' . $messageId,
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
        ];
        $encodedBody = chunk_split(base64_encode($body), 76, "\r\n");
        $message = implode("\r\n", $headers) . "\r\n\r\n" . $encodedBody;
         
        $message = preg_replace('/(^|\r\n)\./', '$1..', $message) ?? $message;

        $context = stream_context_create([
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
                'peer_name' => self::HOST,
                'SNI_enabled' => true,
            ],
        ]);

        $errno = 0;
        $errstr = '';
        $socket = @stream_socket_client(
            'tcp://' . self::HOST . ':' . self::PORT,
            $errno,
            $errstr,
            self::TIMEOUT,
            STREAM_CLIENT_CONNECT,
            $context
        );
        if (!is_resource($socket)) {
            error_log('SmartStop SMTP: connexion impossible (' . $errno . '): ' . $errstr);
            return false;
        }

        stream_set_timeout($socket, self::TIMEOUT);
        try {
            self::expect($socket, [220], 'connexion');
            self::command($socket, 'EHLO smartstop.local', [250], 'EHLO initial');
            self::command($socket, 'STARTTLS', [220], 'STARTTLS');

            $crypto = @stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
            if ($crypto !== true) {
                throw new RuntimeException('negociation TLS impossible');
            }

            self::command($socket, 'EHLO smartstop.local', [250], 'EHLO TLS');
            self::command($socket, 'AUTH LOGIN', [334], 'AUTH LOGIN');
            self::command($socket, base64_encode($sender), [334], 'identifiant SMTP');
            self::command($socket, base64_encode($appPassword), [235], 'authentification SMTP');
            self::command($socket, 'MAIL FROM:<' . $sender . '>', [250], 'MAIL FROM');
            self::command($socket, 'RCPT TO:<' . $recipient . '>', [250, 251], 'RCPT TO');
            self::command($socket, 'DATA', [354], 'DATA');
            self::writeAll($socket, $message . "\r\n.\r\n");
            self::expect($socket, [250], 'acceptation du message');
            self::command($socket, 'QUIT', [221], 'QUIT');
            fclose($socket);
            return true;
        } catch (Throwable $exception) {
            error_log('SmartStop SMTP: ' . $exception->getMessage());
            if (is_resource($socket)) {
                @fwrite($socket, "QUIT\r\n");
                fclose($socket);
            }
            return false;
        }
    }

    private static function command($socket, string $command, array $acceptedCodes, string $phase): string
    {
        self::writeAll($socket, $command . "\r\n");
        return self::expect($socket, $acceptedCodes, $phase);
    }

    private static function writeAll($socket, string $data): void
    {
        $length = strlen($data);
        $written = 0;
        while ($written < $length) {
            $result = fwrite($socket, substr($data, $written));
            if ($result === false || $result === 0) {
                throw new RuntimeException('ecriture SMTP interrompue');
            }
            $written += $result;
        }
    }

    private static function expect($socket, array $acceptedCodes, string $phase): string
    {
        $response = '';
        $lastLine = '';
        do {
            $line = fgets($socket, 515);
            if ($line === false) {
                $meta = stream_get_meta_data($socket);
                throw new RuntimeException('aucune reponse SMTP pendant ' . $phase . (!empty($meta['timed_out']) ? ' (timeout)' : ''));
            }
            $response .= $line;
            $lastLine = $line;
        } while (preg_match('/^\d{3}-/', $lastLine) === 1);

        $code = (int) substr($lastLine, 0, 3);
        if (!in_array($code, $acceptedCodes, true)) {
             
            throw new RuntimeException($phase . ' refuse par Gmail (' . $code . '): ' . trim($response));
        }
        return $response;
    }
}

 
class ObservationModel {
 public PDO $db;
 public function __construct(){ $this->db=Database::getConnexion(); }
 public function q($sql,$args=[]){$s=$this->db->prepare($sql);$s->execute($args);return $s;}
 public function date(){return $this->q('SELECT date_simulation FROM observation_config WHERE id=1')->fetchColumn()?:date('Y-m-d');}
 public function events(){return $this->q('SELECT * FROM observation_events ORDER BY id')->fetchAll();}
 public function active(){ $d=$this->date();$md=substr($d,5);$best=null;foreach($this->events() as $v){if(!$v['actif'])continue;$inside=$v['debut']<=$v['fin']?($md>=$v['debut']&&$md<=$v['fin']):($md>=$v['debut']||$md<=$v['fin']);if($inside&&(!$best||$v['reduction']>$best['reduction']))$best=$v;}if($best){$end=new DateTimeImmutable(substr($d,0,4).'-'.$best['fin']);if($end->format('Y-m-d')<$d)$end=$end->modify('+1 year');$best['seconds']=max(0,$end->modify('+1 day')->getTimestamp()-(new DateTimeImmutable($d.' '.date('H:i:s')))->getTimestamp());}return $best;}
 public function ads($all=false){$d=$this->date();return $all?$this->q('SELECT * FROM observation_ads ORDER BY id')->fetchAll():$this->q('SELECT * FROM observation_ads WHERE actif=1 AND (debut IS NULL OR debut<=?) AND (fin IS NULL OR fin>=?) ORDER BY id',[$d,$d])->fetchAll();}
 public function stats(){return $this->q('SELECT titre,COUNT(*) AS nombre,SUM(montant) AS revenus FROM observation_sales GROUP BY titre ORDER BY revenus DESC')->fetchAll();}
 public function record($id,$amount,$reduc,$event){if($event)$this->q('INSERT INTO observation_sales VALUES(?,?,?,?,?,?)',[$id,$event['id'],$event['titre'],$reduc,$amount,$this->date()]);}
}

 
class CommunityModel extends ObservationModel {
 const GOV=['Tunis','Ariana','Ben Arous','Manouba','Bizerte','Béja','Jendouba','Le Kef','Siliana','Nabeul','Zaghouan','Sousse','Monastir','Mahdia','Sfax','Kairouan','Kasserine','Sidi Bouzid','Gabès','Médenine','Tataouine','Gafsa','Tozeur','Kébili'];
 const ACTIVITIES=['plantation'=>'Plantation d’arbres','nettoyage'=>'Nettoyage','entretien'=>'Entretien des espaces verts','organisation'=>'Organisation et bénévolat','materiel'=>'Don de matériel ou de plants'];
 function all(){return $this->q('SELECT * FROM community_events ORDER BY start_date')->fetchAll();}
 function celebration(){try{$d=$this->date();return $this->q("SELECT * FROM community_events WHERE active=1 AND start_date=? AND end_date>=? ORDER BY (theme='tree') DESC,id LIMIT 1",[$d,$d])->fetch()?:null;}catch(PDOException $e){return null;}}
 function green(){return $this->q("SELECT * FROM community_events WHERE theme='tree' AND active=1 AND start_date=? AND end_date>=start_date ORDER BY id LIMIT 1",[$this->date()])->fetch()?:null;}
 function zones($id){return $this->q('SELECT * FROM community_zones WHERE event_id=? ORDER BY governorate,name',[$id])->fetchAll();}
 function participants($id){return $this->q('SELECT p.*,z.name zone_name FROM community_participants p LEFT JOIN community_zones z ON z.id=p.zone_id WHERE p.event_id=? ORDER BY p.id DESC',[$id])->fetchAll();}
 function totals($id){return $this->q("SELECT COUNT(*) total,COALESCE(SUM(status='approved'),0) approved,COALESCE(SUM(CASE WHEN status<>'rejected' THEN trees ELSE 0 END),0) trees FROM community_participants WHERE event_id=?",[$id])->fetch();}
 function own($id,$uid){return $this->q('SELECT * FROM community_participants WHERE event_id=? AND user_id=?',[$id,$uid])->fetch();}
}

 
final class StationModel {
    public function __construct(private array $data) {}
    public function getId(): int { return (int)$this->data['id']; }
    public function getNom(): string { return $this->data['nom']; }
    public function getLocalisation(): string { return $this->data['localisation']; }
    public function getSource(): string { return $this->data['source']; }
    public function getLatitude(): ?float { return isset($this->data['latitude'])?(float)$this->data['latitude']:null; }
    public function getLongitude(): ?float { return isset($this->data['longitude'])?(float)$this->data['longitude']:null; }
    public function getStatut(): string { $status=$this->data['statut']??''; return in_array($status,['operational','maintenance','fault'],true)?$status:'maintenance'; }
    public function getStatusLabel(): string { return ['operational'=>'Opérationnelle','maintenance'=>'En maintenance','fault'=>'En panne'][$this->getStatut()]??'En maintenance'; }
    public function getReference(): ?string { return $this->data['date_reference']??null; }
    public function getOrigine(): ?string { return $this->data['origine']??null; }
    public function getCommande(): ?int { if($this->getStatut()!=='operational'||$this->getSeuil()===null) return 0; if(!$this->isFresh()||$this->getTemperature()===null) return null; return $this->getTemperature()>$this->getSeuil()?1:0; }
    public function getSeuilChauffage(): ?float { return isset($this->data['seuil_chauffage'])?(float)$this->data['seuil_chauffage']:null; }
    public function getChauffage(): ?int { if($this->getStatut()!=='operational'||$this->getSeuilChauffage()===null) return 0; if(!$this->isFresh()||$this->getTemperature()===null) return null; return $this->getTemperature()<$this->getSeuilChauffage()?1:0; }
    public function getSeuil(): ?float { return isset($this->data['seuil']) ? (float)$this->data['seuil'] : null; }
    public function getTemperature(): ?float { return isset($this->data['temperature']) ? (float)$this->data['temperature'] : null; }
    public function getHumidite(): ?float { return isset($this->data['humidite']) ? (float)$this->data['humidite'] : null; }
    public function getEtat(): ?int { return isset($this->data['climatisation']) ? (int)$this->data['climatisation'] : null; }
    public function getDateMesure(): ?string { return $this->data['date_mesure'] ?? null; }
    public function isFresh(): bool { return (bool)($this->data['fresh'] ?? false); }
}

 
final class BusModel
{
    private const GOUVERNORATS = ['Ariana','Béja','Ben Arous','Bizerte','Gabès','Gafsa','Jendouba','Kairouan','Kasserine','Kébili','Kef','Mahdia','Manouba','Médenine','Monastir','Nabeul','Sfax','Sidi Bouzid','Siliana','Sousse','Tataouine','Tozeur','Tunis','Zaghouan'];

    private static function gouvernorat(string $texte): ?string
    {
        $cle = preg_replace('/^(le|la) (?=kef$|manouba$)/', '', LieuModel::normaliser($texte));
        foreach (self::GOUVERNORATS as $nom) if (LieuModel::normaliser($nom) === $cle) return $nom;
        return null;
    }

    private static function formaterImmatriculation(string $texte): string
    {
        if ($texte === '') return '';
        if (!preg_match('/^([1-9][0-9]{0,2}) +TUNIS +([1-9][0-9]{0,3})$/Di', $texte, $m) || (int) $m[1] > 268) {
            throw new InvalidArgumentException('Immatriculation invalide : un nombre de 1 à 268, TUNIS, puis un nombre de 1 à 9999 (ex. 123 TUNIS 4567).');
        }
        return $m[1] . ' TUNIS ' . $m[2];
    }

    private static function formaterLigne(string $texte): string
    {
        if ($texte === '') return '';
        $parties = preg_split('/[-–—]/u', $texte) ?: [];
        $depart = self::gouvernorat($parties[0] ?? ''); $arrivee = self::gouvernorat($parties[1] ?? '');
        if (count($parties) !== 2 || $depart === null || $arrivee === null) {
            throw new InvalidArgumentException('Ligne invalide : deux gouvernorats de Tunisie séparés par un tiret (ex. Tunis - Sfax).');
        }
        if ($depart === $arrivee) throw new InvalidArgumentException('Ligne invalide : les deux gouvernorats doivent être différents.');
        return $depart . ' - ' . $arrivee;
    }

    private PDO $db;
    public function __construct() { $this->db = Database::getConnexion(); }

    public function actifs(): array
    {
        return $this->db->query("SELECT id, code_bus, immatriculation, ligne FROM buses WHERE statut='actif' ORDER BY code_bus")->fetchAll();
    }

    public function actifsAvecIncidents(): array
    {
        $sql = "SELECT b.id, b.code_bus, b.immatriculation, b.ligne,
                    (SELECT COUNT(*) FROM alertes a WHERE a.bus_id = b.id) AS total_incidents,
                    (SELECT COUNT(*) FROM alertes a WHERE a.bus_id = b.id AND a.statut = 'en_attente') AS incidents_en_attente,
                    la.type_incident AS dernier_type, la.statut AS dernier_statut, la.created_at AS dernier_date,
                    s.nom AS dernier_station
                FROM buses b
                LEFT JOIN alertes la ON la.id = (SELECT MAX(a2.id) FROM alertes a2 WHERE a2.bus_id = b.id)
                LEFT JOIN stations s ON s.id = la.station_id
                WHERE b.statut = 'actif'
                ORDER BY b.code_bus";
        return $this->db->query($sql)->fetchAll();
    }

    public function ajouter(string $code, string $immatriculation, string $ligne): void
    {
        $code = trim($code); $immatriculation = trim($immatriculation); $ligne = trim($ligne);
        if (!preg_match('/^[A-Za-z0-9_-]{2,50}$/D', $code)) {
            throw new InvalidArgumentException('Le code du bus doit contenir 2 à 50 lettres ou chiffres.');
        }
        if ((function_exists('mb_strlen') ? mb_strlen($immatriculation) : strlen($immatriculation)) > 30 || (function_exists('mb_strlen') ? mb_strlen($ligne) : strlen($ligne)) > 100) {
            throw new InvalidArgumentException('Les informations du bus sont trop longues.');
        }
        $immatriculation = self::formaterImmatriculation($immatriculation);
        $ligne = self::formaterLigne($ligne);
        try {
            $stmt = $this->db->prepare('INSERT INTO buses (code_bus, immatriculation, ligne) VALUES (?, ?, ?)');
            $stmt->execute([$code, $immatriculation !== '' ? $immatriculation : null, $ligne !== '' ? $ligne : null]);
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') throw new InvalidArgumentException('Ce code ou cette immatriculation existe déjà.');
            throw $exception;
        }
    }
}

 
final class IncidentPhotoModel {
    public static function lireUpload(array $file): ?array {
        $error=$file['error']??UPLOAD_ERR_NO_FILE;
        if ($error===UPLOAD_ERR_NO_FILE) return null;
        if ($error!==UPLOAD_ERR_OK || !is_string($file['tmp_name']??null) || !is_uploaded_file($file['tmp_name'])) throw new InvalidArgumentException('Photo non reçue. Réessayez avec un fichier de 2 Mo maximum.');
        $path=$file['tmp_name']; $size=filesize($path);
        if (!$size || $size>2097152) throw new InvalidArgumentException('La photo doit peser au maximum 2 Mo.');
        $info=@getimagesize($path); $mime=(new finfo(FILEINFO_MIME_TYPE))->file($path);
        if (!$info || !in_array($mime,['image/jpeg','image/png','image/webp'],true) || ($info['mime']??null)!==$mime || $info[0]>6000 || $info[1]>6000 || $info[0]*$info[1]>20000000) throw new InvalidArgumentException('Choisissez une image JPEG, PNG ou WebP valide (20 mégapixels maximum).');
        $bytes=file_get_contents($path);
        if ($bytes===false || strlen($bytes)>2097152) throw new InvalidArgumentException('Lecture de la photo impossible.');
        return ['mime'=>$mime,'contenu'=>$bytes];
    }
    public static function enregistrer(PDO $db,int $id,array $photo): void {
        $s=$db->prepare('INSERT INTO incident_photos(alerte_id,mime,contenu) VALUES(?,?,?)');
        $s->bindValue(1,$id,PDO::PARAM_INT); $s->bindValue(2,$photo['mime']); $s->bindValue(3,$photo['contenu'],PDO::PARAM_LOB); $s->execute();
    }
    public static function afficher(UserModel $user,int $id,bool $backOffice): void {
        $db=Database::getConnexion(); $uid=$user->getId(); $role=$user->getRole();
        $where="(a.user_id=? OR EXISTS (SELECT 1 FROM notifications n WHERE n.type='incident' AND n.alerte_id=a.id AND n.destinataire=?))"; $params=[$id,$uid,$uid];
        if ($backOffice && in_array($role,['admin','driver'],true)) { $where='1=1'; $params=[$id]; }
        elseif ($backOffice && $role==='security') { $where="(a.agent_securite_id IS NULL OR a.agent_securite_id=? OR EXISTS (SELECT 1 FROM notifications n WHERE n.type='incident' AND n.alerte_id=a.id AND n.destinataire=?))"; $params=[$id,$uid,$uid]; }
        $s=$db->prepare('SELECT p.mime,p.contenu FROM incident_photos p JOIN alertes a ON a.id=p.alerte_id WHERE a.id=? AND '.$where); $s->execute($params); $row=$s->fetch();
        if (!$row || !in_array($row['mime'],['image/jpeg','image/png','image/webp'],true)) { http_response_code(404); exit('Photo indisponible.'); }
        header('Content-Type: '.$row['mime']); header('Content-Disposition: inline'); header('Cache-Control: private, no-store'); header('X-Content-Type-Options: nosniff'); echo $row['contenu']; exit;
    }
}

 
final class IncidentNotificationModel {
 private PDO $db;
 public function __construct(){ $this->db=Database::getConnexion(); }
 private function q(string $sql,array $p=[]): PDOStatement { $s=$this->db->prepare($sql); $s->execute($p); return $s; }
 public function diffuser(int $id,string $type,string $station): void {
  $priorite=match($type){'accident'=>'urgente','securite','panne'=>'haute',default=>'normale'};
  $message='Incident #'.$id.' — '.$type.' — '.$station;
   
  $this->q("INSERT IGNORE INTO notifications(type,alerte_id,destinataire,priorite,message) SELECT 'incident',?,u.id,?,? FROM users u WHERE u.role IN ('user','driver','admin','security') AND u.account_status='active'",[$id,$priorite,$message]);
 }
 public function liste(int $uid,string $role): array {
   
   
   
  $rows=$this->q("SELECT n.id,n.type AS notification_type,n.message,n.created_at,n.lu_at,
      NULL AS priorite,NULL AS lieu,NULL AS statut,NULL AS alerte_id,0 AS has_photo,
      NULL AS reservation_id,NULL AS type_assistance,NULL AS username,NULL AS email
    FROM notifications n JOIN alertes a ON a.id=n.alerte_id
    WHERE n.type='incident' AND n.destinataire=? AND a.statut <> 'resolu'",[$uid])->fetchAll();
  if(in_array($role,['admin','driver'],true)){
   $reservations=$this->q("SELECT n.id,n.type AS notification_type,n.message,n.created_at,n.lu_at,
       NULL AS priorite,NULL AS lieu,NULL AS statut,NULL AS alerte_id,0 AS has_photo,
       NULL AS reservation_id,NULL AS type_assistance,NULL AS username,NULL AS email
     FROM notifications n JOIN reservations_speciales r ON r.id=n.reservation_id
     WHERE n.type='reservation_speciale' AND n.destinataire=? AND r.statut <> 'completed'",[$uid])->fetchAll();
   $rows=array_merge($rows,$reservations);
  }
  usort($rows,static fn($a,$b)=>strcmp((string)$b['created_at'],(string)$a['created_at']) ?: ((int)$b['id'] <=> (int)$a['id']));
  return array_slice($rows,0,100);
 }
 public function count(int $uid,string $role): int {
   
   
  $count=(int)$this->q("SELECT COUNT(*) FROM notifications n JOIN alertes a ON a.id=n.alerte_id WHERE n.destinataire=? AND n.type='incident' AND n.lu_at IS NULL AND a.statut <> 'resolu'",[$uid])->fetchColumn();
  if(in_array($role,['admin','driver'],true)) $count+=(int)$this->q("SELECT COUNT(*) FROM notifications n JOIN reservations_speciales r ON r.id=n.reservation_id WHERE n.destinataire=? AND n.type='reservation_speciale' AND n.lu_at IS NULL AND r.statut <> 'completed'",[$uid])->fetchColumn();
  return $count;
 }
 public function lire(int $uid,int $id,string $type,string $role): void {
  if(!in_array($type,['incident','reservation_speciale'],true)) return;
  if($type==='reservation_speciale' && !in_array($role,['admin','driver'],true)) return;
  $this->q('UPDATE notifications SET lu_at=COALESCE(lu_at,NOW()) WHERE id=? AND destinataire=? AND type=?',[$id,$uid,$type]);
 }
 public function partenaires(): array { return $this->q('SELECT p.*,u.email FROM incident_partenaires p LEFT JOIN users u ON u.id=p.user_id ORDER BY p.id DESC')->fetchAll(); }
 public function comptes(): array { return $this->q("SELECT id,email FROM users WHERE role='user' ORDER BY email")->fetchAll(); }
 public function save(array $p): void {
  $id=(int)($p['id']??0); $uid=(int)($p['user_id']??0); $nom=trim((string)($p['nom']??'')); $ref=trim((string)($p['convention_ref']??'')); $cat=$p['categorie']??''; $d=$p['debut']??''; $fin=$p['fin']??'';
  $validDate=static function($v){return is_string($v)&&preg_match('/^\d{4}-\d{2}-\d{2}$/D',$v)&&checkdate((int)substr($v,5,2),(int)substr($v,8,2),(int)substr($v,0,4));};
  if(!$nom||strlen($nom)>150||!$ref||strlen($ref)>100||!in_array($cat,['reparation','medical'],true)||!$validDate($d)||!$validDate($fin)||$fin<$d||!$this->q("SELECT id FROM users WHERE id=? AND role='user'",[$uid])->fetchColumn()) throw new InvalidArgumentException('Convention, compte ou dates invalides.');
  if($this->q('SELECT id FROM incident_partenaires WHERE user_id=? AND id<>?',[$uid,$id])->fetchColumn()) throw new InvalidArgumentException('Ce compte est déjà associé à un partenaire.');
  $params=[$nom,$cat,$ref,$d,$fin,$uid,isset($p['actif'])?1:0];
  if($id){$params[]=$id;$this->q('UPDATE incident_partenaires SET nom=?,categorie=?,convention_ref=?,debut=?,fin=?,user_id=?,actif=? WHERE id=?',$params);} else $this->q('INSERT INTO incident_partenaires(nom,categorie,convention_ref,debut,fin,user_id,actif) VALUES(?,?,?,?,?,?,?)',$params);
 }
 public function desactiver(int $id): void {$this->q('UPDATE incident_partenaires SET actif=0 WHERE id=?',[$id]);}
}

 
final class InterventionModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    private function query(string $sql, array $params = []): PDOStatement
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

     
    public function affecter(int $incidentId, string $type): void
    {
        $categorie = match ($type) {
            'accident' => 'medical',
            'panne', 'equipement' => 'reparation',
            default => null,
        };

        if ($categorie === null) {
            return;
        }

        $this->query(
            "INSERT IGNORE INTO interventions (alerte_id, partenaire_id)
             SELECT ?, p.id
             FROM incident_partenaires p
             INNER JOIN users u ON u.id = p.user_id
             WHERE p.categorie = ?
               AND p.actif = 1
               AND CURRENT_DATE BETWEEN p.debut AND p.fin
               AND u.role = 'user'
               AND u.account_status = 'active'
             ORDER BY p.id ASC
             LIMIT 1",
            [$incidentId, $categorie]
        );
    }

    public function liste(int $userId, string $role): array
    {
        $sql = "SELECT
                    a.id, a.type_incident, a.statut, a.description, a.user_id,
                    a.lieu, a.created_at, s.nom AS station,
                    p.nom AS partenaire, p.user_id AS partenaire_user,
                    i.id AS intervention_id, i.etat, i.updated_at,
                    e.note, e.commentaire
                FROM alertes a
                INNER JOIN stations s ON s.id = a.station_id
                LEFT JOIN interventions i ON i.alerte_id = a.id
                LEFT JOIN incident_partenaires p ON p.id = i.partenaire_id
                LEFT JOIN evaluations e ON e.alerte_id = a.id";

        if ($role === 'admin') {
            return $this->query($sql . ' ORDER BY a.id DESC')->fetchAll();
        }

        return $this->query(
            $sql . " WHERE a.user_id = ?
                      OR p.user_id = ?
                      OR EXISTS (
                          SELECT 1 FROM notifications n
                          WHERE n.type = 'incident' AND n.alerte_id = a.id AND n.destinataire = ?
                      )
                     ORDER BY a.id DESC",
            [$userId, $userId, $userId]
        )->fetchAll();
    }

    public function avancer(int $userId, int $interventionId, string $etat): void
    {
        $etatPrecedent = match ($etat) {
            'acceptee', 'refusee' => 'attente',
            'en_cours' => 'acceptee',
            'terminee' => 'en_cours',
            default => throw new InvalidArgumentException('État d’intervention invalide.')
        };

        $stmt = $this->query(
            "UPDATE interventions i
             INNER JOIN incident_partenaires p ON p.id = i.partenaire_id
             INNER JOIN alertes a ON a.id = i.alerte_id
             SET i.etat = ?
             WHERE i.id = ?
               AND p.user_id = ?
               AND p.actif = 1
               AND CURRENT_DATE BETWEEN p.debut AND p.fin
               AND i.etat = ?
               AND a.statut <> 'resolu'",
            [$etat, $interventionId, $userId, $etatPrecedent]
        );

        if ($stmt->rowCount() === 0) {
            throw new InvalidArgumentException(
                'Action impossible : intervention non affectée, convention inactive ou transition interdite.'
            );
        }
    }

    public function evaluer(int $userId, int $incidentId, int $note, string $commentaire): void
    {
        if ($note < 1 || $note > 5 || strlen($commentaire) > 1000) {
            throw new InvalidArgumentException('La note doit être comprise entre 1 et 5 et le commentaire limité à 1 000 caractères.');
        }

        $stmt = $this->query(
            "INSERT IGNORE INTO evaluations (alerte_id, user_id, note, commentaire)
             SELECT id, user_id, ?, ?
             FROM alertes
             WHERE id = ? AND user_id = ? AND statut = 'resolu'",
            [$note, $commentaire, $incidentId, $userId]
        );

        if ($stmt->rowCount() === 0) {
            throw new InvalidArgumentException('Évaluation impossible : incident non résolu ou déjà évalué.');
        }
    }

    public function carte(): array
    {
        return $this->query(
            "SELECT s.id, s.nom, s.latitude, s.longitude,
                    COUNT(a.id) AS incidents,
                    COALESCE(MAX(
                        CASE
                            WHEN a.type_incident IN ('accident') THEN 2
                            WHEN a.id IS NOT NULL THEN 1
                            ELSE 0
                        END
                    ), 0) AS gravite
             FROM stations s
             LEFT JOIN alertes a
               ON a.station_id = s.id AND a.statut <> 'resolu'
             GROUP BY s.id, s.nom, s.latitude, s.longitude"
        )->fetchAll();
    }
}

 
final class AlertModel
{
    private PDO $db;
    public function __construct() { $this->db = Database::getConnexion(); }

    public function station(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT id, nom, localisation FROM stations WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function creer(int $userId, int $stationId, ?int $busId, string $type, string $lieu, string $description, ?array $photo = null): int
    {
         
         
        $this->db->beginTransaction();
        try {
        $stmt = $this->db->prepare(
            'INSERT INTO alertes (user_id, station_id, bus_id, type_incident, lieu, description) VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$userId, $stationId, $busId, $type, $lieu, $description]);
        $id=(int)$this->db->lastInsertId();
        if ($photo !== null) IncidentPhotoModel::enregistrer($this->db,$id,$photo);
        (new IncidentNotificationModel())->diffuser($id,$type,$this->station($stationId)['nom']);
        (new InterventionModel())->affecter($id, $type);
        $this->db->commit(); return $id;
        } catch(Throwable $ex){if($this->db->inTransaction())$this->db->rollBack();throw $ex;}
    }
}

 
final class IncidentModel
{
    private PDO $db;
    private ?string $userNameColumn = null;
    public function __construct() { $this->db = Database::getConnexion(); }

    private function userNameColumn(): string
    {
        if ($this->userNameColumn !== null) return $this->userNameColumn;
        $columns = $this->db->query('SHOW COLUMNS FROM users')->fetchAll(PDO::FETCH_COLUMN, 0);
        if (in_array('username', $columns, true)) return $this->userNameColumn = 'username';
        if (in_array('name', $columns, true)) return $this->userNameColumn = 'name';
        throw new RuntimeException('Colonne username/name introuvable dans users.');
    }

    private function selectBase(): string
    {
        $nameColumn = $this->userNameColumn();
        return "
            SELECT EXISTS(SELECT 1 FROM incident_photos p WHERE p.alerte_id=a.id) AS has_photo, a.id, a.type_incident, a.lieu, a.description, a.statut, a.created_at,
                   a.assigned_at, a.resolved_at, a.station_id, a.bus_id, a.agent_securite_id,
                   s.nom AS station_nom, s.localisation AS station_localisation,
                   b.code_bus, b.immatriculation, b.ligne AS bus_ligne,
                   reporter.`{$nameColumn}` AS declarant_nom, reporter.email AS declarant_email,
                   reporter.role AS declarant_role,
                   statusAgent.`{$nameColumn}` AS status_updated_by_nom
            FROM alertes a
            INNER JOIN stations s ON s.id = a.station_id
            INNER JOIN users reporter ON reporter.id = a.user_id
            LEFT JOIN buses b ON b.id = a.bus_id
            LEFT JOIN users statusAgent ON statusAgent.id = a.chauffeur_resolution_id
        ";
    }

    private function query(string $sql, array $params = []): PDOStatement
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public function liste(string $role, int $userId = 0, ?int $limit = null): array
    {
        $sql = $this->selectBase();
        $params = [];
         
         
        $sql .= ' ORDER BY a.created_at DESC, a.id DESC';
        if ($limit !== null) $sql .= ' LIMIT ' . max(1, min(100, $limit));
        return $this->query($sql, $params)->fetchAll();
    }

    public function statistiques(?string $role = null, int $userId = 0): array
    {
        $sql = "SELECT COUNT(*) AS total,
                       SUM(statut='en_attente') AS en_attente,
                       SUM(statut='resolu') AS resolus,
                       SUM(statut='non_resolu') AS non_resolus
                FROM alertes a";
        $params = [];
         
        $row = $this->query($sql, $params)->fetch() ?: [];
        return [
            'total' => (int) ($row['total'] ?? 0),
            'en_attente' => (int) ($row['en_attente'] ?? 0),
            'resolus' => (int) ($row['resolus'] ?? 0),
            'non_resolus' => (int) ($row['non_resolus'] ?? 0),
        ];
    }

    public function mettreAJourEtatParAgent(int $alerteId, int $agentId, string $status): void
    {
        if (!in_array($status, ['resolu', 'non_resolu'], true)) {
            throw new InvalidArgumentException('Choisissez Résolu ou Non résolu.');
        }

         
         
         
         
         
        $stmt = $this->query(
            "UPDATE alertes
             SET agent_securite_id = COALESCE(agent_securite_id, ?),
                 assigned_at = COALESCE(assigned_at, NOW()),
                 statut = ?,
                 chauffeur_resolution_id = ?,
                 resolved_at = CASE WHEN ? = 'resolu' THEN NOW() ELSE NULL END
             WHERE id = ?
               AND (agent_securite_id = ? OR agent_securite_id IS NULL)",
            [$agentId, $status, $agentId, $status, $alerteId, $agentId]
        );

        if ($stmt->rowCount() === 0) {
             
             
            $stillOwned = $this->query(
                'SELECT id FROM alertes WHERE id = ? AND agent_securite_id = ?',
                [$alerteId, $agentId]
            )->fetchColumn();
            if (!$stillOwned) {
                throw new InvalidArgumentException('Cet incident est introuvable ou a déjà été pris en charge par un autre agent.');
            }
        }
    }

}

 

final class LieuModel {
    
    public const CARACTERES = "/^[\p{L}\p{M}\p{N} '’.,°()\/&–—-]+$/uD";
    
    private const VILLES = [
        'tunis'=>[36.8065,10.1815,40],'ariana'=>[36.8625,10.1956,40],'ben arous'=>[36.7531,10.2189,45],'manouba'=>[36.8081,10.0972,50],
        'bizerte'=>[37.2744,9.8739,70],'beja'=>[36.7256,9.1817,60],'jendouba'=>[36.5011,8.7802,70],'kef'=>[36.1742,8.7049,70],
        'siliana'=>[36.0849,9.3708,60],'nabeul'=>[36.4513,10.7357,75],'zaghouan'=>[36.4029,10.1429,55],'sousse'=>[35.8256,10.6370,55],
        'monastir'=>[35.7780,10.8262,45],'mahdia'=>[35.5047,11.0622,75],'sfax'=>[34.7406,10.7603,90],'kairouan'=>[35.6781,10.0963,80],
        'kasserine'=>[35.1676,8.8365,85],'sidi bouzid'=>[35.0380,9.4840,85],'gabes'=>[33.8815,10.0982,75],'medenine'=>[33.3549,10.5055,100],
        'tataouine'=>[32.9297,10.4518,300],'gafsa'=>[34.4250,8.7840,85],'tozeur'=>[33.9197,8.1335,80],'kebili'=>[33.7050,8.9650,160],
    ];
    
    private const MOTS_VIDES = ['tunisie','tunisia','gare','routiere','station','arret','bus','rue','avenue','boulevard','route','place','cite','centre','ville','nord','sud','est','ouest','les','des','sur','bab','sidi','the','street','road'];

    public static function normaliser(string $t): string {
        $t=strtr($t,['À'=>'a','Â'=>'a','Ä'=>'a','Ç'=>'c','É'=>'e','È'=>'e','Ê'=>'e','Ë'=>'e','Î'=>'i','Ï'=>'i','Ô'=>'o','Ö'=>'o','Ù'=>'u','Û'=>'u','Ü'=>'u','à'=>'a','â'=>'a','ä'=>'a','ç'=>'c','é'=>'e','è'=>'e','ê'=>'e','ë'=>'e','î'=>'i','ï'=>'i','ô'=>'o','ö'=>'o','ù'=>'u','û'=>'u','ü'=>'u']);
        return trim((string)preg_replace('/[^\p{L}\p{N}]+/u',' ',strtolower($t)));
    }
    private static function mots(string $t): array {
        return array_values(array_filter(explode(' ',self::normaliser($t)),fn($m)=>preg_match('/^\p{L}{3,}$/u',$m)&&!in_array($m,self::MOTS_VIDES,true)));
    }
    private static function distance(float $a,float $b,float $c,float $d): float {
        $h=sin(deg2rad($c-$a)/2)**2+cos(deg2rad($a))*cos(deg2rad($c))*sin(deg2rad($d-$b)/2)**2;
        return 12742*asin(min(1,sqrt($h)));
    }
    
    public static function verifier(string $localisation,float $lat,float $lon,?callable $chercher=null): string {
        $mots=self::mots($localisation); $texte=' '.self::normaliser($localisation).' '; $loin=false;
        foreach (self::VILLES as $ville=>[$vLat,$vLon,$rayon]) {
            if (!str_contains($texte,' '.$ville.' ')) continue;
            if (self::distance($lat,$lon,$vLat,$vLon)<=$rayon) return '';
            $loin=true;
        }
        if ($mots) {
            $chercher??=[self::class,'rechercher'];
            $parties=preg_split('/\s*[,–—(]\s*|\s+-\s+/u',$localisation,-1,PREG_SPLIT_NO_EMPTY)?:[];
            foreach (array_slice(array_unique([$localisation,...$parties]),0,3) as $requete) {
                if (!self::mots($requete)) continue;
                $lieux=$chercher($requete);
                if ($lieux===null) { if ($loin) break; return 'Vérification de la localisation impossible : le service de cartes ne répond pas. Vérifiez Internet ou indiquez une ville principale (ex. Sfax – centre).'; }
                foreach ($lieux as $lieu) {
                    $p=$lieu['properties']??[]; $c=$lieu['geometry']['coordinates']??[];
                    if (strtoupper((string)($p['countrycode']??''))!=='TN' || !is_numeric($c[0]??null) || !is_numeric($c[1]??null)) continue;
                    $noms=[]; foreach (['name','street','locality','district','city','county'] as $cle) if (is_string($p[$cle]??null)) $noms=array_merge($noms,self::mots($p[$cle]));
                    if (!array_intersect($mots,$noms)) continue;
                    if (self::distance($lat,$lon,(float)$c[1],(float)$c[0])<=30) return '';
                    $loin=true;
                }
            }
        }
        return $loin?'La position GPS ne correspond pas à cette localisation. Placez le point au bon endroit sur la carte.'
            :'Localisation introuvable sur la carte. Saisissez un lieu réel en Tunisie (ex. Hammamet, Nabeul).';
    }
    
    private static function rechercher(string $texte): ?array {
        if (!function_exists('curl_init')) return null;
        $ch=curl_init('https://photon.komoot.io/api/?'.http_build_query(['q'=>$texte.' Tunisie','limit'=>10,'bbox'=>'7.4,30.1,12.0,37.7'],'','&',PHP_QUERY_RFC3986));
        curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>4,CURLOPT_TIMEOUT=>8,CURLOPT_USERAGENT=>'SmartStop/1.0']);
        $corps=curl_exec($ch); $code=curl_getinfo($ch,CURLINFO_RESPONSE_CODE); curl_close($ch);
        if (!is_string($corps) || $code!==200) { error_log('SmartStop localisation: service indisponible (HTTP '.$code.')'); return null; }
        $donnees=json_decode($corps,true);
        return is_array($donnees['features']??null)?$donnees['features']:null;
    }
}

final class FavoriModel {public function __construct(private PDO $db){}public function ids(int $u):array{$q=$this->db->prepare('SELECT station_id FROM favoris WHERE user_id=?');$q->execute([$u]);return array_map('intval',$q->fetchAll(PDO::FETCH_COLUMN));}public function set(int $u,int $s,bool $add):void{$q=$this->db->prepare($add?'INSERT IGNORE INTO favoris(user_id,station_id) SELECT ?,id FROM stations WHERE id=?':'DELETE FROM favoris WHERE user_id=? AND station_id=?');$q->execute([$u,$s]);}}

 
final class MesureModel { public function __construct(private PDO $db) {} public function history(int $id): array { $q=$this->db->prepare("SELECT temperature,humidite,climatisation,commande,chauffage,date_mesure,date_reference,origine FROM mesures WHERE station_id=? AND origine='weather' ORDER BY id DESC LIMIT 50"); $q->execute([$id]); return $q->fetchAll(); } }

 
final class ReglageModel { public function __construct(public int $stationId, public float $seuil) {} }

 
final class TrajetModel { public function __construct(private PDO $db) {} public function all():array{return $this->db->query('SELECT t.*,a.nom AS nom_depart,b.nom AS nom_destination FROM trajets t JOIN stations a ON a.id=t.depart JOIN stations b ON b.id=t.destination ORDER BY t.id')->fetchAll();} public function save(int $id,int $a,int $b):void{if($a<=0||$b<=0||$a===$b)throw new InvalidArgumentException('Choisissez deux stations différentes.');$q=$this->db->prepare('SELECT COUNT(*) FROM stations WHERE id IN (?,?)');$q->execute([$a,$b]);if((int)$q->fetchColumn()!==2)throw new InvalidArgumentException('Station introuvable.');$q=$this->db->prepare('SELECT id FROM trajets WHERE depart=? AND destination=? AND id<>?');$q->execute([$a,$b,$id]);if($q->fetchColumn())throw new InvalidArgumentException('Trajet déjà enregistré.');$q=$this->db->prepare($id?'UPDATE trajets SET depart=?,destination=? WHERE id=?':'INSERT INTO trajets(depart,destination) VALUES(?,?)');$q->execute($id?[$a,$b,$id]:[$a,$b]);}public function delete(int $id):void{$q=$this->db->prepare('DELETE FROM trajets WHERE id=?');$q->execute([$id]);}}

 
 
final class WeatherModel {
    public static function current(array $stations): array {
        if (!$stations || !function_exists('curl_init')) return [];
        $query=http_build_query(['latitude'=>implode(',',array_column($stations,'lat')),'longitude'=>implode(',',array_column($stations,'lon')),'current'=>'temperature_2m,relative_humidity_2m','timezone'=>'Africa/Tunis','temperature_unit'=>'celsius'],'','&',PHP_QUERY_RFC3986);
        $ch=curl_init('https://api.open-meteo.com/v1/forecast?'.$query);
        curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>4,CURLOPT_TIMEOUT=>10,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2]);
        $body=curl_exec($ch); $status=curl_getinfo($ch,CURLINFO_RESPONSE_CODE); curl_close($ch);
        if ($body===false || $status!==200) { error_log('SmartStop météo: API indisponible (HTTP '.$status.')'); return []; }
        return self::parse($body,$stations);
    }
    public static function parse(string $body,array $stations): array {
        $data=json_decode($body,true); if (!is_array($data)) return [];
        if (isset($data['current'])) $data=[$data];
        if (count($data)!==count($stations)) return [];
        $out=[]; $zone=new DateTimeZone('Africa/Tunis');
        foreach(array_values($stations) as $i=>$s){
            $c=$data[$i]['current']??[]; $t=$c['temperature_2m']??null; $h=$c['relative_humidity_2m']??null;
            if (!is_numeric($t)||!is_numeric($h)||!is_finite((float)$t)||!is_finite((float)$h)||$t < -90||$t > 65||$h < 0||$h > 100) continue;
            $raw=$c['time']??''; if (!is_string($raw)) continue;
            $date=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$raw,$zone);
            if (!$date || $date->format('Y-m-d\TH:i')!==$raw || abs(time()-$date->getTimestamp())>1800) continue;
            $out[$s['id']]=[(float)$t,(float)$h,$date->format('Y-m-d H:i:s')];
        }
        return $out;
    }
}

 
 
final class ReservationModel
{
    public const DELIVERY_RATE_PER_KG = 2.000;
    public const TOURISM_RATE_PER_STATION_MEMBER = 5.000;
    public const PRIORITY_RATE = 5.000;

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
        $this->db->exec("SET time_zone = '+01:00'");
        $this->ensureSeatTable();
    }

    private function ensureSeatTable(): void
    {
        $this->db->exec("CREATE TABLE IF NOT EXISTS reservation_speciale_places (
            place_numero TINYINT UNSIGNED NOT NULL,
            reservation_id BIGINT UNSIGNED NOT NULL,
            PRIMARY KEY (place_numero),
            KEY idx_reservation_speciale_place_reservation (reservation_id),
            CONSTRAINT fk_reservation_speciale_place_reservation
                FOREIGN KEY (reservation_id) REFERENCES reservations_speciales(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function placesOccupees(): array
    {
        $stmt = $this->db->query("SELECT p.place_numero
            FROM reservation_speciale_places p
            INNER JOIN reservations_speciales r ON r.id = p.reservation_id
            WHERE r.statut = 'confirmed'
            ORDER BY p.place_numero");
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public function stationsDisponibles(): array
    {
        $stmt = $this->db->query("SELECT id, nom, localisation FROM stations WHERE statut='operational' ORDER BY nom");
        return $stmt->fetchAll();
    }

    public function possedeAbonnementActif(int $userId): bool
    {
        $stmt = $this->db->prepare("SELECT id FROM abonnements WHERE user_id=? AND statut='active' AND debut<=NOW() AND fin>NOW() LIMIT 1");
        $stmt->execute([$userId]);
        return (bool)$stmt->fetchColumn();
    }

     
    public function creer(int $userId, array $input): array
    {
        $type = is_string($input['type_assistance'] ?? null) ? $input['type_assistance'] : '';
        if (!in_array($type, ['livraison', 'touristique', 'prioritaire'], true)) {
            throw new InvalidArgumentException('Choisissez un type d’assistance valide.');
        }

        $rawSeats = $input['places'] ?? [];
        if (!is_array($rawSeats)) {
            throw new InvalidArgumentException('Sélectionnez vos sièges dans le bus.');
        }
        $selectedSeats = [];
        foreach ($rawSeats as $rawSeat) {
            $seat = filter_var($rawSeat, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 20]]);
            if ($seat === false) {
                throw new InvalidArgumentException('La sélection des sièges est invalide.');
            }
            $selectedSeats[] = (int)$seat;
        }
        $selectedSeats = array_values(array_unique($selectedSeats));

        $this->db->beginTransaction();
        try {
             
            $userStmt = $this->db->prepare("SELECT role FROM users WHERE id=? FOR UPDATE");
            $userStmt->execute([$userId]);
            if ($userStmt->fetchColumn() !== 'user') {
                throw new InvalidArgumentException('Cette réservation est réservée aux membres utilisateurs simples.');
            }
            if ($this->possedeAbonnementActif($userId)) {
                throw new InvalidArgumentException('Cette réservation spéciale est réservée aux membres sans abonnement actif.');
            }

            $category = null;
            $departure = null;
            $destination = null;
            $weight = null;
            $members = null;
            $touristStations = null;
            $amount = 0.0;

            if ($type === 'livraison') {
                $departure = $this->positiveInt($input['station_depart_id'] ?? null, 'Choisissez une station de départ.');
                $destination = $this->positiveInt($input['station_arrivee_id'] ?? null, 'Choisissez une station de destination.');
                if ($departure === $destination) {
                    throw new InvalidArgumentException('La station de départ et la destination doivent être différentes.');
                }
                $weight = filter_var($input['poids_grammes'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100000]]);
                if ($weight === false) {
                    throw new InvalidArgumentException('Indiquez un poids compris entre 1 et 100 000 grammes.');
                }
                $this->verifierStationsOperationnelles([$departure, $destination]);
                $amount = round(($weight / 1000) * self::DELIVERY_RATE_PER_KG, 3);
            } elseif ($type === 'touristique') {
                $rawStations = $input['stations_touristiques'] ?? [];
                if (!is_array($rawStations)) {
                    throw new InvalidArgumentException('Sélectionnez au moins une station touristique.');
                }
                $stationIds = [];
                foreach ($rawStations as $rawId) {
                    $id = filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                    if ($id === false) {
                        throw new InvalidArgumentException('La sélection des stations touristiques est invalide.');
                    }
                    $stationIds[] = (int)$id;
                }
                $stationIds = array_values(array_unique($stationIds));
                if (count($stationIds) < 1) {
                    throw new InvalidArgumentException('Sélectionnez au moins une station touristique.');
                }
                if (count($stationIds) > 20) {
                    throw new InvalidArgumentException('Vous pouvez sélectionner au maximum 20 stations.');
                }
                $members = filter_var($input['nombre_membres'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 20]]);
                if ($members === false) {
                    throw new InvalidArgumentException('Indiquez un nombre de membres compris entre 1 et 20.');
                }
                $this->verifierStationsOperationnelles($stationIds);
                $touristStations = json_encode($stationIds, JSON_THROW_ON_ERROR);
                $amount = round(count($stationIds) * (int)$members * self::TOURISM_RATE_PER_STATION_MEMBER, 3);
            } else {
                $category = is_string($input['categorie_priorite'] ?? null) ? $input['categorie_priorite'] : '';
                if (!in_array($category, ['femme_enceinte', 'handicap', 'personne_agee'], true)) {
                    throw new InvalidArgumentException('Choisissez une catégorie de priorité.');
                }
                $departure = $this->positiveInt($input['station_depart_id'] ?? null, 'Choisissez une station de départ.');
                $destination = $this->positiveInt($input['station_arrivee_id'] ?? null, 'Choisissez une station de destination.');
                if ($departure === $destination) {
                    throw new InvalidArgumentException('La station de départ et la destination doivent être différentes.');
                }
                $this->verifierStationsOperationnelles([$departure, $destination]);
                $amount = self::PRIORITY_RATE;
            }

            $requiredSeats = $type === 'touristique' ? (int)$members : 1;
            if (count($selectedSeats) !== $requiredSeats) {
                throw new InvalidArgumentException($type === 'touristique'
                    ? 'Sélectionnez exactement un siège par membre de votre groupe.'
                    : 'Sélectionnez un siège disponible dans le bus.');
            }

            $sql = 'INSERT INTO reservations_speciales '
                .'(user_id,type_assistance,categorie_priorite,station_depart_id,station_arrivee_id,poids_grammes,nombre_membres,stations_touristiques,montant,statut) '
                .'VALUES (?,?,?,?,?,?,?,?,?,\'confirmed\')';
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$userId, $type, $category, $departure, $destination, $weight, $members, $touristStations, number_format($amount, 3, '.', '')]);
            $id = (int)$this->db->lastInsertId();
            $seatInsert = $this->db->prepare('INSERT INTO reservation_speciale_places (place_numero, reservation_id) VALUES (?, ?)');
            foreach ($selectedSeats as $seatNumber) {
                try {
                    $seatInsert->execute([$seatNumber, $id]);
                } catch (PDOException $seatException) {
                    if ($seatException->getCode() === '23000') {
                        throw new InvalidArgumentException('Un siège vient d’être réservé par un autre utilisateur. Actualisez la page et choisissez un siège vert.');
                    }
                    throw $seatException;
                }
            }

            $notificationMessage = 'Nouvelle réservation spéciale #' . $id . ' — ' . $type;
            $notificationStmt = $this->db->prepare(
                "INSERT IGNORE INTO notifications(type,reservation_id,destinataire,message)
                 SELECT 'reservation_speciale', ?, u.id, ?
                 FROM users u
                 WHERE u.role IN ('admin','driver') AND u.account_status='active'"
            );
            $notificationStmt->execute([$id, $notificationMessage]);
            $this->db->commit();
            return ['id' => $id, 'montant' => $amount, 'type' => $type];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function positiveInt($value, string $message): int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            throw new InvalidArgumentException($message);
        }
        return (int)$id;
    }

     
    private function verifierStationsOperationnelles(array $ids): void
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if (!$ids) {
            throw new InvalidArgumentException('Choisissez au moins une station.');
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare("SELECT id FROM stations WHERE statut='operational' AND id IN ($placeholders)");
        $stmt->execute($ids);
        if (count($stmt->fetchAll(PDO::FETCH_COLUMN)) !== count($ids)) {
            throw new InvalidArgumentException('Une station sélectionnée est indisponible. Actualisez la page et choisissez des stations opérationnelles.');
        }
    }
}

 
 
final class ReservationSpecialeModel
{
    private PDO $db;
    private ?string $usernameColumn = null;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    



    private function getUsernameColumn(): string
    {
        if ($this->usernameColumn !== null) {
            return $this->usernameColumn;
        }

        $columns = $this->db->query('SHOW COLUMNS FROM users')->fetchAll(PDO::FETCH_COLUMN, 0);
        if (in_array('username', $columns, true)) {
            return $this->usernameColumn = 'username';
        }
        if (in_array('name', $columns, true)) {
            return $this->usernameColumn = 'name';
        }

        throw new RuntimeException('La table users doit contenir une colonne username (ou name).');
    }

     
    public function liste(int $limit = 0, ?int $userId = null): array
    {
        $userColumn = $this->getUsernameColumn();
        $sql = "SELECT r.*, u.`{$userColumn}` AS username, u.email,
                       sd.nom AS station_depart_nom,
                       sa.nom AS station_arrivee_nom
                FROM reservations_speciales r
                INNER JOIN users u ON u.id = r.user_id
                LEFT JOIN stations sd ON sd.id = r.station_depart_id
                LEFT JOIN stations sa ON sa.id = r.station_arrivee_id";
        $params = [];
        if ($userId !== null) {
            $sql .= ' WHERE r.user_id = ?';
            $params[] = $userId;
        }
        $sql .= " ORDER BY FIELD(r.statut, 'confirmed', 'not_completed', 'completed', 'cancelled'),
                          r.created_at DESC, r.id DESC";
        if ($limit > 0) {
            $sql .= ' LIMIT ' . (int) $limit;
        }

        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        $rows = $statement->fetchAll();
        if (!$rows) {
            return [];
        }

        $stationNames = [];
        foreach ($this->db->query('SELECT id, nom FROM stations')->fetchAll() as $station) {
            $stationNames[(int) $station['id']] = (string) $station['nom'];
        }

        foreach ($rows as &$row) {
            $ids = json_decode((string) ($row['stations_touristiques'] ?? ''), true);
            $row['stations_touristiques_noms'] = [];
            if (is_array($ids)) {
                foreach ($ids as $id) {
                    $id = (int) $id;
                    if (isset($stationNames[$id])) {
                        $row['stations_touristiques_noms'][] = $stationNames[$id];
                    }
                }
            }
        }
        unset($row);

        return $rows;
    }

     
    public function statistiques(?int $userId = null): array
    {
        $sql = "SELECT COUNT(*) AS total,
                       COALESCE(SUM(statut = 'confirmed'), 0) AS en_attente,
                       COALESCE(SUM(statut = 'completed'), 0) AS effectuees,
                       COALESCE(SUM(statut = 'not_completed'), 0) AS non_effectuees,
                       COALESCE(SUM(statut = 'cancelled'), 0) AS annulees
                FROM reservations_speciales";
        $statement = $this->db->prepare($sql . ($userId !== null ? ' WHERE user_id = ?' : ''));
        $statement->execute($userId !== null ? [$userId] : []);
        $row = $statement->fetch() ?: [];

        return [
            'total' => (int) ($row['total'] ?? 0),
            'en_attente' => (int) ($row['en_attente'] ?? 0),
            'effectuees' => (int) ($row['effectuees'] ?? 0),
            'non_effectuees' => (int) ($row['non_effectuees'] ?? 0),
            'annulees' => (int) ($row['annulees'] ?? 0),
        ];
    }

     
    public function changerStatut(int $reservationId, string $statut): void
    {
        if ($reservationId < 1 || !in_array($statut, ['completed', 'not_completed'], true)) {
            throw new InvalidArgumentException('La mise à jour de réservation est invalide.');
        }

        $check = $this->db->prepare('SELECT id FROM reservations_speciales WHERE id = ?');
        $check->execute([$reservationId]);
        if (!$check->fetchColumn()) {
            throw new InvalidArgumentException('Cette réservation est introuvable.');
        }

        $update = $this->db->prepare("UPDATE reservations_speciales SET statut = ? WHERE id = ? AND statut <> 'cancelled'");
        $update->execute([$statut, $reservationId]);
        if ($update->rowCount() > 0) {
            $release = $this->db->prepare('DELETE FROM reservation_speciale_places WHERE reservation_id = ?');
            $release->execute([$reservationId]);
        }
        if ($update->rowCount() === 0) {
            $statusCheck = $this->db->prepare('SELECT statut FROM reservations_speciales WHERE id = ?');
            $statusCheck->execute([$reservationId]);
            if ($statusCheck->fetchColumn() === 'cancelled') {
                throw new InvalidArgumentException('Une réservation annulée ne peut pas être traitée.');
            }
        }
    }
}

 
class AbonnementModel {
 public PDO $db;
 public function __construct(){ $this->db=Database::getConnexion(); $this->db->exec("SET time_zone = '+01:00'"); }
 public function q($sql,$args=[]){$s=$this->db->prepare($sql);$s->execute($args);return $s;}
 public function plans(){return $this->q('SELECT * FROM types_abonnements ORDER BY mois')->fetchAll();}
 public function planCreate(string $nom,int $mois,float $prix): int {
  $id=(int)$this->q('SELECT COALESCE(MAX(id),0)+1 FROM types_abonnements')->fetchColumn();
  $this->q('INSERT INTO types_abonnements(id,nom,mois,prix,actif) VALUES(?,?,?,?,1)',[$id,$nom,$mois,$prix]); return $id;
 }
 public function planUpdate(int $id,string $nom,int $mois,float $prix,int $actif): void {
  $this->q('UPDATE types_abonnements SET nom=?,mois=?,prix=?,actif=? WHERE id=?',[$nom,$mois,$prix,$actif,$id]);
 }
 public function planDelete(int $id): void {
  if((int)$this->q('SELECT COUNT(*) FROM abonnements WHERE type_id=?',[$id])->fetchColumn()>0) throw new InvalidArgumentException('Cette formule est déjà utilisée. Désactivez-la au lieu de la supprimer.');
  $this->q('DELETE FROM types_abonnements WHERE id=?',[$id]);
 }
 public function cancelForUser(int $id,int $uid): void {
  
  $st=$this->q("UPDATE abonnements SET statut='cancelled' WHERE id=? AND user_id=? AND statut='active' AND fin>NOW()",[$id,$uid]);
  if($st->rowCount()!==1) throw new InvalidArgumentException('Cet abonnement ne peut plus être annulé. Vérifiez son statut et sa date de fin.');
 }
 public function reduction(int $uid,array $plan):array {
 $base=$this->personalReduction($uid,$plan); $event=$this->event(); if($event && (int)$event['reduction']>=$base[1])return ['EVT_'.$event['id'],(int)$event['reduction']];return $base; }
 public function event(){return (new ObservationModel())->active();}
 public function personalReduction(int $uid,array $plan):array {
 $role=$this->q('SELECT role FROM users WHERE id=?',[$uid])->fetchColumn();
 if($role!=='user')return [null,0];
 $last=$this->q('SELECT a.*,t.mois FROM abonnements a JOIN types_abonnements t ON t.id=a.type_id WHERE a.user_id=? ORDER BY a.id DESC LIMIT 1',[$uid])->fetch();
 if(!$last)return ['BIENVENUE',15];
 if((int)$plan['mois']===12 && (int)$last['mois']===12 && $last['statut']==='active' && $last['fin']<=date('Y-m-d H:i:s'))return ['FIDELITE',10];
 return [null,0];
 }
 public function liste($uid=null){return $this->q("SELECT a.*,u.username,p.reference,p.mode,p.date_paiement,CASE WHEN a.statut!='active' THEN a.statut WHEN a.fin<=NOW() THEN 'expired' WHEN a.debut>NOW() THEN 'pending' ELSE 'active' END AS etat FROM abonnements a JOIN users u ON u.id=a.user_id JOIN paiements p ON p.abonnement_id=a.id ".($uid===null?'':'WHERE a.user_id=? ').'ORDER BY a.id DESC',$uid===null?[]:[$uid])->fetchAll();}
 public function pointsFidelite(int $uid): int {
  
  $count=(int)$this->q("SELECT COUNT(DISTINCT a.id) FROM abonnements a INNER JOIN paiements p ON p.abonnement_id=a.id WHERE a.user_id=? AND a.statut NOT IN ('cancelled','suspended')",[$uid])->fetchColumn();
  return $count*50;
 }
}


final class ReglageStatistiquesModel {
    private PDO $db;
    public function __construct(PDO $db) { $this->db=$db; }
    public static function period(array $query): array {
        $now=new DateTimeImmutable('now',new DateTimeZone('Africa/Tunis'));
        $p=is_string($query['period']??null)?$query['period']:'24';
        $hours=['24'=>24,'48'=>48,'7'=>168,'30'=>720];
        if($p==='custom') {
            $parse=static function($v) use($now) { if(!is_string($v)) return null; $d=DateTimeImmutable::createFromFormat('!Y-m-d',$v,$now->getTimezone()); return $d && $d->format('Y-m-d')===$v?$d:null; };
            $a=$parse($query['from']??null); $b=$parse($query['to']??null);
            if($a && $b && $a<=$b && $a>=$now->modify('-90 days')->setTime(0,0) && $b<=$now) return [$p,$a,min($now,$b->setTime(23,59,59))];
            $p='24';
        }
        if(!isset($hours[$p])) $p='24';
        return [$p,$now->modify('-'.$hours[$p].' hours'),$now];
    }
    public function stations(): array { return $this->db->query('SELECT id,nom,latitude,longitude,source FROM stations ORDER BY nom')->fetchAll(PDO::FETCH_ASSOC); }
    public function recorded(int $id,DateTimeImmutable $a,DateTimeImmutable $b): array {
        $q=$this->db->prepare("SELECT COALESCE(date_reference,date_mesure) AS date,temperature,humidite,origine,commande,chauffage,climatisation FROM mesures WHERE station_id=? AND origine IN ('weather','iot') AND COALESCE(date_reference,date_mesure) BETWEEN ? AND ? ORDER BY COALESCE(date_reference,date_mesure),id");
        $q->execute([$id,$a->format('Y-m-d H:i:s'),$b->format('Y-m-d H:i:s')]); return $q->fetchAll(PDO::FETCH_ASSOC);
    }
    public function comparison(DateTimeImmutable $a,DateTimeImmutable $b): array {
        $q=$this->db->prepare("SELECT s.id,s.nom,COUNT(m.id) AS n,AVG(m.temperature) AS t,AVG(m.humidite) AS h FROM stations s LEFT JOIN mesures m ON m.station_id=s.id AND m.origine=CASE WHEN s.source='iot' THEN 'iot' ELSE 'weather' END AND COALESCE(m.date_reference,m.date_mesure) BETWEEN ? AND ? GROUP BY s.id,s.nom ORDER BY s.nom");
        $q->execute([$a->format('Y-m-d H:i:s'),$b->format('Y-m-d H:i:s')]); return $q->fetchAll(PDO::FETCH_ASSOC);
    }
    public static function parseWeather(array $json,DateTimeImmutable $a,DateTimeImmutable $b): array {
        $h=$json['hourly']??[]; $out=[];
        foreach(($h['time']??[]) as $i=>$raw) {
            if(!is_string($raw)) continue;
            $d=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$raw,$a->getTimezone());
            $t=$h['temperature_2m'][$i]??null; $u=$h['relative_humidity_2m'][$i]??null;
            if(!$d || $d->format('Y-m-d\TH:i')!==$raw || $d<$a || $d>$b || !is_numeric($t)||!is_numeric($u)||!is_finite((float)$t)||!is_finite((float)$u)||$u<0||$u>100) continue;
            $out[]=['date'=>$d->format('Y-m-d H:i:s'),'temperature'=>(float)$t,'humidite'=>(float)$u,'origine'=>'open-meteo horaire'];
        } return $out;
    }
    public static function weather(array $s,DateTimeImmutable $a,DateTimeImmutable $b): array {
        if(!function_exists('curl_init') || !is_numeric($s['latitude']??null)||!is_numeric($s['longitude']??null)) return [];
        if ($a < (new DateTimeImmutable('today',$a->getTimezone()))->modify('-7 days') && $b >= (new DateTimeImmutable('today',$a->getTimezone()))->modify('-7 days')) {
            $cut=(new DateTimeImmutable('today',$a->getTimezone()))->modify('-7 days');
            if ($a < $cut) return array_merge(self::weather($s,$a,$cut->modify('-1 second')),self::weather($s,$cut,$b));
        }
        $archive=$b < (new DateTimeImmutable('today',$a->getTimezone()))->modify('-7 days');
        $params=['latitude'=>$s['latitude'],'longitude'=>$s['longitude'],'hourly'=>'temperature_2m,relative_humidity_2m','timezone'=>'Africa/Tunis','start_date'=>$a->format('Y-m-d'),'end_date'=>$b->format('Y-m-d')];
        $key=hash('sha256',($archive?'archive':'forecast').http_build_query($params)); $cache=$_SESSION['reglage_stat_weather']??[];
        if(isset($cache[$key]) && time()-$cache[$key]['time']<300) return self::parseWeather($cache[$key]['data'],$a,$b);
        $ch=curl_init(($archive?'https://archive-api.open-meteo.com/v1/archive?':'https://api.open-meteo.com/v1/forecast?').http_build_query($params));
        curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>4,CURLOPT_TIMEOUT=>10,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2]);
        $raw=curl_exec($ch); $status=curl_getinfo($ch,CURLINFO_RESPONSE_CODE); curl_close($ch);
        $json=is_string($raw)?json_decode($raw,true):null;
        if($status!==200 || !is_array($json)||!isset($json['hourly'])) return [];
        $cache[$key]=['time'=>time(),'data'=>$json]; $_SESSION['reglage_stat_weather']=array_slice($cache,-8,null,true);
        return self::parseWeather($json,$a,$b);
    }
    public static function stats(array $rows,string $field): array {
        $v=array_values(array_map('floatval',array_column($rows,$field))); return $v?['min'=>min($v),'max'=>max($v),'avg'=>array_sum($v)/count($v)]:['min'=>null,'max'=>null,'avg'=>null];
    }
}


final class SmartStopOptionsModel
{
    private PDO $db;
    public function __construct() { $this->db = Database::getConnexion(); }
    private function query(string $sql, array $params = []): PDOStatement {
        $st = $this->db->prepare($sql); $st->execute($params); return $st;
    }
    public function preference(int $id): array {
        return $this->query('SELECT language, photo IS NOT NULL AS has_photo FROM ss_preferences WHERE user_id=?', [$id])->fetch(PDO::FETCH_ASSOC) ?: [];
    }
    public function language(int $id, string $lang): void {
        $this->query('INSERT INTO ss_preferences (user_id,language) VALUES (?,?) ON DUPLICATE KEY UPDATE language=VALUES(language)', [$id,$lang]);
    }
    public function photo(int $id): array {
        return $this->query('SELECT photo,photo_mime FROM ss_preferences WHERE user_id=?', [$id])->fetch(PDO::FETCH_ASSOC) ?: [];
    }
    public function savePhoto(int $id, ?string $bytes, ?string $mime): void {
        if ($bytes===null) {
            $this->query('UPDATE ss_preferences SET photo=NULL,photo_mime=NULL WHERE user_id=?', [$id]); return;
        }
        $this->query('INSERT INTO ss_preferences (user_id,photo,photo_mime) VALUES (?,?,?) ON DUPLICATE KEY UPDATE photo=VALUES(photo),photo_mime=VALUES(photo_mime)', [$id,$bytes,$mime]);
    }
    public function visit(string $token, ?int $uid): void {
        $now=date('Y-m-d H:i:s'); $day=date('Y-m-d');
        $this->query('INSERT INTO ss_presence (token,user_id,last_seen) VALUES (?,?,?) ON DUPLICATE KEY UPDATE user_id=VALUES(user_id),last_seen=VALUES(last_seen)', [$token,$uid,$now]);
        $this->query('INSERT IGNORE INTO ss_visites (day,token) VALUES (?,?)', [$day,$token]);
        if (random_int(1,100)===1) {
            $this->query('DELETE FROM ss_presence WHERE last_seen < ?', [date('Y-m-d H:i:s',time()-86400)]);
            $this->query('DELETE FROM ss_visites WHERE day < ?', [date('Y-m-d',strtotime('-90 days'))]);
        }
    }
    public function leave(string $token): void {
        $this->query('DELETE FROM ss_presence WHERE token=?', [$token]);
    }
    public function canReview(int $id): bool {
        return !(bool)$this->query('SELECT 1 FROM ss_avis WHERE user_id=? AND created_at>=? LIMIT 1', [$id,date('Y-m-d H:i:s',strtotime('-7 days'))])->fetchColumn();
    }
    public function review(int $id, int $score, string $comment): bool {
        $this->db->beginTransaction();
        try {
            
            $this->query('SELECT id FROM users WHERE id=? FOR UPDATE', [$id])->fetchColumn();
            if (!$this->canReview($id)) { $this->db->commit(); return false; }
            $this->query('INSERT INTO ss_avis (user_id,note,commentaire,created_at) VALUES (?,?,?,?)', [$id,$score,$comment,date('Y-m-d H:i:s')]);
            $this->db->commit(); return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }
    public function dashboard(): array {
        $active=$this->query('SELECT COUNT(*) AS sessions,COUNT(DISTINCT user_id) AS members,SUM(user_id IS NULL) AS guests FROM ss_presence WHERE last_seen>=?', [date('Y-m-d H:i:s',time()-300)])->fetch(PDO::FETCH_ASSOC);
        $visits=$this->query('SELECT COUNT(*) FROM ss_visites WHERE day=?', [date('Y-m-d')])->fetchColumn();
        $days=$this->query('SELECT day,COUNT(*) AS n FROM ss_visites WHERE day>=? GROUP BY day ORDER BY day', [date('Y-m-d',strtotime('-6 days'))])->fetchAll(PDO::FETCH_KEY_PAIR);
        $ratings=$this->query('SELECT note,COUNT(*) AS n FROM ss_avis GROUP BY note')->fetchAll(PDO::FETCH_KEY_PAIR);
        $reviews=$this->query('SELECT a.note,a.commentaire,a.created_at,u.username FROM ss_avis a JOIN users u ON u.id=a.user_id ORDER BY a.id DESC LIMIT 50')->fetchAll(PDO::FETCH_ASSOC);
        $week=(int)$this->query('SELECT COUNT(DISTINCT token) FROM ss_visites WHERE day>=?', [date('Y-m-d',strtotime('-6 days'))])->fetchColumn();
        $month=(int)$this->query('SELECT COUNT(DISTINCT token) FROM ss_visites WHERE day>=?', [date('Y-m-d',strtotime('-29 days'))])->fetchColumn();
        return compact('active','visits','days','ratings','reviews','week','month');
    }
}
