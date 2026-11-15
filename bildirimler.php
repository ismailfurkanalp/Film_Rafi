<?php
/* ==========================================================
   FİLM RAFI - BİLDİRİMLER (yalnızca üyeler)
   Okunmamış bildirimler vurgulu gösterilir. "Tümünü okundu say"
   düğmesi POST ile çalışır (veriyi değiştiren her işlem POST).
========================================================== */
$giris_zorunlu = true;
require_once 'baslat.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (csrfDogrula()) {
        bildirimleriOkunduYap($pdo, $kullanici['id']);
    }
    yonlendir('bildirimler.php');
}

$bildirim_listesi = bildirimleriGetir($pdo, $kullanici['id'], 50);
$okunmamis = okunmamisBildirimSayisi($pdo, $kullanici['id']);

$sayfa_basligi = 'Bildirimler';
include 'parcalar/ust.php';
?>

<section class="defter-baslik">
    <a href="index.php" class="geri">← Raflara dön</a>
    <h1>Bildirimler</h1>
    <p><?= $okunmamis ?> okunmamış bildirim</p>
    <?php if ($okunmamis > 0): ?>
        <form action="bildirimler.php" method="post">
            <?= csrfAlani() ?>
            <button type="submit" class="btn btn--ikincil">✓ Tümünü okundu say</button>
        </form>
    <?php endif; ?>
</section>

<?php if (count($bildirim_listesi) === 0): ?>
    <?php $bos_mesaj = 'Henüz bildirimin yok. Biri seni takip ettiğinde ya da eleştirini faydalı bulduğunda burada görünecek.'; include 'parcalar/bos_durum.php'; ?>
<?php else: ?>
    <ol class="akis kart bildirim-listesi">
        <?php foreach ($bildirim_listesi as $b): ?>
            <?php
            $yapim_adi = $b['katalog_id'] !== null ? ($katalog[$b['katalog_id']]['baslik'] ?? $b['katalog_id']) : '';
            $yapim_adresi = 'film.php?k=' . urlencode((string) $b['katalog_id']);
            ?>
            <li class="akis-oge <?= $b['okundu'] ? '' : 'okunmamis' ?>">
                <span class="avatar"><?= $b['gonderen_ad'] !== null ? guvenli(basHarfler($b['gonderen_ad'])) : '⚑' ?></span>
                <p>
                    <?php if ($b['tur'] === 'takip'): ?>
                        <a href="uye.php?u=<?= urlencode($b['gonderen_kadi']) ?>"><?= guvenli($b['gonderen_ad']) ?></a> seni takip etmeye başladı.
                    <?php elseif ($b['tur'] === 'faydali'): ?>
                        <a href="uye.php?u=<?= urlencode($b['gonderen_kadi']) ?>"><?= guvenli($b['gonderen_ad']) ?></a>,
                        <a href="<?= guvenli($yapim_adresi) ?>#yorumlar"><?= guvenli($yapim_adi) ?></a> eleştirini faydalı buldu.
                    <?php elseif ($b['tur'] === 'gizlendi'): ?>
                        <a href="<?= guvenli($yapim_adresi) ?>"><?= guvenli($yapim_adi) ?></a> için yazdığın eleştiri,
                        site kurallarına uymadığı için yönetici tarafından gizlendi.
                    <?php endif; ?>
                    <time class="akis-zaman" datetime="<?= guvenli($b['olusturma']) ?>"><?= guvenli(neZamanOnce($b['olusturma'])) ?></time>
                </p>
            </li>
        <?php endforeach; ?>
    </ol>
<?php endif; ?>

<?php include 'parcalar/alt.php'; ?>
