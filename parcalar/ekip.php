<?php
/* Oyuncu ve yönetmen bölümü (kapak penceresi ve film sayfası ortak kullanır).
   Çağıran sayfa $ekip değişkenini tmdbEkipGetir() ile hazırlar.
   $ekip_sadece_oyuncular = true ise yalnızca oyuncu listesi basılır
   (film sayfası yönetmeni ve süreyi kutunun arka yüzünde zaten gösterir). */
$sadece_oyuncular = $ekip_sadece_oyuncular ?? false;
if ($ekip['durum'] !== 'tamam') {
    return;   // TMDB'ye ulaşılamadıysa bölüm hiç gösterilmez
}
?>
<?php if (!$sadece_oyuncular): ?>
<p class="ekip-ozet">
    <?php if (count($ekip['yonetmenler']) > 0): ?>
        <span><b><?= $ekip['yonetmen_etiket'] ?>:</b>
            <?php $ilk = true; foreach ($ekip['yonetmenler'] as $kisi_id => $kisi_ad): ?>
                <?= $ilk ? '' : ', ' ?><a href="kisi.php?id=<?= (int) $kisi_id ?>"><?= guvenli($kisi_ad) ?></a>
            <?php $ilk = false; endforeach; ?>
        </span>
    <?php endif; ?>
    <?php if ($ekip['sure'] !== null): ?>
        <span><?= $ekip['sure'] ?> dk<?= $ekip['sezon'] ? ' · ' . $ekip['sezon'] . ' sezon' : '' ?></span>
    <?php endif; ?>
</p>
<?php endif; ?>
<?php if (count($ekip['oyuncular']) > 0): ?>
    <?php if (!$sadece_oyuncular): ?><h3>Oyuncular</h3><?php endif; ?>
    <ul class="oyuncular">
        <?php foreach ($ekip['oyuncular'] as $oyuncu): ?>
            <li>
                <a href="kisi.php?id=<?= (int) $oyuncu['id'] ?>" class="oyuncu-link">
                    <?php if ($oyuncu['foto'] !== null): ?>
                        <img src="<?= guvenli($oyuncu['foto']) ?>" alt="" loading="lazy">
                    <?php else: ?>
                        <span class="oyuncu-bos"><?= guvenli(mb_substr($oyuncu['ad'], 0, 1, 'UTF-8')) ?></span>
                    <?php endif; ?>
                    <strong><?= guvenli($oyuncu['ad']) ?></strong>
                </a>
                <small><?= guvenli($oyuncu['karakter']) ?></small>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
