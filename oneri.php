<?php
/* ==========================================================
   FİLM RAFI - "BU AKŞAM NE İZLESEM?"
   Kullanıcı ne tür bir şey izlemek istediğini seçer (GET formu).
   Site, tercihlere uyan yapımları kullanıcının verdiği puanlara
   göre sıralayıp önerir. İstenirse uyanlar arasından rastgele seçer.
========================================================== */
require_once 'baslat.php';   // oturum, veritabanı, giriş kontrolü, $arsiv ve $katalog

/* --- 1. Tercihleri GET ile al; listede olmayan değerleri "fark etmez" say --- */
$tercih = [
    'kategori' => trim($_GET['kategori'] ?? ''),
    'tip'      => trim($_GET['tip'] ?? ''),
    'donem'    => trim($_GET['donem'] ?? 'hepsi'),
    'kaynak'   => trim($_GET['kaynak'] ?? 'hepsi'),
    'yarim'    => isset($_GET['yarim']),
];
if (!in_array($tercih['kategori'], $kategoriler, true)) { $tercih['kategori'] = ''; }
if (!isset($tipler[$tercih['tip']]))                    { $tercih['tip'] = ''; }
if (!isset($donemler[$tercih['donem']]))                { $tercih['donem'] = 'hepsi'; }
if (!isset($kaynaklar[$tercih['kaynak']]))              { $tercih['kaynak'] = 'hepsi'; }

/* Misafirin kişisel rafı yoktur: öneriler tüm katalogdan gelir */
if ($kullanici === null) {
    $kaynaklar = ['hepsi' => 'Tüm katalogdan'];
    $tercih['kaynak'] = 'hepsi';
    $tercih['yarim']  = false;
}
$oneri_arsivi = $kullanici !== null ? $arsiv : [];

/* Form gönderildi mi? ("bul" düğmesine basılınca URL'de ?bul=... olur) */
$arandi = isset($_GET['bul']);
$sansa_birak = ($_GET['bul'] ?? '') === 'sans';

/* --- 2. Önerileri hesapla --- */
$oneriler = [];
if ($arandi) {
    $oneriler = oneriBul($oneri_arsivi, $katalog, $kategoriler, $durumlar, $tercih);

    // "Şansıma bırak": uyanlar arasından rastgele birini en üste al
    if ($sansa_birak && count($oneriler) > 1) {
        $secilen = array_rand($oneriler);
        $oneriler = [$oneriler[$secilen]];
    }
}

$ana_oneri   = $oneriler[0] ?? null;
$alternatifler = array_slice($oneriler, 1, 3);

$sayfa_basligi = 'Bu Akşam Ne İzlesem?';
include 'parcalar/ust.php';
?>

<section class="oneri-sayfasi">
    <div class="form-baslik">
        <a href="index.php" class="geri">← Raflara dön</a>
        <h1>Bu Akşam Ne İzlesem?</h1>
        <p>Canının ne çektiğini seç. Rafındaki puanlarına bakıp sana en uygun kaseti bulayım.</p>
    </div>

    <!-- Tercih formu: GET yöntemi, sonuç adresi paylaşılabilir -->
    <form class="form-kart oneri-form" action="oneri.php#sonuc" method="get">

        <fieldset class="alan">
            <legend>Hangi tür?</legend>
            <div class="secenekler">
                <label class="secenek">
                    <input type="radio" name="kategori" value="" <?= $tercih['kategori'] === '' ? 'checked' : '' ?>>
                    <span>Fark etmez</span>
                </label>
                <?php foreach ($kategoriler as $kategori): ?>
                    <label class="secenek">
                        <input type="radio" name="kategori" value="<?= guvenli($kategori) ?>" <?= $tercih['kategori'] === $kategori ? 'checked' : '' ?>>
                        <span><?= guvenli($kategori) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </fieldset>

        <div class="oneri-satir">
            <fieldset class="alan">
                <legend>Film mi, dizi mi?</legend>
                <div class="secenekler">
                    <label class="secenek">
                        <input type="radio" name="tip" value="" <?= $tercih['tip'] === '' ? 'checked' : '' ?>>
                        <span>Fark etmez</span>
                    </label>
                    <?php foreach ($tipler as $anahtar => $ad): ?>
                        <label class="secenek">
                            <input type="radio" name="tip" value="<?= $anahtar ?>" <?= $tercih['tip'] === $anahtar ? 'checked' : '' ?>>
                            <span><?= guvenli($ad) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </fieldset>

            <div class="alan">
                <label for="donem">Dönem</label>
                <select id="donem" name="donem">
                    <?php foreach ($donemler as $anahtar => $ad): ?>
                        <option value="<?= $anahtar ?>" <?= $tercih['donem'] === $anahtar ? 'selected' : '' ?>><?= guvenli($ad) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="oneri-satir">
            <div class="alan">
                <label for="kaynak">Nereden önereyim?</label>
                <select id="kaynak" name="kaynak">
                    <?php foreach ($kaynaklar as $anahtar => $ad): ?>
                        <option value="<?= $anahtar ?>" <?= $tercih['kaynak'] === $anahtar ? 'selected' : '' ?>><?= guvenli($ad) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <?php if ($kullanici !== null): ?>
            <label class="onay-kutusu">
                <input type="checkbox" name="yarim" value="1" <?= $tercih['yarim'] ? 'checked' : '' ?>>
                <span>Yarıda bıraktıklarımı da öner</span>
            </label>
            <?php endif; ?>
        </div>

        <div class="form-alt">
            <button type="submit" name="bul" value="sans" class="btn btn--ikincil" title="Uyanlar arasından rastgele birini seç">🎲 Şansıma bırak</button>
            <button type="submit" name="bul" value="oner" class="btn btn--ana">🍿 Bana öner</button>
        </div>
    </form>

    <?php if ($arandi): ?>
        <section class="oneri-sonuc" id="sonuc">
            <?php if ($ana_oneri === null): ?>
                <div class="bos-durum">
                    <p>Bu tercihlere uyan bir yapım bulamadım.</p>
                    <p class="soluk">Türü veya dönemi "Fark etmez" yapmayı ya da kaynağı genişletmeyi dene.</p>
                </div>
            <?php else: ?>
                <h2 class="oneri-baslik"><?= $sansa_birak ? '🎲 Şansına çıkan kaset' : '🍿 Bu akşam için önerim' ?></h2>

                <!-- Ana öneri -->
                <article class="oneri-ana">
                    <div class="oneri-kapak"><?= kapakOlustur($ana_oneri['katalog_id'], $katalog[$ana_oneri['katalog_id']]) ?></div>

                    <div class="oneri-bilgi">
                        <p class="bilgi-ust"><?= guvenli($ana_oneri['tip']) ?> · <?= guvenli($ana_oneri['yil']) ?> · <?= guvenli($ana_oneri['kategori']) ?></p>
                        <h3 lang="en"><?= guvenli($ana_oneri['baslik']) ?></h3>

                        <ul class="oneri-nedenler">
                            <?php foreach ($ana_oneri['nedenler'] as $neden): ?>
                                <li><?= guvenli($neden) ?></li>
                            <?php endforeach; ?>
                        </ul>

                        <?= nereDeIzlenirOlustur(izlemeSecenekleriGetir($ana_oneri['katalog_id'], $katalog[$ana_oneri['katalog_id']]), $ana_oneri['baslik'], $justwatch_arama, $platformlar) ?>

                        <div class="oneri-eylemler">
                            <?php if ($ana_oneri['kaynak'] === 'raf'): ?>
                                <a class="btn btn--ana" href="izle.php?id=<?= $ana_oneri['id'] ?>" data-ses="kaset">▶ Fragmana Git</a>
                                <a class="btn btn--ikincil" href="index.php?film=<?= $ana_oneri['id'] ?>">Kapağı aç</a>
                            <?php else: ?>
                                <a class="btn btn--ana" href="ekle.php?katalog=<?= urlencode($ana_oneri['katalog_id']) ?>&amp;durum=izlenecek">+ Rafa ekle</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>

                <!-- Diğer seçenekler -->
                <?php if (count($alternatifler) > 0): ?>
                    <h2 class="oneri-baslik oneri-baslik--kucuk">Olmadıysa bunlar da uyar</h2>
                    <div class="oneri-alternatifler">
                        <?php foreach ($alternatifler as $oneri): ?>
                            <?php
                            $hedef = $oneri['kaynak'] === 'raf'
                                ? 'index.php?film=' . $oneri['id']
                                : 'ekle.php?katalog=' . urlencode($oneri['katalog_id']) . '&durum=izlenecek';
                            ?>
                            <a class="oneri-kart" href="<?= guvenli($hedef) ?>">
                                <span class="oneri-kart-renk" style="--renk: <?= guvenli($katalog[$oneri['katalog_id']]['renk']) ?>"></span>
                                <span class="oneri-kart-yazi">
                                    <strong lang="en"><?= guvenli($oneri['baslik']) ?></strong>
                                    <small><?= guvenli($oneri['tip']) ?> · <?= guvenli($oneri['yil']) ?> · <?= guvenli($oneri['kategori']) ?></small>
                                    <small class="oneri-kart-neden"><?= guvenli(end($oneri['nedenler'])) ?></small>
                                </span>
                                <span class="oneri-kart-ok"><?= $oneri['kaynak'] === 'raf' ? '→' : '+' ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</section>

<?php include 'parcalar/alt.php'; ?>
