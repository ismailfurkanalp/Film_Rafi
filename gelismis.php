<?php
/* ==========================================================
   FİLM RAFI - GELİŞMİŞ ARAMA (IMDb "Advanced Search" benzeri)
   Tüm filtreler GET ile gelir; sonuç adresi paylaşılabilir.
   Ör: gelismis.php?tip=movie&tur=80&yil_min=1990&yil_max=1999&puan_min=8&sure_max=120
   Sonuçlar TMDB'nin "discover" aramasından gelir, sayfalara bölünür.
========================================================== */
require_once 'baslat.php';

$f = gelismisFiltreleriAl($_GET, $arama_turleri, $arama_dilleri, $arama_siralamalari);
$arandi = isset($_GET['ara']);   // form gönderilmeden sonuç gösterilmez

$sonuc = $arandi ? gelismisAra($f, $dizi_tur_karsiligi, $katalog) : null;

// "Rafımda olmayanlar" seçiliyse rafındaki yapımları çıkar (yalnızca üyeler)
if ($sonuc !== null && $f['rafta_olmayan'] && $kullanici !== null) {
    $sonuc['sonuclar'] = array_values(array_filter($sonuc['sonuclar'], fn($y) => !rafaEklenmisMi($arsiv, $y['anahtar'])));
}

/* Sayfa bağlantısı: mevcut filtreleri koruyarak yalnızca sayfa numarasını değiştirir */
$sayfaAdresi = function (int $sayfa) use ($f): string {
    $p = ['ara' => 1, 'tip' => $f['tip'], 'sirala' => $f['sirala'], 'sayfa' => $sayfa];
    foreach (['tur', 'yil_min', 'yil_max', 'puan_min', 'sure_max', 'dil'] as $ad) {
        if ($f[$ad] !== null && $f[$ad] !== '' && $f[$ad] !== 0) {
            $p[$ad] = $f[$ad];
        }
    }
    if ($f['rafta_olmayan']) {
        $p['rafta_olmayan'] = 1;
    }
    return 'gelismis.php?' . http_build_query($p);
};

/* Hazır aramalar: tek tıkla doldurulmuş filtreler */
$hazir_aramalar = [
    "90'ların en iyi suç filmleri"   => ['tip' => 'movie', 'tur' => 80, 'yil_min' => 1990, 'yil_max' => 1999, 'sirala' => 'puan'],
    '2 saatten kısa, 8 puan üstü'     => ['tip' => 'movie', 'puan_min' => 8, 'sure_max' => 120, 'sirala' => 'puan'],
    'En sevilen bilim kurgu dizileri' => ['tip' => 'tv', 'tur' => 878, 'sirala' => 'puan'],
    'Türk sineması klasikleri'        => ['tip' => 'movie', 'dil' => 'tr', 'yil_max' => 2005, 'sirala' => 'puan'],
    "80'lerin korku filmleri"         => ['tip' => 'movie', 'tur' => 27, 'yil_min' => 1980, 'yil_max' => 1989, 'sirala' => 'populer'],
];

$sayfa_basligi = 'Gelişmiş Arama';
include 'parcalar/ust.php';
?>

<section class="defter-baslik">
    <a href="arama.php" class="geri">← Basit aramaya dön</a>
    <h1>Gelişmiş Arama</h1>
    <p>Tür, yıl, puan, süre ve dile göre milyonlarca film ve dizi arasından süz.</p>
</section>

<!-- Hazır aramalar -->
<nav class="arama-sekmeler" aria-label="Hazır aramalar">
    <?php foreach ($hazir_aramalar as $ad => $p): ?>
        <a href="gelismis.php?<?= guvenli(http_build_query(['ara' => 1] + $p)) ?>"><?= guvenli($ad) ?></a>
    <?php endforeach; ?>
</nav>

<!-- ================= FİLTRE FORMU (GET) ================= -->
<form class="form-kart gelismis-form" action="gelismis.php" method="get">
    <input type="hidden" name="ara" value="1">

    <fieldset class="tip-secimi">
        <legend>Ne arıyorsun?</legend>
        <label><input type="radio" name="tip" value="movie" <?= $f['tip'] === 'movie' ? 'checked' : '' ?>> Film</label>
        <label><input type="radio" name="tip" value="tv" <?= $f['tip'] === 'tv' ? 'checked' : '' ?>> Dizi</label>
    </fieldset>

    <label class="alan">
        <span>Tür</span>
        <select name="tur">
            <option value="">Hepsi</option>
            <?php foreach ($arama_turleri as $kimlik => $ad): ?>
                <option value="<?= $kimlik ?>" <?= $kimlik === $f['tur'] ? 'selected' : '' ?>><?= guvenli($ad) ?></option>
            <?php endforeach; ?>
        </select>
    </label>

    <div class="alan">
        <span>Yıl aralığı</span>
        <div class="aralik">
            <input type="number" name="yil_min" min="1900" max="<?= date('Y') + 2 ?>" placeholder="1900" value="<?= guvenli((string) ($f['yil_min'] ?? '')) ?>" aria-label="En erken yıl">
            <span>–</span>
            <input type="number" name="yil_max" min="1900" max="<?= date('Y') + 2 ?>" placeholder="<?= date('Y') ?>" value="<?= guvenli((string) ($f['yil_max'] ?? '')) ?>" aria-label="En geç yıl">
        </div>
    </div>

    <label class="alan">
        <span>En düşük TMDB puanı</span>
        <select name="puan_min">
            <option value="">Fark etmez</option>
            <?php for ($p = 9; $p >= 5; $p--): ?>
                <option value="<?= $p ?>" <?= $p === $f['puan_min'] ? 'selected' : '' ?>>★ <?= $p ?> ve üstü</option>
            <?php endfor; ?>
        </select>
    </label>

    <label class="alan">
        <span>En uzun süre <small>(bölüm süresi, dizilerde)</small></span>
        <select name="sure_max">
            <option value="">Fark etmez</option>
            <?php foreach ([30 => '30 dk', 60 => '1 saat', 90 => '1,5 saat', 120 => '2 saat', 150 => '2,5 saat', 180 => '3 saat'] as $dk => $ad): ?>
                <option value="<?= $dk ?>" <?= $dk === $f['sure_max'] ? 'selected' : '' ?>><?= $ad ?>ten kısa</option>
            <?php endforeach; ?>
        </select>
    </label>

    <label class="alan">
        <span>Orijinal dil</span>
        <select name="dil">
            <option value="">Hepsi</option>
            <?php foreach ($arama_dilleri as $kod => $ad): ?>
                <option value="<?= $kod ?>" <?= $kod === $f['dil'] ? 'selected' : '' ?>><?= guvenli($ad) ?></option>
            <?php endforeach; ?>
        </select>
    </label>

    <label class="alan">
        <span>Sırala</span>
        <select name="sirala">
            <?php foreach ($arama_siralamalari as $anahtar => $ad): ?>
                <option value="<?= $anahtar ?>" <?= $anahtar === $f['sirala'] ? 'selected' : '' ?>><?= guvenli($ad) ?></option>
            <?php endforeach; ?>
        </select>
    </label>

    <?php if ($kullanici !== null): ?>
        <label class="onay-kutusu">
            <input type="checkbox" name="rafta_olmayan" value="1" <?= $f['rafta_olmayan'] ? 'checked' : '' ?>>
            <span>Rafımda olanları gösterme</span>
        </label>
    <?php endif; ?>

    <div class="gelismis-eylemler">
        <button type="submit" class="btn btn--ana">Ara</button>
        <a href="gelismis.php" class="btn btn--ikincil">Temizle</a>
    </div>
</form>

<!-- ================= SONUÇLAR ================= -->
<?php if ($sonuc !== null): ?>
    <section class="kart" id="sonuclar">
        <?php if ($sonuc['durum'] === 'hata'): ?>
            <p class="bos-not">TMDB'ye şu an ulaşılamadı. Biraz sonra tekrar deneyin.</p>
        <?php elseif ($sonuc['durum'] === 'yok'): ?>
            <p class="bos-not">Gelişmiş arama için TMDB API anahtarı gerekli (ayarlar.php).</p>
        <?php elseif ($sonuc['toplam'] === 0): ?>
            <?php $bos_mesaj = 'Bu ölçütlere uyan yapım bulunamadı. Filtrelerden birkaçını gevşetmeyi dene.'; include 'parcalar/bos_durum.php'; ?>
        <?php else: ?>
            <div class="kart-ust">
                <h2><?= number_format($sonuc['toplam'], 0, ',', '.') ?> <?= $f['tip'] === 'tv' ? 'dizi' : 'film' ?> bulundu</h2>
                <small class="bos-not">Sayfa <?= $f['sayfa'] ?> / <?= max(1, $sonuc['sayfa_sayisi']) ?></small>
            </div>
            <?php if ($sonuc['not'] !== ''): ?>
                <p class="bos-not">ⓘ <?= guvenli($sonuc['not']) ?></p>
            <?php endif; ?>
            <div class="tmdb-sonuclar">
                <?php foreach ($sonuc['sonuclar'] as $y): ?>
                    <?= afisKartiOlustur('film.php?k=' . urlencode($y['anahtar']), $y['baslik'], $y['poster'],
                            ($y['yil'] ?? '—') . ($y['tmdb_puan'] ? ' · ★ ' . puanYaz($y['tmdb_puan']) : ''),
                            $kullanici !== null && rafaEklenmisMi($arsiv, $y['anahtar'])) ?>
                <?php endforeach; ?>
            </div>

            <!-- Sayfalama (GET): filtreler korunur -->
            <?php if ($sonuc['sayfa_sayisi'] > 1): ?>
                <nav class="sayfalama" aria-label="Sayfalar">
                    <?php if ($f['sayfa'] > 1): ?>
                        <a href="<?= guvenli($sayfaAdresi($f['sayfa'] - 1)) ?>#sonuclar">← Önceki</a>
                    <?php endif; ?>
                    <?php for ($s = max(1, $f['sayfa'] - 2); $s <= min($sonuc['sayfa_sayisi'], $f['sayfa'] + 2); $s++): ?>
                        <a href="<?= guvenli($sayfaAdresi($s)) ?>#sonuclar" class="<?= $s === $f['sayfa'] ? 'secili' : '' ?>"
                           <?= $s === $f['sayfa'] ? 'aria-current="page"' : '' ?>><?= $s ?></a>
                    <?php endfor; ?>
                    <?php if ($f['sayfa'] < $sonuc['sayfa_sayisi']): ?>
                        <a href="<?= guvenli($sayfaAdresi($f['sayfa'] + 1)) ?>#sonuclar">Sonraki →</a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </section>
<?php endif; ?>

<?php include 'parcalar/alt.php'; ?>
