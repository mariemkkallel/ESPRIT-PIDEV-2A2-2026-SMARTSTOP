<?php
require_once __DIR__.'/../Models/ReglageStatistiquesModel.php';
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
