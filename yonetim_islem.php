<?php
/* ==========================================================
   FİLM RAFI - YÖNETİM İŞLEMLERİ (yalnızca POST, yalnızca yöneticiler)
   islem=gizle | goster | yorum_sil | uye_sil
   Yöneticiler ve demo hesabı silinemez.
========================================================== */
$giris_zorunlu = true;
require_once 'baslat.php';
yoneticiGerekli($kullanici);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrfDogrula()) {
    bildirimAyarla('hata', 'İşlem yapılamadı, lütfen tekrar deneyin.');
    yonlendir('yonetim.php');
}

$islem = $_POST['islem'] ?? '';
$id    = (int) ($_POST['id'] ?? 0);

if ($islem === 'gizle' || $islem === 'goster') {
    yorumGizlilikDegistir($pdo, $id, $islem === 'gizle');
    bildirimAyarla('basari', $islem === 'gizle' ? 'Eleştiri gizlendi, yazarına bildirim gitti.' : 'Eleştiri yeniden görünür.');

} elseif ($islem === 'yorum_sil') {
    yorumuYoneticiSilsin($pdo, $id);
    bildirimAyarla('basari', 'Eleştiri silindi.');

} elseif ($islem === 'uye_sil') {
    $hedef = kullaniciBulId($pdo, $id);
    if ($hedef === null || yoneticiMi($hedef) || $hedef['kullanici_adi'] === DEMO_KULLANICI) {
        bildirimAyarla('hata', 'Bu üye silinemez.');
    } else {
        uyeSil($pdo, $id);
        bildirimAyarla('basari', $hedef['ad'] . ' ve tüm verileri silindi.');
    }
}

yonlendir('yonetim.php');
