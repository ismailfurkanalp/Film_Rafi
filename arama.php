<?php
/* ==========================================================
   FİLM RAFI - GENEL ARAMA (IMDb tarzı)
   arama.php?q=pacino · Tek aramada:
     1. Rafındakiler (üyeyse)      4. Oyuncu ve yönetmenler (TMDB)
     2. Katalogdaki yapımlar       5. Üyeler
     3. TMDB'deki tüm film/diziler 6. Listeler
   Arama GET ile yapılır; sonuç adresi paylaşılabilir.
========================================================== */
require_once 'baslat.php';

$q = trim($_GET['q'] ?? '');
$q = mb_substr($q, 0, 80, 'UTF-8');   // çok uzun aramaları kırp

$rafta = $katalogda = $uyeler_bulunan = $listeler_bulunan = [];
$tmdb = ['durum' => 'yok', 'yapimlar' => [], 'kisiler' => []];

if (mb_strlen($q, 'UTF-8') >= 2) {
    if ($kullanici !== null) {
        $rafta = kayitlariFiltrele($arsiv, '', '', $q);
    }
    $katalogda = katalogdaAra($katalog, $q);
    $tmdb      = tmdbGenelAra($q, $katalog);

    // TMDB sonuçlarından katalogda zaten gösterilenleri çıkar (aynı yapım iki kez görünmesin)
    $tmdb['yapimlar'] = array_values(array_filter($tmdb['yapimlar'], fn($y) => !isset($katalogda[$y['anahtar']])));

    $uyeler_bulunan   = uyeAra($pdo, $q);
    $listeler_bulunan = listeAra($pdo, $q);
}

$toplam = count($rafta) + count($katalogda) + count($tmdb['yapimlar']) + count($tmdb['kisiler'])
        + count($uyeler_bulunan) + count($listeler_bulunan);

$sayfa_basligi = $q !== '' ? '"' . $q . '" araması' : 'Arama';
include 'parcalar/ust.php';
?>

<section class="defter-baslik">
    <a href="index.php" class="geri">← Raflara dön</a>
    <h1>Arama</h1>
    <form class="arama-buyuk" action="arama.php" method="get" role="search">
        <input type="search" name="q" value="<?= guvenli($q) ?>" placeholder="Film, dizi, oyuncu, yönetmen, üye ya da liste..." aria-label="Ara" autofocus>
        <button type="submit" class="btn btn--ana">Ara</button>
    </form>
    <p class="gelismis-link"><a href="gelismis.php">Gelişmiş arama: tür, yıl, puan, süre ve dile göre süz →</a></p>
    <?php if ($q !== ''): ?>
        <p><?= mb_strlen($q, 'UTF-8') < 2 ? 'En az 2 harf yazın.' : '"' . guvenli($q) . '" için ' . $toplam . ' sonuç' ?></p>
    <?php endif; ?>
</section>

<?php if (mb_strlen($q, 'UTF-8') >= 2): ?>
    <?php $tmdb_uyari_metin = 'Sonuçlar yalnızca katalogdan, üyelerden ve listelerden geliyor; TMDB\'deki film, dizi ve oyuncular aranamıyor.'; include 'parcalar/tmdb_uyari.php'; ?>
<?php endif; ?>
<?php if (mb_strlen($q, 'UTF-8') >= 2 && $toplam === 0): ?>
    <?php $bos_mesaj = '"' . $q . '" için hiçbir şey bulunamadı. Yazımı kontrol edin ya da orijinal adıyla arayın.'; include 'parcalar/bos_durum.php'; ?>
<?php endif; ?>

<!-- Arama sonuçlarının bölümleri arasında hızlı geçiş -->
<?php if ($toplam > 0): ?>
    <nav class="arama-sekmeler" aria-label="Sonuç türleri">
        <?php if (count($rafta) > 0): ?><a href="#rafta">Rafında (<?= count($rafta) ?>)</a><?php endif; ?>
        <?php if (count($katalogda) + count($tmdb['yapimlar']) > 0): ?><a href="#yapimlar">Film ve diziler (<?= count($katalogda) + count($tmdb['yapimlar']) ?>)</a><?php endif; ?>
        <?php if (count($tmdb['kisiler']) > 0): ?><a href="#kisiler">Kişiler (<?= count($tmdb['kisiler']) ?>)</a><?php endif; ?>
        <?php if (count($uyeler_bulunan) > 0): ?><a href="#uyeler">Üyeler (<?= count($uyeler_bulunan) ?>)</a><?php endif; ?>
        <?php if (count($listeler_bulunan) > 0): ?><a href="#listeler">Listeler (<?= count($listeler_bulunan) ?>)</a><?php endif; ?>
    </nav>
<?php endif; ?>

<?php if (count($rafta) > 0): ?>
    <section class="kart" id="rafta">
        <div class="kart-ust">
            <h2>Rafında</h2>
            <a class="film-sayfasi-link" href="index.php?q=<?= urlencode($q) ?>">Raflarda göster →</a>
        </div>
        <div class="tmdb-sonuclar">
            <?php foreach (array_slice($rafta, 0, 12) as $kayit): ?>
                <?php $film = $katalog[$kayit['katalog_id']] ?? []; ?>
                <?= afisKartiOlustur('index.php?film=' . $kayit['id'], $kayit['baslik'],
                        kapakYolu($kayit['katalog_id']) ?? ($film['poster'] ?? null),
                        ($durumlar[$kayit['durum']] ?? '') . ($kayit['puan'] !== null ? ' · ★ ' . $kayit['puan'] : ''), true) ?>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<?php if (count($katalogda) + count($tmdb['yapimlar']) > 0): ?>
    <section class="kart" id="yapimlar">
        <h2>Film ve diziler</h2>
        <div class="tmdb-sonuclar">
            <?php foreach ($katalogda as $anahtar => $film): ?>
                <?= afisKartiOlustur('film.php?k=' . urlencode($anahtar), $film['baslik'],
                        kapakYolu($anahtar) ?? ($film['poster'] ?? null),
                        $film['tip'] . ' · ' . $film['yil'],
                        $kullanici !== null && rafaEklenmisMi($arsiv, $anahtar)) ?>
            <?php endforeach; ?>
            <?php foreach ($tmdb['yapimlar'] as $y): ?>
                <?= afisKartiOlustur('film.php?k=' . urlencode($y['anahtar']), $y['baslik'], $y['poster'],
                        $y['tip'] . ($y['yil'] ? ' · ' . $y['yil'] : '') . ($y['tmdb_puan'] ? ' · ★ ' . puanYaz($y['tmdb_puan']) : ''),
                        $kullanici !== null && rafaEklenmisMi($arsiv, $y['anahtar'])) ?>
            <?php endforeach; ?>
        </div>
        <?php if ($tmdb['durum'] === 'hata'): ?>
            <p class="bos-not">TMDB'ye şu an ulaşılamadı; yalnızca katalogdaki sonuçlar gösteriliyor.</p>
        <?php endif; ?>
    </section>
<?php endif; ?>

<?php if (count($tmdb['kisiler']) > 0): ?>
    <section class="kart" id="kisiler">
        <h2>Oyuncu ve yönetmenler</h2>
        <ul class="sonuc-listesi">
            <?php foreach ($tmdb['kisiler'] as $kisi): ?>
                <li>
                    <a href="kisi.php?id=<?= $kisi['id'] ?>">
                        <span class="avatar"><?= guvenli(basHarfler($kisi['ad'])) ?></span>
                        <span><strong><?= guvenli($kisi['ad']) ?></strong>
                            <small><?= guvenli($kisi['meslek']) ?><?= $kisi['isler'] !== '' ? ' · ' . guvenli($kisi['isler']) : '' ?></small></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>

<?php if (count($uyeler_bulunan) > 0): ?>
    <section class="kart" id="uyeler">
        <h2>Üyeler</h2>
        <ul class="sonuc-listesi">
            <?php foreach ($uyeler_bulunan as $uye): ?>
                <li>
                    <a href="uye.php?u=<?= urlencode($uye['kullanici_adi']) ?>">
                        <span class="avatar"><?= guvenli(basHarfler($uye['ad'])) ?></span>
                        <span><strong><?= guvenli($uye['ad']) ?></strong><small>@<?= guvenli($uye['kullanici_adi']) ?></small></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>

<?php if (count($listeler_bulunan) > 0): ?>
    <section class="kart" id="listeler">
        <h2>Listeler</h2>
        <div class="liste-kartlari">
            <?php foreach ($listeler_bulunan as $liste): ?>
                <a class="liste-karti" href="liste.php?id=<?= $liste['id'] ?>">
                    <strong><?= guvenli($liste['ad']) ?></strong>
                    <span><?= (int) $liste['adet'] ?> yapım</span>
                    <small>Hazırlayan: <?= guvenli($liste['sahip_ad']) ?></small>
                </a>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<?php include 'parcalar/alt.php'; ?>
