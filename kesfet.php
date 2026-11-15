<?php
/* ==========================================================
   FİLM RAFI - KEŞFET
   TMDB'nin güncel listeleri: haftanın popülerleri, Türkiye'de
   vizyondakiler ve yakında gelecekler. Kartlar film sayfasına gider.
========================================================== */
require_once 'baslat.php';

$raflar = [
    'populer' => ['Bu haftanın en popülerleri', 'Dünyada bu hafta en çok konuşulan film ve diziler'],
    'vizyon'  => ['Şu an vizyonda', 'Türkiye\'de sinemalarda gösterimde olan filmler'],
    'yakinda' => ['Yakında', 'Türkiye\'de vizyona girecek filmler'],
];

$sayfa_basligi = 'Keşfet';
include 'parcalar/ust.php';
?>

<section class="defter-baslik">
    <a href="index.php" class="geri">← Raflara dön</a>
    <h1>Keşfet</h1>
    <p>Yeni çıkan ve en çok konuşulan yapımlar. Beğendiğini aç, rafına ya da listene ekle.</p>
</section>

<?php foreach ($raflar as $tur => [$baslik, $aciklama]): ?>
    <?php $liste = kesfetListesi($tur); ?>
    <section class="kart">
        <div class="kart-ust">
            <h2><?= guvenli($baslik) ?></h2>
            <small class="bos-not"><?= guvenli($aciklama) ?></small>
        </div>
        <?php if (count($liste) === 0): ?>
            <p class="bos-not">Liste şu an alınamadı (TMDB bağlantısı yok ya da API anahtarı tanımlı değil).</p>
        <?php else: ?>
            <div class="tmdb-sonuclar">
                <?php foreach ($liste as $y): ?>
                    <?php $anahtar = katalogAnahtariBul($katalog, $y['tur'], $y['id']); ?>
                    <?= afisKartiOlustur('film.php?k=' . urlencode($anahtar), $y['baslik'], $y['poster'],
                            $y['tip'] . ($y['yil'] ? ' · ' . $y['yil'] : '') . ($y['tmdb_puan'] ? ' · ★ ' . puanYaz($y['tmdb_puan']) : ''),
                            $kullanici !== null && rafaEklenmisMi($arsiv, $anahtar)) ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
<?php endforeach; ?>

<?php include 'parcalar/alt.php'; ?>
