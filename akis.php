<?php
/* ==========================================================
   FİLM RAFI - TAKİP AKIŞI (yalnızca üyeler)
   Takip edilen üyelerin son puanları, eleştirileri ve liste eklemeleri.
========================================================== */
$giris_zorunlu = true;
require_once 'baslat.php';

$akis = akisGetir($pdo, $kullanici['id'], 40);
$sayilar = takipSayilari($pdo, $kullanici['id']);

$sayfa_basligi = 'Takip Akışı';
include 'parcalar/ust.php';
?>

<section class="defter-baslik">
    <a href="index.php" class="geri">← Raflara dön</a>
    <h1>Takip Akışı</h1>
    <p><?= $sayilar['takip'] ?> üyeyi takip ediyorsun · <?= $sayilar['takipci'] ?> takipçin var · <a href="uyeler.php">Üyeleri keşfet →</a></p>
</section>

<?php if ($sayilar['takip'] === 0): ?>
    <?php $bos_mesaj = 'Henüz kimseyi takip etmiyorsun. Zevkine en yakın üyeleri bulup takip et.'; $bos_link = ['uyeler.php', 'Üyeleri keşfet']; include 'parcalar/bos_durum.php'; ?>
<?php elseif (count($akis) === 0): ?>
    <?php $bos_mesaj = 'Takip ettiklerin henüz bir şey yapmadı. Biraz sonra tekrar bak.'; include 'parcalar/bos_durum.php'; ?>
<?php else: ?>
    <ol class="akis kart">
        <?php foreach ($akis as $oge): ?>
            <?php include 'parcalar/akis_ogesi.php'; ?>
        <?php endforeach; ?>
    </ol>
<?php endif; ?>

<?php include 'parcalar/alt.php'; ?>
