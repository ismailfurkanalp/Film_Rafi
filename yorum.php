<?php
/* ==========================================================
   FİLM RAFI - ELEŞTİRİ İŞLEMLERİ (yalnızca POST, yalnızca üyeler)
   islem=kaydet → eleştiri yaz / güncelle
   islem=sil    → kendi eleştirini sil
   islem=oy     → "faydalı buldum" oyunu aç / kapat
   İşlemden sonra film sayfasının eleştiriler bölümüne dönülür.
========================================================== */
$giris_zorunlu = true;
require_once 'baslat.php';

$k = trim($_POST['k'] ?? '');
$geri = 'film.php?k=' . urlencode($k) . '#yorumlar';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrfDogrula()) {
    bildirimAyarla('hata', 'İşlem yapılamadı, lütfen tekrar deneyin.');
    yonlendir($k !== '' ? $geri : 'index.php');
}

$film = yapimBul($k, $katalog, $tmdb_tur_raf, $sirt_renkleri);
if ($film === null) {
    bildirimAyarla('hata', 'Yapım bulunamadı.');
    yonlendir('index.php');
}

$islem = $_POST['islem'] ?? '';

if ($islem === 'kaydet') {
    $veri = [
        'baslik'  => trim($_POST['baslik'] ?? ''),
        'metin'   => trim($_POST['metin'] ?? ''),
        'spoiler' => isset($_POST['spoiler']),
    ];
    $hatalar = yorumDogrula($veri);

    if (count($hatalar) > 0) {
        // Yazılanlar kaybolmasın: formu oturumla geri taşı
        $_SESSION['yorum_formu'] = ['veri' => $veri, 'hatalar' => $hatalar];
        yonlendir($geri);
    }

    // TMDB'den gelen yapım ilk kez yorumlanıyorsa kataloğa kalıcı olarak geçer
    if (str_starts_with($k, 'tmdb-')) {
        tmdbYapimKaydet($pdo, $k, $film);
    }
    yorumKaydet($pdo, $kullanici['id'], $k, $veri['baslik'], $veri['metin'], $veri['spoiler']);
    bildirimAyarla('basari', 'Eleştirin yayınlandı.');

} elseif ($islem === 'sil') {
    yorumSil($pdo, $kullanici['id'], (int) ($_POST['yorum_id'] ?? 0));
    bildirimAyarla('basari', 'Eleştirin silindi.');

} elseif ($islem === 'oy') {
    yorumOyuDegistir($pdo, $kullanici['id'], (int) ($_POST['yorum_id'] ?? 0));
}

yonlendir($geri);
