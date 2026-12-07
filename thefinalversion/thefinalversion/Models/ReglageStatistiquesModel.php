<?php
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
