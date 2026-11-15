<?php
/* ==========================================================
   FİLM RAFI - EN İYİ 50 (IMDb Top 250 benzeri)
   Üyelerin verdiği puanlardan, IMDb'nin ağırlıklı puan formülüyle
   sıralanır (bkz. functions.php → agirlikliPuan()).
========================================================== */
require_once 'baslat.php';

const EN_IYI_ADET = 50;
const GUVEN_ESIGI = 3;   // m: bir yapımın puanı kendi ortalamasına bu kadar oydan sonra yaklaşır

$sonuc = enIyilerListesi($pdo, $katalog, EN_IYI_ADET, GUVEN_ESIGI);
$liste = $sonuc['liste'];

$sayfa_basligi = 'En İyi 50';
include 'parcalar/ust.php';
?>

<section class="defter-baslik">
    <a href="index.php" class="geri">← Raflara dön</a>
    <h1>Film Rafı En İyi 50</h1>
    <p>Film Rafı üyelerinin puanlarıyla oluşur. Az oy alan yapımlar genel ortalamaya (★ <?= puanYaz($sonuc['genel_ortalama']) ?>) doğru çekilir; böylece tek kişinin verdiği 10 puan listeyi ele geçiremez.</p>
</section>

<details class="kart formul">
    <summary>Sıralama nasıl hesaplanıyor?</summary>
    <p><code>Ağırlıklı puan = (v ÷ (v + m)) × R + (m ÷ (v + m)) × C</code></p>
    <ul>
        <li><b>R</b>: yapımın üyelerden aldığı ortalama puan</li>
        <li><b>v</b>: yapımın aldığı oy sayısı</li>
        <li><b>m</b>: güven eşiği (<?= GUVEN_ESIGI ?> oy)</li>
        <li><b>C</b>: tüm puanların ortalaması (★ <?= puanYaz($sonuc['genel_ortalama']) ?>)</li>
    </ul>
    <p>IMDb, Top 250 listesinde aynı formülü kullanır.</p>
</details>

<?php if (count($liste) === 0): ?>
    <?php $bos_mesaj = 'Henüz puan verilmiş yapım yok. İlk puanları verdikçe liste dolacak.'; include 'parcalar/bos_durum.php'; ?>
<?php else: ?>
    <ol class="enler">
        <?php foreach ($liste as $sira => $satir): ?>
            <li>
                <span class="enler-sira"><?= $sira + 1 ?></span>
                <a href="film.php?k=<?= urlencode($satir['katalog_id']) ?>" class="liste-afis"><?= kapakOlustur($satir['katalog_id'], $satir['film']) ?></a>
                <div class="enler-bilgi">
                    <a href="film.php?k=<?= urlencode($satir['katalog_id']) ?>" class="liste-ad"><?= guvenli($satir['film']['baslik']) ?></a>
                    <small><?= guvenli($satir['film']['yil']) ?> · <?= guvenli($satir['film']['kategori']) ?></small>
                </div>
                <div class="enler-puan">
                    <strong>★ <?= puanYaz($satir['agirlikli']) ?></strong>
                    <small>ort. <?= puanYaz($satir['ortalama']) ?> · <?= $satir['oy'] ?> oy</small>
                </div>
            </li>
        <?php endforeach; ?>
    </ol>
<?php endif; ?>

<?php include 'parcalar/alt.php'; ?>
