<?php
/* ==========================================================
   FİLM RAFI - FİLM SAYFASI (IMDb tarzı)
   film.php?k=scarface  ya da  film.php?k=tmdb-movie-603
   Herkes görebilir. Afiş, künye, oyuncular, Film Rafı puanı ve
   puan dağılımı, TMDB puanı, nerede izlenir, benzer yapımlar ve
   üyelerin eleştirileri tek sayfada.
========================================================== */
require_once 'baslat.php';

/* 1. Yapımı bul (katalogda yoksa TMDB'den gelir) */
$k = trim($_GET['k'] ?? '');
$film = yapimBul($k, $katalog, $tmdb_tur_raf, $sirt_renkleri);
if ($film === null) {
    bildirimAyarla('hata', 'Aranan yapım bulunamadı.');
    yonlendir('index.php');
}

/* 2. Üyenin rafındaki kaydı (varsa) ve kendi eleştirisi */
$benim_kaydim = null;
$benim_yorumum = null;
$listelerim = [];
if ($kullanici !== null) {
    foreach ($arsiv as $kayit) {
        if ($kayit['katalog_id'] === $k) {
            $benim_kaydim = $kayit;
            break;
        }
    }
    $listelerim = listeleriGetir($pdo, $kullanici['id']);
}

/* 3. Puanlar, ekip, eleştiriler */
$topluluk = toplulukPuani($pdo, $k);
$ekip     = tmdbEkipGetir($k, $film);
$yorumlar = yorumlariGetir($pdo, $k, $kullanici['id'] ?? null);
foreach ($yorumlar as $yorum) {
    if ($kullanici !== null && (int) $yorum['kullanici_id'] === $kullanici['id']) {
        $benim_yorumum = $yorum;
    }
}

/* Eleştiri formu hata verip geri döndüyse yazılanlar kaybolmasın */
$yorum_formu = $_SESSION['yorum_formu'] ?? null;
unset($_SESSION['yorum_formu']);
$yorum_veri = $yorum_formu['veri'] ?? [
    'baslik'  => $benim_yorumum['baslik'] ?? '',
    'metin'   => $benim_yorumum['metin'] ?? '',
    'spoiler' => (bool) ($benim_yorumum['spoiler'] ?? false),
];

/* 4. Diziyse: sezonlar, izlenen bölümler, ilerleme ve seçili sezonun bölümleri */
$dizi_mi = ($film['tmdb'][0] ?? '') === 'tv';
$sezonlar = $izlenen = $bolumler = [];
$ilerleme = null;
$secili_sezon = 0;
if ($dizi_mi) {
    $sezonlar = diziSezonlari((int) $film['tmdb'][1]) ?? [];
    $izlenen  = $kullanici !== null ? izlenenBolumler($pdo, $kullanici['id'], $k) : [];
    $ilerleme = bolumIlerlemesi($sezonlar, $izlenen);
    if (count($sezonlar) > 0) {
        // GET ile seçilen sezon; yoksa sıradaki bölümün sezonu; o da yoksa ilk sezon
        $secili_sezon = (int) ($_GET['sezon'] ?? ($ilerleme['siradaki'][0] ?? array_key_first($sezonlar)));
        if (!isset($sezonlar[$secili_sezon])) {
            $secili_sezon = array_key_first($sezonlar);
        }
        $bolumler = sezonBolumleri((int) $film['tmdb'][1], $secili_sezon);
    }
}

/* 5. Seri kutusu: film bir serinin parçasıysa serinin bütün filmleri */
$seri = ($ekip['durum'] === 'tamam' && !empty($ekip['koleksiyon'])) ? seriGetir($ekip['koleksiyon']['id'], $katalog) : null;
if ($seri !== null && count($seri['filmler']) < 2) {
    $seri = null;   // tek filmlik "seri" kutu olarak gösterilmez
}

/* "Rafıma ekle" adresi: hazır katalogda ise anahtarla, değilse TMDB seçimiyle */
$ekle_adresi = isset($film['tmdb']) && str_starts_with($k, 'tmdb-')
    ? 'ekle.php?tmdb=' . $film['tmdb'][0] . '-' . $film['tmdb'][1] . '#form'
    : 'ekle.php?katalog=' . urlencode($k);

$sayfa_basligi = $film['baslik'];
include 'parcalar/ust.php';
?>

<a href="index.php" class="geri">← Raflara dön</a>

<!-- ================= VHS KUTUSU =================
     Sol: kutunun ön yüzü (afiş) ve sırtı. Sağ: kutunun arka kapağı
     (künye şeridi, başlık, puan çıkartmaları, konu, eylemler). -->
<?php $renk = $film['renk'] ?? '#8f5b34'; ?>
<div class="film-sayfa" style="--film-renk: <?= guvenli($renk) ?>">
<section class="vhs-kutu">
    <div class="vhs-kutu-on">
        <span class="vhs-kutu-sirt" aria-hidden="true"><span lang="en"><?= guvenli($film['sirt'] ?? $film['baslik']) ?></span></span>
        <?= kapakOlustur($k, $film) ?>
    </div>

    <div class="vhs-kutu-arka">
        <!-- Künye şeridi: VHS kutularının arkasındaki teknik bilgi kutucukları gibi -->
        <ul class="kunye-seridi">
            <li><?= guvenli($film['tip']) ?></li>
            <li><?= guvenli($film['yil']) ?></li>
            <li><?= guvenli($film['kategori']) ?></li>
            <?php if ($ekip['durum'] === 'tamam' && $ekip['sure'] !== null): ?>
                <li><?= $ekip['sure'] ?> DK</li>
            <?php endif; ?>
            <?php if ($ekip['durum'] === 'tamam' && $ekip['sezon']): ?>
                <li><?= $ekip['sezon'] ?> SEZON</li>
            <?php endif; ?>
        </ul>

        <h1 lang="en"><?= guvenli($film['baslik']) ?></h1>
        <?php if (!empty($film['yerel'])): ?>
            <p class="bilgi-yerel"><?= guvenli($film['yerel']) ?></p>
        <?php endif; ?>
        <?php if ($ekip['durum'] === 'tamam' && count($ekip['yonetmenler']) > 0): ?>
            <p class="kutu-yonetmen"><?= $ekip['yonetmen_etiket'] ?>:
                <?php $ilk = true; foreach ($ekip['yonetmenler'] as $kisi_id => $kisi_ad): ?>
                    <?= $ilk ? '' : ', ' ?><a href="kisi.php?id=<?= (int) $kisi_id ?>"><?= guvenli($kisi_ad) ?></a>
                <?php $ilk = false; endforeach; ?>
            </p>
        <?php endif; ?>

        <!-- Puan çıkartmaları: Film Rafı üyeleri, TMDB ve (üyeyse) kendi puanı -->
        <dl class="puan-cikartmalari">
            <div class="cikartma cikartma--rafi">
                <dt>Film Rafı</dt>
                <dd><?= puanYaz($topluluk['ortalama']) ?></dd>
                <small><?= $topluluk['oy'] ?> üye oyu</small>
            </div>
            <?php if ($ekip['durum'] === 'tamam' && $ekip['tmdb_puan'] !== null): ?>
                <div class="cikartma cikartma--tmdb">
                    <dt>TMDB</dt>
                    <dd><?= puanYaz($ekip['tmdb_puan']) ?></dd>
                    <small><?= number_format($ekip['tmdb_oy'], 0, ',', '.') ?> oy</small>
                </div>
            <?php endif; ?>
            <?php if ($kullanici !== null): ?>
                <div class="cikartma cikartma--sen">
                    <dt>Senin</dt>
                    <dd><?= $benim_kaydim !== null && $benim_kaydim['puan'] !== null ? $benim_kaydim['puan'] : '—' ?></dd>
                    <small><a href="#oy-ver"><?= $benim_kaydim !== null && $benim_kaydim['puan'] !== null ? 'Değiştir ↓' : 'Oyla ↓' ?></a></small>
                </div>
            <?php endif; ?>
        </dl>

        <!-- Hızlı oy: her yıldız ayrı bir gönder düğmesidir; tek tıkla POST edilir (JavaScript yok).
             Düğmeler DOM'da 10'dan 1'e dizilir, CSS ile ters çevrilir; böylece üzerine
             gelinen yıldız ve solundakiler "~" seçicisiyle birlikte yanar. -->
        <div class="oy-ver" id="oy-ver">
            <?php if ($kullanici !== null): ?>
                <?php $benim_puanim = $benim_kaydim['puan'] ?? null; ?>
                <form action="puan.php" method="post" class="yildizlar">
                    <?= csrfAlani() ?>
                    <input type="hidden" name="k" value="<?= guvenli($k) ?>">
                    <span class="oy-etiket"><?= $benim_puanim !== null ? 'Oyun: ★ ' . $benim_puanim : 'Oy ver:' ?></span>
                    <span class="yildiz-dizisi">
                        <?php for ($p = 10; $p >= 1; $p--): ?>
                            <button type="submit" name="puan" value="<?= $p ?>"
                                    class="<?= $benim_puanim !== null && $p <= $benim_puanim ? 'dolu' : '' ?>"
                                    aria-label="<?= $p ?> puan ver" title="<?= $p ?>/10">★</button>
                        <?php endfor; ?>
                    </span>
                    <?php if ($benim_puanim !== null): ?>
                        <button type="submit" name="puan" value="sil" class="btn-kucuk">Oyu geri al</button>
                    <?php endif; ?>
                </form>
            <?php else: ?>
                <p class="oy-misafir">★ Oy vermek için <a href="giris.php">giriş yap</a>. Film Rafı puanı yalnızca gerçek üyelerin oylarından hesaplanır.</p>
            <?php endif; ?>
        </div>

        <?php if (!empty($film['ozet'])): ?>
            <p class="kutu-ozet"><?= guvenli($film['ozet']) ?></p>
        <?php endif; ?>

        <div class="film-eylemler">
            <?php if (!empty($film['fragman'])): ?>
                <a class="btn btn--ana" href="izle.php?k=<?= urlencode($k) ?>" data-ses="kaset">▶ Fragmanı izle</a>
            <?php endif; ?>

            <?php if ($benim_kaydim !== null): ?>
                <a class="btn btn--ikincil" href="index.php?film=<?= $benim_kaydim['id'] ?>">
                    <?= durumRozetiOlustur($benim_kaydim['durum'], $durumlar) ?> Rafımda aç
                </a>
            <?php else: ?>
                <a class="btn btn--ikincil" href="<?= guvenli($ekle_adresi) ?>">+ Rafıma ekle</a>
            <?php endif; ?>

            <?php if ($kullanici !== null): ?>
                <!-- Listeye ekleme (POST) -->
                <form class="liste-ekle" action="liste_islem.php" method="post">
                    <?= csrfAlani() ?>
                    <input type="hidden" name="islem" value="ekle">
                    <input type="hidden" name="k" value="<?= guvenli($k) ?>">
                    <?php if (count($listelerim) > 0): ?>
                        <select name="liste_id" aria-label="Liste seç">
                            <?php foreach ($listelerim as $liste): ?>
                                <option value="<?= $liste['id'] ?>"><?= guvenli($liste['ad']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn--ikincil">+ Listeye ekle</button>
                    <?php else: ?>
                        <a class="btn btn--ikincil" href="listeler.php">+ Liste oluştur</a>
                    <?php endif; ?>
                </form>
            <?php endif; ?>
        </div>

        <!-- Kutunun alt köşesi: arşiv numarası ve süs barkodu -->
        <div class="kutu-alt" aria-hidden="true">
            <span class="kutu-barkod"></span>
            <span class="kutu-no">FİLM RAFI · ARŞİV NO. <?= guvenli(strtoupper(substr(md5($k), 0, 8))) ?></span>
        </div>
    </div>
</section>

<?php if ($seri !== null): ?>
<!-- ================= SERİ KUTUSU =================
     Eski VHS kutu setleri gibi: karton kılıf ve içinde yan yana duran kasetler.
     Bu sayfanın filmi öne çıkar; üyenin rafında olanlar durum rozetiyle işaretlenir. -->
<?php
$seri_rafta = 0;
foreach ($seri['filmler'] as $sf) {
    if ($kullanici !== null && rafaEklenmisMi($arsiv, katalogAnahtariBul($katalog, 'movie', $sf['id']))) {
        $seri_rafta++;
    }
}
?>
<section class="seri-kutusu" aria-labelledby="seri-baslik">
    <div class="seri-kilif">
        <p class="seri-ust">Kutu seti · <?= count($seri['filmler']) ?> film</p>
        <h2 id="seri-baslik"><?= guvenli($seri['ad']) ?></h2>
        <p class="seri-alt">
            <?= guvenli($seri['filmler'][0]['yil'] ?? '') ?>–<?= guvenli(end($seri['filmler'])['yil'] ?? '') ?>
            <?php if ($kullanici !== null): ?> · Rafında <?= $seri_rafta ?>/<?= count($seri['filmler']) ?><?php endif; ?>
        </p>
        <?php if ($kullanici !== null && $seri_rafta === count($seri['filmler'])): ?>
            <span class="seri-tamam">✓ Seti tamamladın</span>
        <?php endif; ?>
    </div>
    <div class="seri-kasetler">
        <?php foreach ($seri['filmler'] as $sira => $sf): ?>
            <?php
            $s_anahtar = katalogAnahtariBul($katalog, 'movie', $sf['id']);
            $s_katalog = $katalog[$s_anahtar] ?? null;
            $s_renk    = $s_katalog['renk'] ?? $sirt_renkleri[$sf['id'] % count($sirt_renkleri)];
            $s_sirt    = $s_katalog['sirt'] ?? $sf['baslik'];
            $s_kayit   = null;
            if ($kullanici !== null) {
                foreach ($arsiv as $eleman) {
                    if ($eleman['katalog_id'] === $s_anahtar) { $s_kayit = $eleman; break; }
                }
            }
            ?>
            <a class="vhs vhs--seri <?= $s_anahtar === $k ? 'vhs--bu' : '' ?>"
               href="film.php?k=<?= urlencode($s_anahtar) ?>" style="--renk: <?= guvenli($s_renk) ?>"
               title="<?= guvenli($sf['baslik']) ?> (<?= guvenli((string) $sf['yil']) ?>)"
               <?= $s_anahtar === $k ? 'aria-current="page"' : '' ?>>
                <span class="vhs-ust">
                    <span class="vhs-logo"><?= $sira + 1 ?></span>
                    <?= $s_kayit !== null && $s_kayit['puan'] !== null ? '<span class="vhs-puan">★' . $s_kayit['puan'] . '</span>' : '' ?>
                </span>
                <span class="vhs-baslik <?= mb_strlen($s_sirt, 'UTF-8') > 13 ? 'vhs-baslik--uzun' : '' ?>"><?= guvenli($s_sirt) ?></span>
                <span class="seri-yil"><?= guvenli((string) $sf['yil']) ?></span>
                <?= $s_kayit !== null ? durumRozetiOlustur($s_kayit['durum'], $durumlar) : '' ?>
            </a>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<?php if ($dizi_mi && count($sezonlar) > 0): ?>
<!-- ================= DİZİ BÖLÜM TAKİBİ ================= -->
<section class="kart kutu-bolum" id="bolumler">
    <div class="kart-ust">
        <h2>Bölümler <small>(<?= count($sezonlar) ?> sezon · <?= $ilerleme['toplam'] ?> bölüm)</small></h2>
    </div>

    <?php if ($kullanici !== null): ?>
        <!-- İlerleme çubuğu ve sıradaki bölüm -->
        <div class="bolum-ilerleme">
            <div class="ilerleme-cubuk"><div style="width: <?= $ilerleme['yuzde'] ?>%"></div></div>
            <p>
                <b><?= $ilerleme['izlenen'] ?> / <?= $ilerleme['toplam'] ?></b> bölüm izlendi · %<?= $ilerleme['yuzde'] ?>
                <?php if ($ilerleme['siradaki'] !== null && $ilerleme['izlenen'] > 0): ?>
                    · Sıradaki: <a href="film.php?k=<?= urlencode($k) ?>&amp;sezon=<?= $ilerleme['siradaki'][0] ?>#bolumler"><?= bolumKodu(...$ilerleme['siradaki']) ?></a>
                <?php elseif ($ilerleme['siradaki'] === null): ?>
                    · <b>Hepsini bitirdin!</b>
                <?php endif; ?>
            </p>
        </div>
    <?php else: ?>
        <p class="bos-not">İzlediğin bölümleri işaretlemek için <a href="giris.php">giriş yap</a>.</p>
    <?php endif; ?>

    <!-- Sezon sekmeleri (GET) -->
    <nav class="sezon-sekmeleri" aria-label="Sezonlar">
        <?php foreach ($sezonlar as $no => $sezon): ?>
            <?php
            $sezon_izlenen = 0;
            for ($b = 1; $b <= $sezon['bolum_sayisi']; $b++) {
                if (isset($izlenen[$no . '-' . $b])) { $sezon_izlenen++; }
            }
            ?>
            <a href="film.php?k=<?= urlencode($k) ?>&amp;sezon=<?= $no ?>#bolumler"
               class="<?= $no === $secili_sezon ? 'secili' : '' ?> <?= $sezon_izlenen === $sezon['bolum_sayisi'] ? 'bitti' : '' ?>"
               <?= $no === $secili_sezon ? 'aria-current="page"' : '' ?>>
                <?= $no ?>. Sezon
                <?php if ($kullanici !== null): ?><small><?= $sezon_izlenen ?>/<?= $sezon['bolum_sayisi'] ?></small><?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <?php if ($kullanici !== null): ?>
        <form action="bolum.php" method="post" class="sezon-bitir">
            <?= csrfAlani() ?>
            <input type="hidden" name="k" value="<?= guvenli($k) ?>">
            <input type="hidden" name="islem" value="sezon">
            <input type="hidden" name="sezon" value="<?= $secili_sezon ?>">
            <button type="submit" class="btn-kucuk">✓ <?= $secili_sezon ?>. sezonun hepsini izledim</button>
        </form>
    <?php endif; ?>

    <ol class="bolum-listesi">
        <?php foreach ($bolumler as $no => $bolum): ?>
            <?php
            $izlendi_mi = isset($izlenen[$secili_sezon . '-' . $no]);
            $yakinda = $bolum['tarih'] !== null && $bolum['tarih'] > date('Y-m-d');
            ?>
            <li class="<?= $izlendi_mi ? 'izlendi' : '' ?>">
                <span class="bolum-kodu"><?= bolumKodu($secili_sezon, $no) ?></span>
                <div class="bolum-bilgi">
                    <strong><?= guvenli($bolum['ad']) ?></strong>
                    <small>
                        <?= $bolum['tarih'] ? date('d.m.Y', strtotime($bolum['tarih'])) : 'Tarih yok' ?>
                        <?= $bolum['sure'] ? ' · ' . (int) $bolum['sure'] . ' dk' : '' ?>
                        <?= $yakinda ? ' · <b class="yakinda">Yakında</b>' : '' ?>
                    </small>
                </div>
                <?php if ($kullanici !== null): ?>
                    <form action="bolum.php" method="post">
                        <?= csrfAlani() ?>
                        <input type="hidden" name="k" value="<?= guvenli($k) ?>">
                        <input type="hidden" name="islem" value="buraya">
                        <input type="hidden" name="sezon" value="<?= $secili_sezon ?>">
                        <input type="hidden" name="bolum" value="<?= $no ?>">
                        <button type="submit" class="btn-kucuk btn-kucuk--soluk" title="İlk bölümden buraya kadar hepsini izlendi yap">Buraya kadar</button>
                    </form>
                    <form action="bolum.php" method="post">
                        <?= csrfAlani() ?>
                        <input type="hidden" name="k" value="<?= guvenli($k) ?>">
                        <input type="hidden" name="islem" value="tek">
                        <input type="hidden" name="sezon" value="<?= $secili_sezon ?>">
                        <input type="hidden" name="bolum" value="<?= $no ?>">
                        <input type="hidden" name="izlendi" value="<?= $izlendi_mi ? '0' : '1' ?>">
                        <button type="submit" class="bolum-isaret" aria-pressed="<?= $izlendi_mi ? 'true' : 'false' ?>"
                                aria-label="<?= bolumKodu($secili_sezon, $no) ?> <?= $izlendi_mi ? 'izlenmedi yap' : 'izlendi yap' ?>">✓</button>
                    </form>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ol>
    <?php if (count($bolumler) === 0): ?>
        <p class="bos-not">Bu sezonun bölüm listesi TMDB'den alınamadı.</p>
    <?php endif; ?>

    <?php if ($kullanici !== null && $ilerleme['izlenen'] > 0): ?>
        <form action="bolum.php" method="post" class="bolum-sifirla" data-onay="Bu dizideki tüm bölüm işaretlerin silinsin mi?">
            <?= csrfAlani() ?>
            <input type="hidden" name="k" value="<?= guvenli($k) ?>">
            <input type="hidden" name="islem" value="sifirla">
            <input type="hidden" name="sezon" value="<?= $secili_sezon ?>">
            <button type="submit" class="btn-kucuk">İşaretleri sıfırla</button>
        </form>
    <?php endif; ?>
</section>
<?php endif; ?>

<!-- ================= ORTA BÖLÜM: oyuncular ve nerede izlenir | puan dağılımı ================= -->
<div class="film-govde">
    <section class="kart kutu-bolum">
        <?php if ($ekip['durum'] === 'tamam' && count($ekip['oyuncular']) > 0): ?>
            <h2>Oyuncular</h2>
            <?php $ekip_sadece_oyuncular = true; include 'parcalar/ekip.php'; ?>
        <?php endif; ?>

        <?php $tmdb_uyari_metin = 'Oyuncular, süre ve izleme platformları görünmüyor.'; include 'parcalar/tmdb_uyari.php'; ?>
        <?= nereDeIzlenirOlustur(izlemeSecenekleriGetir($k, $film), $film['baslik'], $justwatch_arama, $platformlar) ?>
    </section>

    <!-- Puan dağılımı: her puanı kaç üyenin verdiği (yatay çubuklar) -->
    <section class="kart kutu-bolum dagilim-kart" aria-labelledby="dagilim-baslik">
        <h2 id="dagilim-baslik">Üye puanları</h2>
        <?php if ($topluluk['oy'] === 0): ?>
            <p class="bos-not">Henüz kimse puan vermedi. İlk puanı sen ver!</p>
        <?php else: ?>
            <ol class="dagilim">
                <?php foreach ($topluluk['dagilim'] as $puan => $adet): ?>
                    <li>
                        <span class="dagilim-puan">★ <?= $puan ?></span>
                        <span class="dagilim-cubuk"><span style="width: <?= $topluluk['en_cok'] > 0 ? round($adet / $topluluk['en_cok'] * 100) : 0 ?>%"></span></span>
                        <span class="dagilim-adet"><?= $adet ?></span>
                    </li>
                <?php endforeach; ?>
            </ol>
            <p class="bos-not">Ortalama ★ <?= puanYaz($topluluk['ortalama']) ?> · <?= $topluluk['oy'] ?> oy</p>
        <?php endif; ?>
    </section>
</div>

<!-- ================= BENZER YAPIMLAR (TMDB önerileri) ================= -->
<?php if ($ekip['durum'] === 'tamam' && count($ekip['benzerler']) > 0): ?>
    <section class="kart kutu-bolum">
        <h2>Bunu sevenler bunları da sevdi</h2>
        <div class="tmdb-sonuclar">
            <?php foreach ($ekip['benzerler'] as $b): ?>
                <?php $b_anahtar = katalogAnahtariBul($katalog, $b['tur'], $b['id']); ?>
                <?= afisKartiOlustur('film.php?k=' . urlencode($b_anahtar), $b['baslik'], $b['poster'],
                        $b['tip'] . ($b['yil'] ? ' · ' . $b['yil'] : ''),
                        $kullanici !== null && rafaEklenmisMi($arsiv, $b_anahtar)) ?>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<!-- ================= ELEŞTİRİLER ================= -->
<section class="kart kutu-bolum" id="yorumlar">
    <div class="kart-ust">
        <h2>Üye eleştirileri <small>(<?= count($yorumlar) ?>)</small></h2>
    </div>

    <?php if ($kullanici !== null): ?>
        <details class="yorum-yaz" <?= $yorum_formu !== null ? 'open' : '' ?>>
            <summary><?= $benim_yorumum !== null ? '✎ Eleştirini düzenle' : '✎ Eleştiri yaz' ?></summary>
            <?php if ($yorum_formu !== null): ?>
                <?php foreach ($yorum_formu['hatalar'] as $hata): ?>
                    <p class="alan-hata"><?= guvenli($hata) ?></p>
                <?php endforeach; ?>
            <?php endif; ?>
            <form action="yorum.php" method="post" class="yorum-form">
                <?= csrfAlani() ?>
                <input type="hidden" name="islem" value="kaydet">
                <input type="hidden" name="k" value="<?= guvenli($k) ?>">
                <label class="alan">
                    <span>Başlık</span>
                    <input type="text" name="baslik" maxlength="100" value="<?= guvenli($yorum_veri['baslik']) ?>" required>
                </label>
                <label class="alan">
                    <span>Eleştirin <small>(20-2000 karakter)</small></span>
                    <textarea name="metin" rows="5" maxlength="2000" required><?= guvenli($yorum_veri['metin']) ?></textarea>
                </label>
                <label class="onay-kutusu">
                    <input type="checkbox" name="spoiler" value="1" <?= $yorum_veri['spoiler'] ? 'checked' : '' ?>>
                    <span>Sürpriz bozan (spoiler) içeriyor</span>
                </label>
                <button type="submit" class="btn btn--ana">Yayınla</button>
            </form>
        </details>
    <?php else: ?>
        <p class="bos-not">Eleştiri yazmak için <a href="giris.php">giriş yap</a>.</p>
    <?php endif; ?>

    <?php if (count($yorumlar) === 0): ?>
        <?php $bos_mesaj = 'Bu yapım için henüz eleştiri yok. İlk eleştiriyi sen yaz!'; include 'parcalar/bos_durum.php'; ?>
    <?php endif; ?>

    <?php foreach ($yorumlar as $yorum): ?>
        <article class="yorum">
            <header class="yorum-ust">
                <?php if ($yorum['puan'] !== null): ?>
                    <span class="yorum-puan">★ <?= (int) $yorum['puan'] ?>/10</span>
                <?php endif; ?>
                <h3><?= guvenli($yorum['baslik']) ?></h3>
            </header>
            <p class="yorum-yazar">
                <a href="uye.php?u=<?= urlencode($yorum['kullanici_adi']) ?>"><?= guvenli($yorum['ad']) ?></a>
                · <?= date('d.m.Y', strtotime($yorum['olusturma'])) ?>
            </p>

            <?php if ($yorum['spoiler']): ?>
                <!-- Sürpriz bozan eleştiri kapalı gelir, okumak isteyen açar -->
                <details class="spoiler">
                    <summary>⚠ Sürpriz bozan içerik. Okumak için tıkla.</summary>
                    <p class="yorum-metin"><?= nl2br(guvenli($yorum['metin'])) ?></p>
                </details>
            <?php else: ?>
                <p class="yorum-metin"><?= nl2br(guvenli($yorum['metin'])) ?></p>
            <?php endif; ?>

            <footer class="yorum-alt">
                <span><?= (int) $yorum['faydali'] ?> kişi faydalı buldu</span>
                <?php if ($kullanici !== null && (int) $yorum['kullanici_id'] !== $kullanici['id']): ?>
                    <form action="yorum.php" method="post">
                        <?= csrfAlani() ?>
                        <input type="hidden" name="islem" value="oy">
                        <input type="hidden" name="k" value="<?= guvenli($k) ?>">
                        <input type="hidden" name="yorum_id" value="<?= (int) $yorum['id'] ?>">
                        <button type="submit" class="btn-kucuk <?= $yorum['oyladim'] ? 'btn-kucuk--secili' : '' ?>">
                            👍 <?= $yorum['oyladim'] ? 'Faydalı buldun' : 'Faydalı' ?>
                        </button>
                    </form>
                <?php elseif ($kullanici !== null): ?>
                    <form action="yorum.php" method="post" data-onay="Eleştirin silinsin mi?">
                        <?= csrfAlani() ?>
                        <input type="hidden" name="islem" value="sil">
                        <input type="hidden" name="k" value="<?= guvenli($k) ?>">
                        <input type="hidden" name="yorum_id" value="<?= (int) $yorum['id'] ?>">
                        <button type="submit" class="btn-kucuk">Sil</button>
                    </form>
                <?php endif; ?>
            </footer>
        </article>
    <?php endforeach; ?>
</section>

</div><!-- /.film-sayfa -->

<?php include 'parcalar/alt.php'; ?>
