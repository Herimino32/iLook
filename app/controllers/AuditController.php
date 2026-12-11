<?php
namespace app\controllers;

use app\utils\Acces;
use Flight;
use PDO;

class AuditController
{
    public function index(): void
    {
        if (!Acces::aRole('administrateur')) { Acces::refuser(); return; }
        $page=max(1,(int)($_GET['page']??1)); $parPage=25; $where=[]; $params=[];
        $action=trim((string)($_GET['action']??'')); $user=filter_var($_GET['utilisateur_id']??'',FILTER_VALIDATE_INT); $dateDebut=trim((string)($_GET['du']??'')); $dateFin=trim((string)($_GET['au']??''));
        if ($action!=='') { $where[]='a.action=:action'; $params['action']=$action; }
        if ($user!==false && $user!==null && $user>0) { $where[]='a.utilisateur_id=:uid'; $params['uid']=$user; }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/',$dateDebut)) { $where[]='date(a.created_at)>=date(:du)'; $params['du']=$dateDebut; }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/',$dateFin)) { $where[]='date(a.created_at)<=date(:au)'; $params['au']=$dateFin; }
        $sqlWhere=$where?' WHERE '.implode(' AND ',$where):''; $db=Flight::db();
        $count=$db->prepare('SELECT COUNT(*) FROM audit_logs a'.$sqlWhere); $count->execute($params); $total=(int)$count->fetchColumn();
        $sql='SELECT a.*,u.nom AS utilisateur_nom,u.email AS utilisateur_email FROM audit_logs a LEFT JOIN utilisateurs u ON u.id=a.utilisateur_id'.$sqlWhere.' ORDER BY a.id DESC LIMIT :limite OFFSET :offset';
        $q=$db->prepare($sql); foreach($params as $k=>$v) $q->bindValue(':'.$k,$v); $q->bindValue(':limite',$parPage,PDO::PARAM_INT); $q->bindValue(':offset',($page-1)*$parPage,PDO::PARAM_INT); $q->execute();
        $actions=$db->query('SELECT DISTINCT action FROM audit_logs ORDER BY action')->fetchAll(PDO::FETCH_COLUMN);
        $contenu=Flight::view()->fetch('admin/journal',['journaux'=>$q->fetchAll(PDO::FETCH_ASSOC),'actions'=>$actions,'page'=>$page,'pages'=>max(1,(int)ceil($total/$parPage)),'filtres'=>['action'=>$action,'utilisateur_id'=>$user?:'','du'=>$dateDebut,'au'=>$dateFin]]);
        Flight::render('layout',['titre'=>'Journal des actions sensibles','contenu'=>$contenu]);
    }
}
