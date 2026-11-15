<?php
/* ==========================================================
   FİLM RAFI - ANA SAYFA
   Görevleri: kayıtları raflarda listelemek, filtrelemek,
   sayaçları göstermek ve seçilen kasetin kapağını açmak.
========================================================== */
require_once 'baslat.php';   // oturum, veritabanı, giriş kontrolü, $arsiv ve $katalog


/* --- 1. Filtre değerlerini GET ile al ve doğrula --- */
$secili_kategori = trim($_GET['kategori'] ?? '');
if (!in_array($secili_kategori, $kategoriler, true)) {
    $secili_kategori = '';   // listede olmayan kategori gelirse yok say
}

$secili_durum = trim($_GET['durum'] ?? '');
if ($kullanici === null) {
    unset($siralamalar['puan']);   // misafirde puan yok, puana göre sıralama da yok
}
// "rafim" = yalnızca üyenin kendi rafındaki kasetler
$sadece_rafim = $kullanici !== null && $secili_durum === 'rafim';
if ((!isset($durumlar[$secili_durum]) && !$sadece_rafim) || $kullanici === null) {
    $secili_durum = '';
}

$arama = trim($_GET['q'] ?? '');

$secili_siralama = trim($_GET['sirala'] ?? 'eklenme');
if (!isset($siralamalar[$secili_siralama])) {
    $secili_siralama = 'eklenme';
}

$filtre_var = ($secili_kategori !== '' || $secili_durum !== '' || $arama !== '');

/* --- 2. Kayıtları süz ve sayaçları hesapla --- */
/* Üye: kendi kasetleri + katalogdaki diğer kasetler (katalogRafi).
   Durum filtresi ya da "Sadece rafımdakiler" seçilince yalnızca kendi kasetleri. */
$kaynak = $secili_durum === '' ? katalogRafi($arsiv, $katalog) : $arsiv;
$gosterilecek = kayitlariFiltrele($kaynak, $secili_kategori, $sadece_rafim ? '' : $secili_durum, $arama);
$gosterilecek = kayitlariSirala($gosterilecek, $secili_siralama);
$sayac = istatistikHesapla($arsiv, $durumlar);

/* Üyeyse: takip ettiklerinin son 4 hareketi (ana sayfadaki küçük akış) */
$son_akis = $kullanici !== null ? akisGetir($pdo, $kullanici['id'], 4) : [];

/* --- Ana sayfa vitrini: filtre yokken rafların üstünde gösterilir --- */
$ana_sayfa = !$filtre_var;
$one_cikanlar = $vizyondakiler = $en_iyi_10 = $devam_et = [];
if ($ana_sayfa) {
    // Öne çıkanlar: haftanın popülerlerinden sahne görseli olan ilk 5
    $one_cikanlar  = array_slice(array_values(array_filter(kesfetListesi('populer'), fn($y) => $y['arka'] !== null)), 0, 5);
    $vizyondakiler = kesfetListesi('vizyon');
    $en_iyi_10     = enIyilerListesi($pdo, $katalog, 10, 3)['liste'];
    $devam_et      = $kullanici !== null ? devamEdilecekler($pdo, $kullanici['id'], $arsiv, $katalog) : [];
}

/* --- 3. Kapak penceresi: ?film=ID varsa o kaydı bul --- */
$acik_kayit = null;
if (isset($_GET['film'])) {
    $acik_kayit = kayitBul($arsiv, (int) $_GET['film']);
}

/* Yeni eklenen kasetin rafta parlaması için */
$yeni_id = (int) ($_GET['yeni'] ?? 0);

$sayfa_basligi = 'Raflar';
include 'parcalar/ust.php';
?>

<?php if ($ana_sayfa): ?>
    <?php $tmdb_uyari_metin = 'Öne çıkanlar ve vizyondaki filmler görünmüyor.'; include 'parcalar/tmdb_uyari.php'; ?>
    <?php include 'parcalar/vitrin.php'; ?>
<?php endif; ?>

<!-- ================= TABELA: uygulama adı, açıklama ve sayaçlar ================= -->
<section class="tabela">
    <div class="tabela-yazi">
        <h1>Film Rafı</h1>
<?php if ($kullanici !== null): ?>
        <p>Kişisel VHS arşivin. İzlediğin, izlemekte olduğun ve sıraya koyduğun film ve dizileri raflara diz, kapağa göz at, fragmanı eski tüplü televizyonda izle.</p>
<?php else: ?>
        <p>Film ve dizi rehberi, 80'lerin VHS ruhuyla. Raflardaki kasetlere göz at, film sayfalarında puanları ve eleştirileri oku, fragmanı eski tüplü televizyonda izle. Kendi arşivini tutmak istersen sağ üstten giriş yap.</p>
<?php endif; ?>
    </div>

<?php if ($kullanici === null): ?>
    <!-- Misafir sayaçları: kişisel bilgi yok, yalnızca katalogdaki kasetler -->
    <?php
    $film_sayisi = count(array_filter($kaynak, fn($k) => $k['tip'] === 'Film'));
    ?>
    <dl class="sayaclar">
        <div class="sayac"><dt>Rafta</dt><dd><?= count($kaynak) ?></dd></div>
        <div class="sayac"><dt>Film</dt><dd><?= $film_sayisi ?></dd></div>
        <div class="sayac"><dt>Dizi</dt><dd><?= count($kaynak) - $film_sayisi ?></dd></div>
        <div class="sayac"><dt>Raf</dt><dd><?= count($kategoriler) ?></dd></div>
    </dl>
<?php else: ?>
    <dl class="sayaclar">
        <div class="sayac">
            <dt>Rafta</dt>
            <dd><?= $sayac['toplam'] ?></dd>
        </div>
        <?php foreach ($durumlar as $anahtar => $ad): ?>
            <div class="sayac sayac--<?= $anahtar ?>">
                <dt><?= guvenli($ad) ?></dt>
                <dd><?= $sayac[$anahtar] ?></dd>
            </div>
        <?php endforeach; ?>
        <div class="ilerleme" title="Tamamlanan kasetlerin oranı">
            <span>Arşiv %<?= $sayac['yuzde'] ?> tamamlandı</span>
            <div class="ilerleme-cubuk"><div style="width: <?= $sayac['yuzde'] ?>%"></div></div>
        </div>
    </dl>
<?php endif; ?>
</section>

<?php if (count($son_akis) > 0): ?>
    <!-- ================= TAKİP ETTİKLERİNDEN (son 4 hareket) ================= -->
    <section class="kart akis-ozet">
        <div class="kart-ust">
            <h2>Takip ettiklerinden</h2>
            <a href="akis.php" class="film-sayfasi-link">Tüm akış →</a>
        </div>
        <ol class="akis">
            <?php foreach ($son_akis as $oge): ?>
                <?php include 'parcalar/akis_ogesi.php'; ?>
            <?php endforeach; ?>
        </ol>
    </section>
<?php endif; ?>

<!-- ================= FİLTRE ÇUBUĞU (GET) ================= -->
<form class="filtre" action="index.php" method="get">
    <?php if ($arama !== ''): ?>
        <input type="hidden" name="q" value="<?= guvenli($arama) ?>">
    <?php endif; ?>

    <label>
        <span>Tür</span>
        <select name="kategori">
            <option value="">Tüm türler</option>
            <?php foreach ($kategoriler as $kategori): ?>
                <option value="<?= guvenli($kategori) ?>" <?= $kategori === $secili_kategori ? 'selected' : '' ?>>
                    <?= guvenli($kategori) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>

<?php if ($kullanici !== null): ?>
    <label>
        <span>Durum</span>
        <select name="durum">
            <option value="">Tüm katalog</option>
            <option value="rafim" <?= $sadece_rafim ? 'selected' : '' ?>>Sadece rafımdakiler</option>
            <?php foreach ($durumlar as $anahtar => $ad): ?>
                <option value="<?= $anahtar ?>" <?= $anahtar === $secili_durum ? 'selected' : '' ?>><?= guvenli($ad) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
<?php endif; ?>

    <label>
        <span>Sırala</span>
        <select name="sirala">
            <?php foreach ($siralamalar as $anahtar => $ad): ?>
                <option value="<?= $anahtar ?>" <?= $anahtar === $secili_siralama ? 'selected' : '' ?>><?= guvenli($ad) ?></option>
            <?php endforeach; ?>
        </select>
    </label>

    <button type="submit" class="btn btn--ikincil">Uygula</button>

    <?php if ($filtre_var): ?>
        <p class="filtre-ozet">
            <?= count($gosterilecek) ?> kaset bulundu
            <?php if ($arama !== ''): ?> · "<strong><?= guvenli($arama) ?></strong>"<?php endif; ?>
            <a href="index.php" class="filtre-temizle">Filtreyi temizle ✕</a>
        </p>
    <?php endif; ?>

    <div class="filtre-eylemler">
        <a href="oneri.php" class="btn btn--ikincil" title="Tercihlerine göre öneri al">🍿 Bu akşam ne izlesem?</a>
        <a href="ekle.php" class="btn btn--ana">+ Rafa Kaset Ekle</a>
    </div>
</form>

<!-- ================= RAFLAR ================= -->
<?php if ($kullanici !== null && $secili_durum === ''): ?>
    <!-- Üyeye: renkli kasetler kendi rafı, soluk olanlar katalog -->
    <p class="raf-aciklama"><span class="ornek-renkli"></span> Renkli kasetler senin rafında
        <span class="ornek-soluk"></span> soluk olanlar katalogda; üstüne gelince canlanır.</p>
<?php endif; ?>
<section class="raflar <?= $kullanici !== null ? 'raflar--uye' : '' ?>" aria-label="Film rafları">
    <?php $gosterilen_raf = 0; ?>

    <?php foreach ($kategoriler as $kategori): ?>
        <?php
        // Kategori filtresi seçildiyse diğer rafları atla
        if ($secili_kategori !== '' && $kategori !== $secili_kategori) {
            continue;
        }

        // Bu rafa ait kasetleri ayır
        $raftakiler = [];
        foreach ($gosterilecek as $kayit) {
            if ($kayit['kategori'] === $kategori) {
                $raftakiler[] = $kayit;
            }
        }

        // Durum/arama filtresi varken boş rafları gösterme
        if (count($raftakiler) === 0 && ($secili_durum !== '' || $arama !== '')) {
            continue;
        }
        $gosterilen_raf++;
        ?>

        <div class="raf">
            <h2 class="raf-etiket">
                <?= guvenli($kategori) ?>
                <small><?= count($raftakiler) ?> kaset</small>
            </h2>

            <div class="raf-ic">
                <?php foreach ($raftakiler as $kayit): ?>
                    <?php
                    $renk = $katalog[$kayit['katalog_id']]['renk'] ?? '#555';
                    // Sırtta kısa ad varsa o yazılır (ör. "Lord of the Rings")
                    $sirt_adi = $katalog[$kayit['katalog_id']]['sirt'] ?? $kayit['baslik'];
                    ?>
                    <?php
                    // Rafındaki kaset kapak penceresini açar; katalog kaseti (id 0) film sayfasına gider
                    $kaset_adresi = $kayit['id'] > 0
                        ? adresOlustur('index.php', ['film' => $kayit['id']])
                        : 'film.php?k=' . urlencode($kayit['katalog_id']);
                    ?>
                    <a <?= $kayit['id'] > 0 ? 'id="kaset-' . $kayit['id'] . '"' : '' ?>
                       class="vhs <?= $kayit['id'] === $yeni_id ? 'vhs--yeni' : '' ?> <?= $kayit['id'] === 0 ? 'vhs--katalog' : '' ?>"
                       href="<?= guvenli($kaset_adresi) ?>"
                       style="--renk: <?= guvenli($renk) ?>"
                       title="<?= guvenli($kayit['baslik']) ?>"
                       data-ses="tik">
                        <span class="vhs-ust">
                            <span class="vhs-logo">VHS</span>
                            <?= $kayit['puan'] !== null ? '<span class="vhs-puan">★' . $kayit['puan'] . '</span>' : '' ?>
                        </span>
                        <span class="vhs-baslik <?= mb_strlen($sirt_adi, 'UTF-8') > 13 ? 'vhs-baslik--uzun' : '' ?>" lang="en"><?= guvenli($sirt_adi) ?></span>
                        <?= durumRozetiOlustur($kayit['durum'], $durumlar) ?>
                    </a>
                <?php endforeach; ?>

                <?php if (!$filtre_var || $secili_kategori !== ''): ?>
                    <!-- Boş yuva: rafa yeni kaset eklemeye götürür -->
                    <a class="vhs vhs--bos" href="ekle.php" title="Bu rafa kaset ekle">
                        <span>+</span>
                    </a>
                <?php endif; ?>
            </div>
            <div class="raf-tahta"></div>
        </div>
    <?php endforeach; ?>

    <?php if ($gosterilen_raf === 0): ?>
        <?php
        $bos_mesaj = $sadece_rafim && count($arsiv) === 0
            ? 'Rafın henüz boş. Bir kasete tıkla, "Rafıma ekle" ile arşivini kurmaya başla.'
            : 'Bu ölçütlere uyan kaset yok.';
        $bos_link = ['index.php', 'Tüm rafları göster'];
        include 'parcalar/bos_durum.php';
        ?>
    <?php endif; ?>
</section>

<?php if ($acik_kayit !== null): ?>
    <?php
    $film  = $katalog[$acik_kayit['katalog_id']] ?? [];
    $kapat_adresi = adresOlustur('index.php', ['film' => null]);
    ?>
    <!-- ================= KAPAK PENCERESİ (?film=ID ile PHP tarafından açılır) ================= -->
    <div class="perde" role="dialog" aria-modal="true" aria-labelledby="pencere-baslik">
        <a class="perde-kapat" href="<?= guvenli($kapat_adresi) ?>" data-kapat aria-label="Kapat"></a>

        <article class="pencere">
            <a class="pencere-x" href="<?= guvenli($kapat_adresi) ?>" aria-label="Kapat">✕</a>


            <div class="kapak-sutun">
                <!-- Kapak resmi varsa resim, yoksa CSS ile çizilmiş VHS kapağı -->
                <?= kapakOlustur($acik_kayit['katalog_id'], $film) ?>

                <a class="fragman-btn" href="izle.php?id=<?= $acik_kayit['id'] ?>" data-ses="kaset">▶ Fragmana Git</a>
            </div>

            <div class="bilgi-kart">
                <p class="bilgi-ust"><?= guvenli($acik_kayit['tip']) ?> · <?= guvenli($acik_kayit['yil']) ?> · <?= guvenli($acik_kayit['kategori']) ?></p>
                <h2 id="pencere-baslik" lang="en"><?= guvenli($acik_kayit['baslik']) ?></h2>
                <a class="film-sayfasi-link" href="film.php?k=<?= urlencode($acik_kayit['katalog_id']) ?>">Film sayfası: puanlar, eleştiriler, benzerleri →</a>
                <?php
                // Dizi ise bölüm ilerlemesi (TMDB'den sezonlar, veritabanından izlenen bölümler)
                if ($kullanici !== null && ($film['tmdb'][0] ?? '') === 'tv') {
                    $pencere_sezonlar = diziSezonlari((int) $film['tmdb'][1]) ?? [];
                    $pencere_ilerleme = bolumIlerlemesi($pencere_sezonlar, izlenenBolumler($pdo, $kullanici['id'], $acik_kayit['katalog_id']));
                }
                ?>
                <?php if (isset($pencere_ilerleme) && $pencere_ilerleme['toplam'] > 0): ?>
                    <a class="pencere-bolum" href="film.php?k=<?= urlencode($acik_kayit['katalog_id']) ?>#bolumler">
                        <span class="ilerleme-cubuk"><span style="width: <?= $pencere_ilerleme['yuzde'] ?>%"></span></span>
                        <?= $pencere_ilerleme['izlenen'] ?>/<?= $pencere_ilerleme['toplam'] ?> bölüm
                        <?= $pencere_ilerleme['siradaki'] !== null ? '· Sıradaki ' . bolumKodu(...$pencere_ilerleme['siradaki']) : '· Bitti!' ?>
                    </a>
                <?php endif; ?>
                <?php if (!empty($film['yerel'])): ?>
                    <p class="bilgi-yerel"><?= guvenli($film['yerel']) ?></p>
                <?php endif; ?>

<?php if ($kullanici !== null): ?>
                <div class="bilgi-rozetler">
                    <?= durumRozetiOlustur($acik_kayit['durum'], $durumlar) ?>
                    <?= puanRozetiOlustur($acik_kayit['puan']) ?>
                </div>
<?php endif; ?>

                <?php if (!empty($film['ozet'])): ?>
                    <h3>Konusu</h3>
                    <p class="bilgi-ozet"><?= guvenli($film['ozet']) ?></p>
                <?php endif; ?>

                <!-- Yönetmen, süre ve oyuncular (TMDB); isimler kişi sayfasına gider -->
                <?php $ekip = tmdbEkipGetir($acik_kayit['katalog_id'], $film); include 'parcalar/ekip.php'; ?>

<?php if ($kullanici !== null): ?>
                <h3>Notum</h3>
                <p class="bilgi-not"><?= $acik_kayit['not'] !== '' ? guvenli($acik_kayit['not']) : '<em>Not eklenmemiş.</em>' ?></p>
<?php endif; ?>

                <!-- Nerede izlenir? JustWatch ve platform aramaları -->
                <?= nereDeIzlenirOlustur(izlemeSecenekleriGetir($acik_kayit['katalog_id'], $film), $acik_kayit['baslik'], $justwatch_arama, $platformlar) ?>

<?php if ($kullanici !== null): ?>
                <p class="bilgi-tarih">Rafa eklenme: <?= guvenli($acik_kayit['eklenme']) ?> · Kaset #<?= $acik_kayit['id'] ?></p>

                <!-- Güncelleme formu: POST ile guncelle.php'ye gönderilir -->
                <details class="guncelle">
                    <summary>✎ Durumu, puanı veya notu güncelle</summary>
                    <form action="guncelle.php" method="post" class="guncelle-form">
                        <?= csrfAlani() ?>
                        <input type="hidden" name="id" value="<?= $acik_kayit['id'] ?>">

                        <div class="secenekler">
                            <?php foreach ($durumlar as $anahtar => $ad): ?>
                                <label class="secenek secenek--<?= $anahtar ?>">
                                    <input type="radio" name="durum" value="<?= $anahtar ?>" <?= $acik_kayit['durum'] === $anahtar ? 'checked' : '' ?>>
                                    <span><?= guvenli($ad) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>

                        <select name="puan" aria-label="Puan">
                            <option value="">Puan vermedim</option>
                            <?php for ($i = 10; $i >= 1; $i--): ?>
                                <option value="<?= $i ?>" <?= $acik_kayit['puan'] === $i ? 'selected' : '' ?>>★ <?= $i ?> / 10</option>
                            <?php endfor; ?>
                        </select>

                        <textarea name="not" rows="2" maxlength="200" aria-label="Not"><?= guvenli($acik_kayit['not']) ?></textarea>

                        <button type="submit" class="btn btn--ana">Kaydet</button>
                    </form>
                </details>

                <!-- Silme işlemi POST ile sil.php'ye gönderilir -->
                <form action="sil.php" method="post" data-onay="'<?= guvenli($acik_kayit['baslik']) ?>' rafınızdan kaldırılsın mı?">
                    <?= csrfAlani() ?>
                    <input type="hidden" name="id" value="<?= $acik_kayit['id'] ?>">
                    <button type="submit" class="btn btn--tehlike">Raftan Kaldır</button>
                </form>
<?php else: ?>
                <!-- Misafir: düzenleme yok, kendi rafına ekleme daveti var -->
                <div class="misafir-davet">
                    <p>İzlediklerini işaretlemek, puan ve not vermek için bu kaseti kendi rafına ekle.</p>
                    <a class="btn btn--ana" href="ekle.php?katalog=<?= urlencode($acik_kayit['katalog_id']) ?>">+ Kendi rafıma ekle</a>
                </div>
<?php endif; ?>
            </div>
        </article>
    </div>
<?php endif; ?>

<?php include 'parcalar/alt.php'; ?>
