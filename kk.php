<?php require __DIR__.'/admin_layout.php';admin_head('🏠 Data KK','kk.php');include __DIR__.'/kk_crud.php';
$rows=$pdo->query("SELECT k.*,COUNT(a.id) anggota FROM kk k LEFT JOIN anggota_kk a ON a.no_kk=k.no_kk GROUP BY k.no_kk ORDER BY CAST(k.rt AS UNSIGNED),CAST(k.rw AS UNSIGNED),k.no_kk ASC")->fetchAll(PDO::FETCH_ASSOC);
admin_foot();
