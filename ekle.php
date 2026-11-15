<?php
/* ==========================================================
   FİLM RAFI - YENİ KAYIT EKLEME
   İki yoldan yapım seçilebilir:
     1. TMDB'de arama (GET ?q=...) → sonuçtan seçim (GET ?tmdb=movie-603)
     2. Hazır katalogdan seçim (açılır liste)
   Form POST ile gönderilince veriler doğrulanır ve rafa eklenir.
========================================================== */
$giris_zorunlu = true;        // yalnızca üyeler
require_once 'baslat.php';   // oturum, veritabanı, giriş kontrolü, $arsiv ve $katalog

/* Formda seçilebilecek yapımlar: katalog + TMDB'den seçilip henüz eklenmemiş "aday" yapımlar */
$form_katalog = $katalog + ($_SESSION['tmdb_aday'] ?? []);

$hatalar = [];
$tmdb_hata = null;

// Formda gösterilecek değerler (hata olursa kullanıcının seçimleri korunur)
$veri = [
    'katalog_id' => '',
    'durum'      => '',
    'puan'       => '',
    'not'        => '',
];

/* ---------- GET: arama ve seçim ---------- */
$arama = trim($_GET['q'] ?? '');
$arama_sonuclari = null;

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Öneri sayfasından ya da raftan gelen ön seçim
    $veri['katalog_id'] = trim($_GET['katalog'] ?? '');
    $veri['durum']      = isset($durumlar[$_GET['durum'] ?? '']) ? $_GET['durum'] : '';

    // 1. TMDB araması
    if ($arama !== '' && TMDB_API_ANAHTARI !== '') {
        if (mb_strlen($arama, 'UTF-8') < 2) {
            $tmdb_hata = 'Aramak için en az 2 harf yazın.';
        } else {
            $arama_sonuclari = tmdbAra($arama, $katalog, $tmdb_hata);
        }
    }

    // 2. Arama sonucundan bir yapım seçildi: ?tmdb=movie-603
    if (isset($_GET['tmdb']) && preg_match('/^(movie|tv)-(\d+)$/', $_GET['tmdb'], $eslesme)) {
        // Hazır katalogda varsa onun anahtarı, yoksa 'tmdb-movie-603' biçimi
        $anahtar = katalogAnahtariBul($form_katalog, $eslesme[1], (int) $eslesme[2]);

        if (!isset($form_katalog[$anahtar])) {
            $yapim = tmdbYapimGetir($eslesme[1], (int) $eslesme[2], $tmdb_tur_raf, $sirt_renkleri, $tmdb_hata);
            if ($yapim !== null) {
                $_SESSION['tmdb_aday'][$anahtar] = $yapim;
                $form_katalog[$anahtar] = $yapim;
            }
        }
        if (isset($form_katalog[$anahtar])) {
            $veri['katalog_id'] = $anahtar;
        }
    }
}

/* ---------- POST: kaydet ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    /* 1. Form verilerini al ve baştaki/sondaki boşlukları temizle */
    $veri['katalog_id'] = trim($_POST['katalog_id'] ?? '');
    $veri['durum']      = trim($_POST['durum'] ?? '');
    $veri['puan']       = trim($_POST['puan'] ?? '');
    $veri['not']        = trim($_POST['not'] ?? '');

    /* 2. PHP tarafında doğrula (önce CSRF jetonu) */
    $hatalar = csrfDogrula() ? [] : ['csrf' => 'Oturum süresi dolmuş olabilir, formu tekrar gönderin.'];
    $hatalar += formuDogrula($veri, $form_katalog, $durumlar, $arsiv);

    /* 3. Hata yoksa kaydı oluşturup veritabanına ekle */
    if (count($hatalar) === 0) {
        // TMDB'den seçilen yapım artık kalıcı olarak kataloğa geçer
        if (isset($_SESSION['tmdb_aday'][$veri['katalog_id']])) {
            tmdbYapimKaydet($pdo, $veri['katalog_id'], $_SESSION['tmdb_aday'][$veri['katalog_id']]);
            unset($_SESSION['tmdb_aday'][$veri['katalog_id']]);
        }

        $puan = $veri['puan'] === '' ? null : (int) $veri['puan'];
        $yeni_id = kayitEkle($pdo, $kullanici['id'], $veri['katalog_id'], $veri['durum'], $puan, $veri['not'], $form_katalog);

        bildirimAyarla('basari', '"' . $form_katalog[$veri['katalog_id']]['baslik'] . '" rafa dizildi.');
        yonlendir('index.php?yeni=' . $yeni_id . '#kaset-' . $yeni_id);
    }
}

/* TMDB aramasından seçilmiş bir yapım varsa önizleme kartında gösterilir */
$secilen = null;
if ((isset($_GET['tmdb']) || str_starts_with($veri['katalog_id'], 'tmdb-')) && isset($form_katalog[$veri['katalog_id']])) {
    $secilen = $form_katalog[$veri['katalog_id']] + ['yerel' => '', 'ozet' => ''];
}

$sayfa_basligi = 'Rafa Kaset Ekle';
include 'parcalar/ust.php';
?>

<section class="form-sayfasi">
    <div class="form-baslik">
        <a href="index.php" class="geri">← Raflara dön</a>
        <h1>Rafa Kaset Ekle</h1>
        <p>İstediğin filmi ya da diziyi ara; afiş, konu, tür ve fragman otomatik gelir. Sen yalnızca durumunu, puanını ve notunu gir.</p>
    </div>

    <!-- ================= 1. TMDB ARAMASI (GET) ================= -->
    <div class="form-kart arama-karti">
        <?php if (TMDB_API_ANAHTARI === ''): ?>
            <p class="soluk">Film aramak için TMDB anahtarı gerekli (README → "TMDB API anahtarı"). Şimdilik aşağıdaki hazır katalogdan seçebilirsin.</p>
        <?php else: ?>
            <form class="tmdb-arama" action="ekle.php" method="get">
                <label for="q">Film ya da dizi ara</label>
                <div class="tmdb-arama-satir">
                    <input type="search" id="q" name="q" value="<?= guvenli($arama) ?>" placeholder="Ör. Yüzüklerin Efendisi, Dune, Behzat Ç...">
                    <button type="submit" class="btn btn--ana">Ara</button>
                </div>
            </form>

            <?php if ($tmdb_hata !== null): ?>
                <p class="alan-hata"><?= guvenli($tmdb_hata) ?></p>
            <?php endif; ?>

            <?php if ($arama_sonuclari !== null): ?>
                <?php if (count($arama_sonuclari) === 0): ?>
                    <p class="soluk">"<?= guvenli($arama) ?>" için sonuç bulunamadı.</p>
                <?php else: ?>
                    <div class="tmdb-sonuclar">
                        <?php foreach ($arama_sonuclari as $sonuc): ?>
                            <?php $rafta = rafaEklenmisMi($arsiv, $sonuc['anahtar']); ?>
                            <a class="tmdb-sonuc <?= $rafta ? 'tmdb-sonuc--rafta' : '' ?> <?= $veri['katalog_id'] === $sonuc['anahtar'] ? 'tmdb-sonuc--secili' : '' ?>"
                               href="<?= $rafta ? '#' : 'ekle.php?q=' . urlencode($arama) . '&amp;tmdb=' . $sonuc['tur'] . '-' . $sonuc['id'] . '#form' ?>">
                                <?php if ($sonuc['poster'] !== null): ?>
                                    <img src="<?= guvenli($sonuc['poster']) ?>" alt="" loading="lazy">
                                <?php else: ?>
                                    <span class="tmdb-afis-yok">VHS</span>
                                <?php endif; ?>
                                <strong><?= guvenli($sonuc['baslik']) ?></strong>
                                <small><?= guvenli($sonuc['tip']) ?><?= $sonuc['yil'] ? ' · ' . $sonuc['yil'] : '' ?></small>
                                <span class="tmdb-sonuc-durum"><?= $rafta ? 'Rafta' : 'Seç →' ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                    <p class="nerede-not">Arama sonuçları <a href="https://www.themoviedb.org" target="_blank" rel="noopener">TMDB</a>'den gelir.</p>
                <?php endif; ?>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <?php if (count($hatalar) > 0): ?>
        <div class="bildirim bildirim--hata" role="alert">
            <div>
                <strong>Kaset rafa eklenemedi. Lütfen şunları düzeltin:</strong>
                <ul>
                    <?php foreach ($hatalar as $hata): ?>
                        <li><?= guvenli($hata) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    <?php endif; ?>

    <!-- ================= 2. KAYIT FORMU (POST) ================= -->
    <!-- novalidate: tarayıcı kontrolünü kapatır, doğrulamayı PHP yapar -->
    <form class="form-kart" id="form" action="ekle.php" method="post" novalidate>
        <?= csrfAlani() ?>
        <?php if (isset($hatalar['csrf'])): ?>
            <p class="alan-hata"><?= guvenli($hatalar['csrf']) ?></p>
        <?php endif; ?>

        <?php if ($secilen !== null): ?>
            <!-- TMDB'den seçilen yapımın önizlemesi -->
            <input type="hidden" name="katalog_id" value="<?= guvenli($veri['katalog_id']) ?>">
            <div class="secilen-yapim">
                <div class="secilen-kapak"><?= kapakOlustur($veri['katalog_id'], $secilen) ?></div>
                <div>
                    <p class="bilgi-ust"><?= guvenli($secilen['tip']) ?> · <?= guvenli($secilen['yil']) ?> · <?= guvenli($secilen['kategori']) ?> rafı</p>
                    <h2><?= guvenli($secilen['baslik']) ?></h2>
                    <?php if ($secilen['yerel'] !== ''): ?><p class="bilgi-yerel"><?= guvenli($secilen['yerel']) ?></p><?php endif; ?>
                    <?php if ($secilen['ozet'] !== ''): ?>
                        <p class="secilen-ozet"><?= guvenli(mb_strimwidth($secilen['ozet'], 0, 260, '…', 'UTF-8')) ?></p>
                    <?php endif; ?>
                    <p class="nerede-not"><?= ($secilen['fragman'] ?? '') !== '' ? '▶ Fragman bulundu' : 'Bu yapım için fragman bulunamadı (TV mavi ekran gösterir)' ?></p>
                    <a href="ekle.php" class="geri">↺ Başka bir yapım seç</a>
                </div>
            </div>
            <?php if (isset($hatalar['katalog_id'])): ?>
                <p class="alan-hata"><?= guvenli($hatalar['katalog_id']) ?></p>
            <?php endif; ?>

        <?php else: ?>
            <!-- Hazır katalogdan seçim: türlere göre gruplanmış -->
            <div class="alan <?= isset($hatalar['katalog_id']) ? 'alan--hata' : '' ?>">
                <label for="katalog_id">Ya da hazır katalogdan seç <span class="zorunlu">*</span></label>
                <select id="katalog_id" name="katalog_id">
                    <option value="">-- Katalogdan bir yapım seçin --</option>
                    <?php foreach ($kategoriler as $kategori): ?>
                        <optgroup label="<?= guvenli($kategori) ?>">
                            <?php foreach ($katalog as $anahtar => $film): ?>
                                <?php if ($film['kategori'] !== $kategori) continue; ?>
                                <?php $rafta = rafaEklenmisMi($arsiv, $anahtar); ?>
                                <option value="<?= guvenli($anahtar) ?>"
                                    <?= $veri['katalog_id'] === $anahtar ? 'selected' : '' ?>
                                    <?= $rafta ? 'disabled' : '' ?>>
                                    <?= guvenli($film['baslik']) ?> (<?= $film['yil'] ?>, <?= $film['tip'] ?>)<?= $rafta ? ' — rafta' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </optgroup>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($hatalar['katalog_id'])): ?>
                    <p class="alan-hata"><?= guvenli($hatalar['katalog_id']) ?></p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- Durum: radyo düğmeleri -->
        <fieldset class="alan <?= isset($hatalar['durum']) ? 'alan--hata' : '' ?>">
            <legend>İzleme durumu <span class="zorunlu">*</span></legend>
            <div class="secenekler">
                <?php foreach ($durumlar as $anahtar => $ad): ?>
                    <label class="secenek secenek--<?= $anahtar ?>">
                        <input type="radio" name="durum" value="<?= $anahtar ?>" <?= $veri['durum'] === $anahtar ? 'checked' : '' ?>>
                        <span><?= guvenli($ad) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
            <?php if (isset($hatalar['durum'])): ?>
                <p class="alan-hata"><?= guvenli($hatalar['durum']) ?></p>
            <?php endif; ?>
        </fieldset>

        <!-- Puan -->
        <div class="alan alan--dar <?= isset($hatalar['puan']) ? 'alan--hata' : '' ?>">
            <label for="puan">Puan</label>
            <select id="puan" name="puan">
                <option value="">Puan vermedim</option>
                <?php for ($i = 10; $i >= 1; $i--): ?>
                    <option value="<?= $i ?>" <?= $veri['puan'] === (string) $i ? 'selected' : '' ?>>★ <?= $i ?> / 10</option>
                <?php endfor; ?>
            </select>
            <?php if (isset($hatalar['puan'])): ?>
                <p class="alan-hata"><?= guvenli($hatalar['puan']) ?></p>
            <?php endif; ?>
        </div>

        <!-- Not -->
        <div class="alan <?= isset($hatalar['not']) ? 'alan--hata' : '' ?>">
            <label for="not">Notun <small>(isteğe bağlı, en fazla 200 karakter)</small></label>
            <textarea id="not" name="not" rows="3" placeholder="Ör. 3. sezonda kaldım, final sahnesi çok iyiydi..."><?= guvenli($veri['not']) ?></textarea>
            <?php if (isset($hatalar['not'])): ?>
                <p class="alan-hata"><?= guvenli($hatalar['not']) ?></p>
            <?php endif; ?>
        </div>

        <div class="form-alt">
            <a href="index.php" class="btn btn--ikincil">Vazgeç</a>
            <button type="submit" class="btn btn--ana">Rafa Diz</button>
        </div>
    </form>
</section>

<?php include 'parcalar/alt.php'; ?>
