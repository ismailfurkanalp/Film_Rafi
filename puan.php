<?php
/* ==========================================================
   FİLM RAFI - HIZLI OY (yalnızca POST, yalnızca üyeler)
   Film sayfasındaki yıldızlardan gelir: puan=1..10 ya da puan=sil.
   Yapım rafta değilse "Tamamlandı" olarak puanıyla rafa eklenir.
========================================================== */
$giris_zorunlu = true;
require_once 'baslat.php';

$k = trim($_POST['k'] ?? '');
$geri = 'film.php?k=' . urlencode($k) . '#oy-ver';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrfDogrula()) {
    bildirimAyarla('hata', 'Oy kaydedilemedi, lütfen tekrar deneyin.');
    yonlendir($k !== '' ? $geri : 'index.php');
}

$film = yapimBul($k, $katalog, $tmdb_tur_raf, $sirt_renkleri);
if ($film === null) {
    bildirimAyarla('hata', 'Yapım bulunamadı.');
    yonlendir('index.php');
}

/* Puanı doğrula: 1-10 arası tam sayı ya da "sil" */
$gelen = $_POST['puan'] ?? '';
if ($gelen === 'sil') {
    $puan = null;
} elseif (ctype_digit($gelen) && (int) $gelen >= 1 && (int) $gelen <= 10) {
    $puan = (int) $gelen;
} else {
    bildirimAyarla('hata', 'Puan 1 ile 10 arasında olmalı.');
    yonlendir($geri);
}

// TMDB'den gelen yapım ilk kez rafa giriyorsa kataloğa kalıcı olarak kaydedilir
if (str_starts_with($k, 'tmdb-') && $puan !== null) {
    tmdbYapimKaydet($pdo, $k, $film);
    $katalog[$k] = $film;
}

$sonuc = hizliOyVer($pdo, $kullanici['id'], $k, $puan, $katalog);
$mesajlar = [
    'eklendi'     => $film['baslik'] . ' için ★ ' . $puan . ' verdin. Rafına "Tamamlandı" olarak eklendi.',
    'guncellendi' => $film['baslik'] . ' için oyun ★ ' . $puan . ' olarak kaydedildi.',
    'geri_alindi' => 'Oyun geri alındı.',
    'yok'         => 'Geri alınacak bir oyun yok.',
];
bildirimAyarla($sonuc === 'yok' ? 'hata' : 'basari', $mesajlar[$sonuc]);
yonlendir($geri);
