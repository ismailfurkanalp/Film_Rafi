<?php
/* ==========================================================
   FİLM RAFI - KİŞİ SAYFASI (oyuncu / yönetmen)
   kisi.php?id=1158 · Bilgiler ve filmografi TMDB'den gelir.
   Üyenin rafında olan yapımlar "Rafında" diye işaretlenir.
========================================================== */
require_once 'baslat.php';

$kisi = kisiGetir((int) ($_GET['id'] ?? 0));
if ($kisi === null) {
    bildirimAyarla('hata', 'Kişi bilgisi alınamadı (TMDB anahtarı ya da bağlantı sorunu olabilir).');
    yonlendir('index.php');
}

/* Tarihi Türkçe yazar: 1940-04-25 → 25 Nisan 1940 */
$tarihYaz = function (?string $tarih) use ($ay_adlari): string {
    if ($tarih === null || $tarih === '') {
        return '';
    }
    $zaman = strtotime($tarih);
    return date('j', $zaman) . ' ' . $ay_adlari[(int) date('n', $zaman)] . ' ' . date('Y', $zaman);
};

/* Filmografideki her yapım için kart */
$kartYaz = function (array $is) use ($katalog, $arsiv, $kullanici): string {
    $anahtar = katalogAnahtariBul($katalog, $is['tur'], $is['id']);
    $alt = ($is['yil'] ?? '—') . ($is['rol'] !== '' ? ' · ' . $is['rol'] : '');
    return afisKartiOlustur('film.php?k=' . urlencode($anahtar), $is['baslik'], $is['poster'], $alt,
                            $kullanici !== null && rafaEklenmisMi($arsiv, $anahtar));
};

$sayfa_basligi = $kisi['ad'];
include 'parcalar/ust.php';
?>

<a href="index.php" class="geri">← Raflara dön</a>

<section class="kisi-ust">
    <span class="kisi-rozet" aria-hidden="true"><?= guvenli(basHarfler($kisi['ad'])) ?></span>
    <div>
        <p class="bilgi-ust"><?= guvenli($kisi['meslek']) ?></p>
        <h1 lang="en"><?= guvenli($kisi['ad']) ?></h1>
        <p class="kisi-kunye">
            <?php if ($kisi['dogum']): ?>Doğum: <?= guvenli($tarihYaz($kisi['dogum'])) ?><?php endif; ?>
            <?php if ($kisi['yer']): ?> · <?= guvenli($kisi['yer']) ?><?php endif; ?>
            <?php if ($kisi['olum']): ?><br>Ölüm: <?= guvenli($tarihYaz($kisi['olum'])) ?><?php endif; ?>
        </p>
    </div>
</section>

<?php if ($kisi['biyografi'] !== ''): ?>
    <section class="kart">
        <h2>Biyografi</h2>
        <!-- Uzun biyografi kısaltılmış gelir; <details> ile tamamı açılır -->
        <?php if (mb_strlen($kisi['biyografi'], 'UTF-8') > 600): ?>
            <p class="kisi-bio kisi-bio--kisa"><?= nl2br(guvenli(mb_substr($kisi['biyografi'], 0, 600, 'UTF-8'))) ?>…</p>
            <details class="devami">
                <summary>Devamını oku</summary>
                <p class="kisi-bio"><?= nl2br(guvenli($kisi['biyografi'])) ?></p>
            </details>
        <?php else: ?>
            <p class="kisi-bio"><?= nl2br(guvenli($kisi['biyografi'])) ?></p>
        <?php endif; ?>
    </section>
<?php endif; ?>

<?php if (count($kisi['bilinen']) > 0): ?>
    <section class="kart">
        <h2>En bilinen işleri</h2>
        <div class="tmdb-sonuclar">
            <?php foreach ($kisi['bilinen'] as $is): ?><?= $kartYaz($is) ?><?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<?php if (count($kisi['yonetmenlik']) > 0): ?>
    <section class="kart">
        <h2>Yönettikleri <small>(<?= count($kisi['yonetmenlik']) ?>)</small></h2>
        <div class="tmdb-sonuclar">
            <?php foreach ($kisi['yonetmenlik'] as $is): ?><?= $kartYaz($is) ?><?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<?php if (count($kisi['oyunculuk']) > 0): ?>
    <section class="kart">
        <h2>Oynadıkları <small>(yeniden eskiye)</small></h2>
        <div class="tmdb-sonuclar">
            <?php foreach ($kisi['oyunculuk'] as $is): ?><?= $kartYaz($is) ?><?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<?php include 'parcalar/alt.php'; ?>
