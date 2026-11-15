<?php
/* Takip akışındaki tek bir hareket (akış sayfası ve ana sayfa özeti ortak kullanır).
   Çağıran: $oge (akisGetir() sonucundan bir eleman), $katalog */
$oge_film  = $katalog[$oge['katalog_id']] ?? null;
$oge_ad    = $oge_film['baslik'] ?? $oge['baslik'] ?? $oge['katalog_id'];
$oge_adres = 'film.php?k=' . urlencode($oge['katalog_id']);
?>
<li class="akis-oge akis-oge--<?= guvenli($oge['tur']) ?>">
    <span class="avatar"><?= guvenli(basHarfler($oge['ad'])) ?></span>
    <p>
        <a href="uye.php?u=<?= urlencode($oge['kullanici_adi']) ?>" class="akis-kim"><?= guvenli($oge['ad']) ?></a>
        <?php if ($oge['tur'] === 'raf'): ?>
            <a href="<?= guvenli($oge_adres) ?>"><?= guvenli($oge_ad) ?></a>
            <?php if ($oge['durum'] === 'tamamlandi'): ?>
                yapımını izledi<?php if ($oge['puan'] !== null): ?> ve <b class="akis-puan">★ <?= (int) $oge['puan'] ?></b> verdi<?php endif; ?>
            <?php elseif ($oge['durum'] === 'izleniyor'): ?>
                yapımını izlemeye başladı
            <?php else: ?>
                yapımını izleneceklerine ekledi
            <?php endif; ?>
        <?php elseif ($oge['tur'] === 'yorum'): ?>
            <a href="<?= guvenli($oge_adres) ?>#yorumlar"><?= guvenli($oge_ad) ?></a> için eleştiri yazdı:
            <q><?= guvenli($oge['yorum_baslik']) ?></q><?= $oge['spoiler'] ? ' <small>⚠ spoiler</small>' : '' ?>
        <?php else: ?>
            <a href="<?= guvenli($oge_adres) ?>"><?= guvenli($oge_ad) ?></a> yapımını
            <a href="liste.php?id=<?= (int) $oge['liste_id'] ?>"><?= guvenli($oge['liste_ad']) ?></a> listesine ekledi
        <?php endif; ?>
        <time class="akis-zaman" datetime="<?= guvenli($oge['tarih']) ?>"><?= guvenli(neZamanOnce($oge['tarih'])) ?></time>
    </p>
</li>
