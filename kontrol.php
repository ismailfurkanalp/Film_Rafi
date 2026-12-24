<?php
/* ==========================================================
   FİLM RAFI - KURULUM KONTROLÜ
   localhost/Film_Rafi/kontrol.php · Sitenin çalışması için gerekenleri
   tek tek dener ve sonucu gösterir. Veritabanı çalışmasa bile açılır
   (baslat.php'yi kullanmaz). Hiçbir veriyi değiştirmez.
========================================================== */
if (PHP_VERSION_ID < 80000 || !extension_loaded('pdo_mysql')) {
    $sorun = PHP_VERSION_ID < 80000 ? 'php' : 'pdo';
    include __DIR__ . '/parcalar/ortam_hatasi.php';
    exit;
}
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/data.php';
require_once __DIR__ . '/baglanti.php';

/* Her kontrol: [başlık, durum (tamam | uyari | hata), açıklama] */
$kontroller = [];

$kontroller[] = ['PHP sürümü', 'tamam', 'PHP ' . PHP_VERSION . ' (en az 8.0 gerekli)'];
$kontroller[] = ['MySQL eklentisi (pdo_mysql)', 'tamam', 'Etkin'];
$kontroller[] = ['İnternet istekleri (cURL)', function_exists('curl_init') ? 'tamam' : 'uyari',
    function_exists('curl_init') ? 'Etkin' : 'cURL kapalı; TMDB için yedek yöntem (file_get_contents) kullanılacak.'];

/* Veritabanı */
try {
    $pdo = veritabani();
    $tablo_sayisi = count($pdo->query('SHOW TABLES')->fetchAll());
    $uye_sayisi   = (int) $pdo->query('SELECT COUNT(*) FROM kullanicilar')->fetchColumn();
    $kontroller[] = ['MySQL bağlantısı', 'tamam',
        VT_SUNUCU . ':' . VT_PORT . ' · veritabanı "' . VT_ADI . '" · ' . $tablo_sayisi . ' tablo · ' . $uye_sayisi . ' üye'
        . ($uye_sayisi === 0 ? ' (ana sayfa ilk açıldığında demo hesabı oluşturulur)' : '')];
} catch (PDOException $e) {
    $kontroller[] = ['MySQL bağlantısı', 'hata',
        'Bağlanılamadı: XAMPP Control Panel\'den MySQL\'i başlatın. Parola/port farklıysa ayarlar.php içinde VT_PAROLA / VT_PORT tanımlayın. (' . $e->getMessage() . ')'];
}

/* TMDB */
if (TMDB_API_ANAHTARI === '') {
    $kontroller[] = ['TMDB API anahtarı', 'uyari',
        'Tanımlı değil. Site çalışır ama oyuncular, arama, keşfet, bölüm takibi ve izleme platformları görünmez. ayarlar.ornek.php dosyasını ayarlar.php olarak kopyalayıp anahtarı yazın.'];
} else {
    $hata = null;
    $cevap = tmdbIstek('configuration', $hata);
    $kontroller[] = ['TMDB API anahtarı', $cevap !== null ? 'tamam' : 'hata',
        $cevap !== null ? 'Tanımlı ve TMDB\'ye ulaşılıyor' : 'Tanımlı ama TMDB\'ye ulaşılamadı: ' . ($hata ?? 'bilinmeyen hata') . ' (internet bağlantısını ya da anahtarı kontrol edin)'];
}

/* Yöneticiler */
$kontroller[] = ['Yönetici hesabı', count(YONETICILER) > 0 ? 'tamam' : 'uyari',
    count(YONETICILER) > 0 ? 'Tanımlı: ' . implode(', ', YONETICILER) : 'Tanımlı değil; yönetim sayfası kimseye açılmaz (ayarlar.php → YONETICILER).'];

/* Yerel kapak resimleri (isteğe bağlı) */
$kapak_sayisi = count(glob(__DIR__ . '/assets/kapaklar/*.{jpg,jpeg,png,webp}', GLOB_BRACE) ?: []);
$kontroller[] = ['Yerel kapak resimleri', $kapak_sayisi > 0 ? 'tamam' : 'uyari',
    $kapak_sayisi > 0 ? $kapak_sayisi . ' resim' : 'Yok; afişler TMDB\'den internet üzerinden yüklenir.'];

$hata_var = count(array_filter($kontroller, fn($k) => $k[1] === 'hata')) > 0;
$simgeler = ['tamam' => '✓', 'uyari' => '!', 'hata' => '✗'];
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kurulum kontrolü · Film Rafı</title>
    <link rel="icon" href="assets/img/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<main class="sayfa">
    <section class="uye-karti kontrol-karti">
        <p class="uye-karti-ust">FİLM RAFI · KURULUM KONTROLÜ</p>
        <h1><?= $hata_var ? 'Düzeltilmesi gereken bir sorun var' : 'Her şey hazır' ?></h1>
        <ul class="kontrol-listesi">
            <?php foreach ($kontroller as [$baslik, $durum, $aciklama]): ?>
                <li class="kontrol--<?= $durum ?>">
                    <span class="kontrol-simge" aria-hidden="true"><?= $simgeler[$durum] ?></span>
                    <div><strong><?= guvenli($baslik) ?></strong><small><?= guvenli($aciklama) ?></small></div>
                </li>
            <?php endforeach; ?>
        </ul>
        <p><a class="btn btn--ana" href="index.php">Siteye git →</a></p>
    </section>
</main>
</body>
</html>
