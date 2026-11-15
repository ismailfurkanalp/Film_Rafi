<?php
/* ==========================================================
   FİLM RAFI - ÜYE PROFİLİ (herkese açık)
   uye.php?u=demo · Üyenin rafından özet, en yüksek puan verdikleri,
   eleştirileri ve listeleri. Notlar gizlidir, gösterilmez.
========================================================== */
require_once 'baslat.php';

$uye = kullaniciBul($pdo, kucukHarf(trim($_GET['u'] ?? '')));
if ($uye === null) {
    bildirimAyarla('hata', 'Üye bulunamadı.');
    yonlendir('index.php');
}

$uye_rafi    = arsivGetir($pdo, (int) $uye['id']);
$uye_sayac   = istatistikHesapla($uye_rafi, $durumlar);
$uye_ortalama= ortalamaPuan($uye_rafi);
$favori      = favoriTur($uye_rafi);
$zirve       = enYuksekPuanlilar($uye_rafi, 6);
$uye_yorumlar= uyeninYorumlari($pdo, (int) $uye['id']);
$uye_listeler= listeleriGetir($pdo, (int) $uye['id']);
$kendisi_mi  = $kullanici !== null && $kullanici['id'] === (int) $uye['id'];
$sayilar     = takipSayilari($pdo, (int) $uye['id']);

/* Ziyaretçi üye ise: bu üyeyle zevk uyumu ve takip durumu */
$uyum = null;
$takipte = false;
if ($kullanici !== null && !$kendisi_mi) {
    $uyum    = zevkUyumu($pdo, $kullanici['id'], (int) $uye['id']);
    $takipte = takipEdiyorMu($pdo, $kullanici['id'], (int) $uye['id']);
}

$sayfa_basligi = $uye['ad'];
include 'parcalar/ust.php';
?>

<!-- ================= PLASTİK ÜYE KARTI =================
     Giriş sayfasındaki kartın aynısı: üye numarası, manyetik şerit, barkod. -->
<section class="uye-kimlik">
    <div class="uye-kimlik-kart">
        <p class="uye-kimlik-ust">FİLM RAFI · ÜYE KARTI
            <?php if (yoneticiMi($uye)): ?><span class="etiket-yonetici">ADMIN</span><?php endif; ?></p>
        <div class="uye-kimlik-govde">
            <span class="kisi-rozet" aria-hidden="true"><?= guvenli(basHarfler($uye['ad'])) ?></span>
            <div>
                <h1><?= guvenli($uye['ad']) ?></h1>
                <p class="uye-kimlik-kadi">@<?= guvenli($uye['kullanici_adi']) ?></p>
                <dl class="uye-kimlik-bilgi">
                    <div><dt>Üye no</dt><dd><?= date('Y', strtotime($uye['olusturma'])) ?>-<?= str_pad((string) $uye['id'], 4, '0', STR_PAD_LEFT) ?></dd></div>
                    <div><dt>Üyelik</dt><dd><?= date('d.m.Y', strtotime($uye['olusturma'])) ?></dd></div>
                    <div><dt>Takipçi</dt><dd><?= $sayilar['takipci'] ?></dd></div>
                    <div><dt>Takip</dt><dd><?= $sayilar['takip'] ?></dd></div>
                </dl>
            </div>
        </div>
        <div class="uye-kimlik-alt" aria-hidden="true">
            <span class="kutu-barkod"></span>
            <span class="uye-kimlik-imza"><?= guvenli($uye['ad']) ?></span>
        </div>
    </div>

    <div class="uye-kimlik-eylem">
        <?php if ($kullanici !== null && !$kendisi_mi): ?>
            <?php $hedef_uye = $uye; $donus = 'uye'; include 'parcalar/takip_dugmesi.php'; ?>
        <?php elseif ($kullanici === null): ?>
            <a class="btn btn--ana btn-takip" href="giris.php">+ Takip et</a>
        <?php else: ?>
            <a class="btn btn--ikincil" href="listeler.php">Listelerimi düzenle</a>
            <a class="btn btn--ikincil" href="akis.php">Takip akışım</a>
        <?php endif; ?>
    </div>
</section>

<?php if ($uyum !== null): ?>
    <!-- ================= ZEVK UYUMU (yalnızca başka bir üyenin profilinde) ================= -->
    <section class="kart uyum-kart">
        <div class="uyum-kadran" style="--yuzde: <?= $uyum['yuzde'] ?? 0 ?>">
            <strong><?= $uyum['yuzde'] !== null ? '%' . $uyum['yuzde'] : '—' ?></strong>
            <small>zevk uyumu</small>
        </div>
        <div class="uyum-ayrinti">
            <h2><?= guvenli(uyumYorumu($uyum['yuzde'])) ?></h2>
            <p class="bos-not">
                <?= $uyum['ortak'] ?> yapıma ikiniz de puan verdiniz.
                <?php if ($uyum['yuzde'] === null): ?>
                    Uyum yüzdesi için en az <?= ZEVK_EN_AZ_ORTAK ?> ortak puan gerekiyor.
                <?php endif; ?>
            </p>
            <?php if (count($uyum['ikiniz_de_sevdi']) > 0): ?>
                <p><b>İkiniz de bayıldınız:</b>
                    <?php foreach ($uyum['ikiniz_de_sevdi'] as $i => $ortak): ?>
                        <?= $i > 0 ? ', ' : '' ?><a href="film.php?k=<?= urlencode($ortak['katalog_id']) ?>"><?= guvenli($ortak['baslik']) ?></a>
                    <?php endforeach; ?>
                </p>
            <?php endif; ?>
            <?php if ($uyum['ayrilik'] !== null): ?>
                <p><b>En büyük ayrılığınız:</b>
                    <a href="film.php?k=<?= urlencode($uyum['ayrilik']['katalog_id']) ?>"><?= guvenli($uyum['ayrilik']['baslik']) ?></a>:
                    sen ★ <?= (int) $uyum['ayrilik']['puan_a'] ?>, <?= guvenli($uye['ad']) ?> ★ <?= (int) $uyum['ayrilik']['puan_b'] ?>
                </p>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>

<dl class="kutucuklar">
    <div class="kutucuk"><dt>Rafta</dt><dd><?= $uye_sayac['toplam'] ?></dd><p><?= $uye_sayac['tamamlandi'] ?> kaset izlendi</p></div>
    <div class="kutucuk"><dt>Ortalama puanı</dt><dd><?= $uye_ortalama !== null ? '★ ' . puanYaz($uye_ortalama) : '—' ?></dd><p>Verdiği puanlar üzerinden</p></div>
    <div class="kutucuk"><dt>Favori tür</dt><dd class="kutucuk-yazi"><?= guvenli($favori ?? '—') ?></dd><p>En çok kaseti olan raf</p></div>
    <div class="kutucuk"><dt>Eleştiri</dt><dd><?= count($uye_yorumlar) ?></dd><p><?= count($uye_listeler) ?> liste</p></div>
</dl>

<?php if (count($zirve) > 0): ?>
    <section class="kart">
        <h2>En yüksek puan verdikleri</h2>
        <div class="tmdb-sonuclar">
            <?php foreach ($zirve as $kayit): ?>
                <?php $film = $katalog[$kayit['katalog_id']] ?? ['poster' => null]; ?>
                <?= afisKartiOlustur('film.php?k=' . urlencode($kayit['katalog_id']), $kayit['baslik'],
                        kapakYolu($kayit['katalog_id']) ?? ($film['poster'] ?? null), '★ ' . $kayit['puan'] . '/10') ?>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<?php if (count($uye_listeler) > 0): ?>
    <section class="kart">
        <h2>Listeleri</h2>
        <div class="liste-kartlari">
            <?php foreach ($uye_listeler as $liste): ?>
                <a class="liste-karti" href="liste.php?id=<?= $liste['id'] ?>">
                    <strong><?= guvenli($liste['ad']) ?></strong>
                    <span><?= (int) $liste['adet'] ?> yapım</span>
                </a>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<section class="kart">
    <h2>Eleştirileri</h2>
    <?php if (count($uye_yorumlar) === 0): ?>
        <p class="bos-not">Henüz eleştiri yazmamış.</p>
    <?php endif; ?>
    <?php foreach ($uye_yorumlar as $yorum): ?>
        <?php $film = $katalog[$yorum['katalog_id']] ?? null; ?>
        <article class="yorum">
            <p class="yorum-yazar">
                <a href="film.php?k=<?= urlencode($yorum['katalog_id']) ?>"><?= guvenli($film['baslik'] ?? $yorum['katalog_id']) ?></a>
                · <?= date('d.m.Y', strtotime($yorum['olusturma'])) ?> · <?= (int) $yorum['faydali'] ?> kişi faydalı buldu
            </p>
            <h3><?= guvenli($yorum['baslik']) ?></h3>
            <?php if ($yorum['spoiler']): ?>
                <details class="spoiler">
                    <summary>⚠ Sürpriz bozan içerik. Okumak için tıkla.</summary>
                    <p class="yorum-metin"><?= nl2br(guvenli($yorum['metin'])) ?></p>
                </details>
            <?php else: ?>
                <p class="yorum-metin"><?= nl2br(guvenli($yorum['metin'])) ?></p>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
</section>

<?php include 'parcalar/alt.php'; ?>
