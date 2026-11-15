<?php
/* ==========================================================
   FİLM RAFI - DİZİ BÖLÜM TAKİBİ (yalnızca POST, yalnızca üyeler)
   islem=tek     → tek bölümü izlendi / izlenmedi yap
   islem=buraya  → ilk bölümden bu bölüme kadar hepsini izlendi yap
   islem=sezon   → bütün sezonu izlendi yap
   islem=sifirla → bu dizideki tüm işaretleri kaldır
   Bölüm işaretlenince dizi rafta yoksa "izleniyor" olarak eklenir;
   bütün bölümler bitince durum kendiliğinden "tamamlandı" olur.
========================================================== */
$giris_zorunlu = true;
require_once 'baslat.php';

$k     = trim($_POST['k'] ?? '');
$sezon = (int) ($_POST['sezon'] ?? 0);
$bolum = (int) ($_POST['bolum'] ?? 0);
$islem = $_POST['islem'] ?? '';
$geri  = 'film.php?k=' . urlencode($k) . '&sezon=' . max(1, $sezon) . '#bolumler';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrfDogrula()) {
    bildirimAyarla('hata', 'İşlem yapılamadı, lütfen tekrar deneyin.');
    yonlendir($k !== '' ? $geri : 'index.php');
}

/* 1. Yapım bir dizi mi, sezon bilgisi alınabiliyor mu? */
$film = yapimBul($k, $katalog, $tmdb_tur_raf, $sirt_renkleri);
if ($film === null || ($film['tmdb'][0] ?? '') !== 'tv') {
    bildirimAyarla('hata', 'Bölüm takibi yalnızca diziler için yapılabilir.');
    yonlendir('index.php');
}
$sezonlar = diziSezonlari((int) $film['tmdb'][1]);
if ($sezonlar === null || count($sezonlar) === 0) {
    bildirimAyarla('hata', 'Sezon bilgisi TMDB\'den alınamadı.');
    yonlendir($geri);
}

/* 2. İşaretlenecek bölümleri belirle (yalnızca gerçekten var olan bölümler) */
$isaretlenecek = [];
$izlendi = true;

if ($islem === 'tek' && isset($sezonlar[$sezon]) && $bolum >= 1 && $bolum <= $sezonlar[$sezon]['bolum_sayisi']) {
    $isaretlenecek[] = [$sezon, $bolum];
    $izlendi = ($_POST['izlendi'] ?? '1') === '1';

} elseif ($islem === 'buraya' && isset($sezonlar[$sezon])) {
    // Önceki sezonların hepsi + bu sezonun 1..bölüm arası
    foreach ($sezonlar as $no => $bilgi) {
        $son = $no < $sezon ? $bilgi['bolum_sayisi'] : ($no === $sezon ? min($bolum, $bilgi['bolum_sayisi']) : 0);
        for ($b = 1; $b <= $son; $b++) {
            $isaretlenecek[] = [$no, $b];
        }
    }

} elseif ($islem === 'sezon' && isset($sezonlar[$sezon])) {
    for ($b = 1; $b <= $sezonlar[$sezon]['bolum_sayisi']; $b++) {
        $isaretlenecek[] = [$sezon, $b];
    }

} elseif ($islem === 'sifirla') {
    $sorgu = $pdo->prepare('DELETE FROM bolum_izleme WHERE kullanici_id = ? AND katalog_id = ?');
    $sorgu->execute([$kullanici['id'], $k]);
    bildirimAyarla('basari', 'Bölüm işaretlerin sıfırlandı.');
    yonlendir($geri);
}

if (count($isaretlenecek) === 0) {
    bildirimAyarla('hata', 'Geçersiz bölüm.');
    yonlendir($geri);
}
bolumleriIsaretle($pdo, $kullanici['id'], $k, $isaretlenecek, $izlendi);

/* 3. Raf ile eşitle: dizi rafta yoksa ekle; bütün bölümler bittiyse "tamamlandı" yap */
$kayit = null;
foreach (arsivGetir($pdo, $kullanici['id']) as $eleman) {
    if ($eleman['katalog_id'] === $k) {
        $kayit = $eleman;
        break;
    }
}
$ilerleme = bolumIlerlemesi($sezonlar, izlenenBolumler($pdo, $kullanici['id'], $k));

if ($kayit === null && $izlendi) {
    if (str_starts_with($k, 'tmdb-')) {
        tmdbYapimKaydet($pdo, $k, $film);
        $katalog[$k] = $film;
    }
    kayitEkle($pdo, $kullanici['id'], $k, 'izleniyor', null, '', $katalog);
    bildirimAyarla('basari', $film['baslik'] . ' rafına "İzleniyor" olarak eklendi.');
} elseif ($kayit !== null) {
    $yeni_durum = $kayit['durum'];
    if ($ilerleme['izlenen'] === $ilerleme['toplam']) {
        $yeni_durum = 'tamamlandi';
    } elseif ($ilerleme['izlenen'] > 0 && $kayit['durum'] === 'izlenecek') {
        $yeni_durum = 'izleniyor';
    }
    if ($yeni_durum !== $kayit['durum']) {
        kayitGuncelle($pdo, $kullanici['id'], $kayit['id'], $yeni_durum, $kayit['puan'], $kayit['not']);
        bildirimAyarla('basari', $yeni_durum === 'tamamlandi'
            ? 'Tebrikler! ' . $film['baslik'] . ' bitti, durumu "Tamamlandı" oldu. Puan vermeyi unutma.'
            : $film['baslik'] . ' artık "İzleniyor".');
    }
}

yonlendir($geri);
