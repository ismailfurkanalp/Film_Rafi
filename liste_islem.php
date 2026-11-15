<?php
/* ==========================================================
   FİLM RAFI - LİSTE İŞLEMLERİ (yalnızca POST, yalnızca üyeler)
   islem=olustur → yeni liste
   islem=sil     → listeyi sil
   islem=ekle    → yapımı listeye ekle
   islem=cikar   → yapımı listeden çıkar
   Her işlemde listenin bu üyeye ait olduğu kontrol edilir.
========================================================== */
$giris_zorunlu = true;
require_once 'baslat.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrfDogrula()) {
    bildirimAyarla('hata', 'İşlem yapılamadı, lütfen tekrar deneyin.');
    yonlendir('listeler.php');
}

$islem    = $_POST['islem'] ?? '';
$liste_id = (int) ($_POST['liste_id'] ?? 0);
$k        = trim($_POST['k'] ?? '');

/* Yeni liste */
if ($islem === 'olustur') {
    $veri = ['ad' => trim($_POST['ad'] ?? ''), 'aciklama' => trim($_POST['aciklama'] ?? '')];
    $hatalar = listeDogrula($veri);
    if (count($hatalar) > 0) {
        bildirimAyarla('hata', implode(' ', $hatalar));
        yonlendir('listeler.php');
    }
    $yeni_id = listeOlustur($pdo, $kullanici['id'], $veri['ad'], $veri['aciklama']);
    bildirimAyarla('basari', '"' . $veri['ad'] . '" listesi oluşturuldu.');
    yonlendir('liste.php?id=' . $yeni_id);
}

/* Diğer işlemler mevcut bir liste üzerinde: önce sahiplik kontrolü */
if (!listeSahibiMi($pdo, $kullanici['id'], $liste_id)) {
    bildirimAyarla('hata', 'Bu liste sana ait değil ya da bulunamadı.');
    yonlendir('listeler.php');
}

if ($islem === 'sil') {
    listeSil($pdo, $kullanici['id'], $liste_id);
    bildirimAyarla('basari', 'Liste silindi.');
    yonlendir('listeler.php');
}

if ($islem === 'ekle') {
    $film = yapimBul($k, $katalog, $tmdb_tur_raf, $sirt_renkleri);
    if ($film === null) {
        bildirimAyarla('hata', 'Yapım bulunamadı.');
        yonlendir('listeler.php');
    }
    if (str_starts_with($k, 'tmdb-')) {
        tmdbYapimKaydet($pdo, $k, $film);   // listede adı ve afişi görünebilsin
    }
    $eklendi = listeyeEkle($pdo, $liste_id, $k);
    bildirimAyarla($eklendi ? 'basari' : 'hata',
        $eklendi ? '"' . $film['baslik'] . '" listeye eklendi.' : '"' . $film['baslik'] . '" zaten bu listede.');
    yonlendir('film.php?k=' . urlencode($k));
}

if ($islem === 'cikar') {
    listedenCikar($pdo, $liste_id, $k);
    bildirimAyarla('basari', 'Yapım listeden çıkarıldı.');
    yonlendir('liste.php?id=' . $liste_id);
}

yonlendir('listeler.php');
