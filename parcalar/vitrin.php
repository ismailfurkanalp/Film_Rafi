<?php
/* ==========================================================
   ANA SAYFA VİTRİNİ (index.php, filtre yokken çağırır)
   1. Öne çıkanlar: tüplü televizyonda "yayın"; kanal düğmeleri slayt değiştirir
      (scroll-snap + #bağlantı, JavaScript yok)
   2. Kaldığın yerden devam et (üyeler) ve 3. Şu an vizyonda:
      ahşap raf üstünde VHS kutuları
   4. Film Rafı En İyi 10: duvara iğnelenmiş kâğıt liste
   Gereken değişkenler index.php'de hazırlanır:
   $one_cikanlar, $devam_et, $vizyondakiler, $en_iyi_10
========================================================== */
?>
<?php if (count($one_cikanlar) > 0): ?>
<!-- ================= ÖNE ÇIKANLAR: TÜPLÜ TELEVİZYONDA YAYIN =================
     Her slayt bir "kanal": solda antenli tüplü TV (ekranda sahne görseli,
     tarama çizgileri, kanal numarası), sağda TV rehberi kartı.
     Kanal düğmeleri #bağlantı ile diğer slayta geçer (scroll-snap, JavaScript yok). -->
<section class="vitrin" aria-label="Öne çıkanlar">
    <div class="vitrin-ic">
        <?php $kanal_sayisi = count($one_cikanlar); ?>
        <?php foreach ($one_cikanlar as $i => $y): ?>
            <?php
            $anahtar = katalogAnahtariBul($katalog, $y['tur'], $y['id']);
            $onceki  = ($i - 1 + $kanal_sayisi) % $kanal_sayisi + 1;
            $sonraki = ($i + 1) % $kanal_sayisi + 1;
            ?>
            <article class="vitrin-slayt" id="one-cikan-<?= $i + 1 ?>">
                <!-- Antenli tüplü TV -->
                <div class="vitrin-tv" aria-hidden="true">
                    <span class="vitrin-anten"></span>
                    <div class="vitrin-tv-kasa">
                        <div class="vitrin-ekran" style="--arka: url('<?= guvenli($y['arka']) ?>')">
                            <span class="vitrin-osd vitrin-osd--kanal">CH <?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
                            <span class="vitrin-osd vitrin-osd--play">▶ PLAY</span>
                        </div>
                        <div class="vitrin-tv-yan">
                            <span class="vitrin-dugme"></span>
                            <span class="vitrin-dugme"></span>
                            <span class="vitrin-hoparlor"></span>
                        </div>
                    </div>
                    <span class="vitrin-ayak"></span>
                </div>

                <!-- TV rehberi kartı -->
                <div class="vitrin-yazi">
                    <p class="vitrin-ust">Şu an yayında · Kanal <?= $i + 1 ?></p>
                    <h2 lang="<?= guvenli($y['dil'] ?? 'en') ?>"><?= guvenli($y['baslik']) ?></h2>
                    <p class="vitrin-kunye">
                        <?= guvenli($y['tip']) ?><?= $y['yil'] ? ' · ' . $y['yil'] : '' ?>
                        <?php if ($y['tmdb_puan']): ?><span class="vitrin-puan">★ <?= puanYaz($y['tmdb_puan']) ?></span><?php endif; ?>
                    </p>
                    <?php if ($y['ozet'] !== ''): ?>
                        <p class="vitrin-ozet"><?= guvenli(mb_strimwidth($y['ozet'], 0, 200, '…', 'UTF-8')) ?></p>
                    <?php endif; ?>
                    <div class="vitrin-eylemler">
                        <a class="btn btn--ana" href="izle.php?k=<?= urlencode($anahtar) ?>" data-ses="kaset">▶ Fragmanı izle</a>
                        <a class="btn btn--ikincil" href="film.php?k=<?= urlencode($anahtar) ?>">Film sayfası</a>
                    </div>
                    <nav class="vitrin-kanal" aria-label="Kanal değiştir">
                        <a href="#one-cikan-<?= $onceki ?>" data-ses="kanal" aria-label="Önceki kanal">◂</a>
                        <span>KANAL <?= $i + 1 ?>/<?= $kanal_sayisi ?></span>
                        <a href="#one-cikan-<?= $sonraki ?>" data-ses="kanal" aria-label="Sonraki kanal">▸</a>
                    </nav>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<?php if (count($devam_et) > 0): ?>
<section class="serit serit--raf" aria-labelledby="serit-devam">
    <div class="serit-ust">
        <h2 id="serit-devam" class="raf-etiket">Kaldığın yerden devam et</h2>
        <a href="index.php?durum=izleniyor">Tümü →</a>
    </div>
    <div class="serit-ic">
        <?php foreach ($devam_et as $oge): ?>
            <a class="tmdb-sonuc afis-karti devam-karti" href="<?= guvenli($oge['adres']) ?>">
                <?php if ($oge['poster'] !== null): ?><img src="<?= guvenli($oge['poster']) ?>" alt="" loading="lazy"><?php else: ?><span class="tmdb-afis-yok">VHS</span><?php endif; ?>
                <?php if ($oge['yuzde'] !== null): ?>
                    <span class="devam-cubuk"><span style="width: <?= $oge['yuzde'] ?>%"></span></span>
                <?php endif; ?>
                <strong><?= guvenli($oge['baslik']) ?></strong>
                <small><?= guvenli($oge['alt']) ?></small>
            </a>
        <?php endforeach; ?>
    </div>
    <div class="raf-tahta"></div>
</section>
<?php endif; ?>

<?php if (count($vizyondakiler) > 0): ?>
<!-- Şu an vizyonda: kendiliğinden kayan raf (yalnızca CSS animasyonu).
     Kasetler iki kez dizilir; şerit yarı yolu geçince başa sarılır ve döngü
     kesintisiz görünür. İkinci kopya ekran okuyuculardan ve klavyeden gizlidir.
     Fare üstüne gelince ya da klavyeyle odaklanınca durur. -->
<section class="serit serit--raf" aria-labelledby="serit-vizyon">
    <div class="serit-ust">
        <h2 id="serit-vizyon" class="raf-etiket">Şu an vizyonda</h2>
        <a href="kesfet.php">Keşfet →</a>
    </div>
    <div class="serit-ic serit-kayan">
        <div class="kayan-iz">
            <?php foreach ([false, true] as $kopya): ?>
                <?php foreach ($vizyondakiler as $y): ?>
                    <?php
                    $anahtar = katalogAnahtariBul($katalog, $y['tur'], $y['id']);
                    $kart = afisKartiOlustur('film.php?k=' . urlencode($anahtar), $y['baslik'], $y['poster'],
                        ($y['yil'] ?? '') . ($y['tmdb_puan'] ? ' · ★ ' . puanYaz($y['tmdb_puan']) : ''),
                        $kullanici !== null && rafaEklenmisMi($arsiv, $anahtar));
                    // İkinci kopya: ekran okuyucu okumasın, Tab tuşu üzerine gelmesin
                    echo $kopya ? str_replace('<a ', '<a aria-hidden="true" tabindex="-1" ', $kart) : $kart;
                    ?>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="raf-tahta"></div>
</section>
<?php endif; ?>

<?php if (count($en_iyi_10) > 0): ?>
<!-- ================= EN İYİ 10: DUVARA İĞNELENMİŞ KÂĞIT LİSTE ================= -->
<section class="top10-kagit" aria-labelledby="serit-en-iyi">
    <span class="raptiye raptiye--sol" aria-hidden="true"></span>
    <span class="raptiye raptiye--sag" aria-hidden="true"></span>
    <header class="top10-ust">
        <h2 id="serit-en-iyi">Film Rafı · En İyi 10</h2>
        <p>Üye puanlarıyla, ağırlıklı ortalamaya göre · <a href="enler.php">tam liste (50) →</a></p>
    </header>
    <ol class="top10-liste">
        <?php foreach ($en_iyi_10 as $sira => $satir): ?>
            <li>
                <span class="top10-no"><?= $sira + 1 ?></span>
                <a href="film.php?k=<?= urlencode($satir['katalog_id']) ?>" class="top10-ad" lang="en"><?= guvenli($satir['film']['baslik']) ?></a>
                <span class="top10-yil"><?= guvenli($satir['film']['yil']) ?></span>
                <span class="top10-puan">★ <?= puanYaz($satir['agirlikli']) ?></span>
            </li>
        <?php endforeach; ?>
    </ol>
</section>
<?php endif; ?>

<h2 class="raflar-basligi" id="raflar">Raflar</h2>
