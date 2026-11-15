<?php
/* ==========================================================
   FİLM RAFI - HAFTALIK TV REHBERİ
   Rafındaki izlenecek ve yarıda kalan kasetlerden bu haftanın
   yayın akışını eski gazete TV sayfası gibi gösterir.
========================================================== */
$giris_zorunlu = true;        // kişisel rafa dayanır, yalnızca üyeler
require_once 'baslat.php';   // oturum, veritabanı, giriş kontrolü, $arsiv ve $katalog

$simdi = time();
$hafta = haftalikRehberOlustur($arsiv, $gun_adlari, $simdi);

/* Başlıktaki tarih aralığı: "9 – 15 Kasım 2026" ya da "28 Ekim – 3 Kasım 2026" */
$ilk_gun = $hafta[0]['tarih'];
$son_gun = $hafta[6]['tarih'];
$ilk_ay  = $ay_adlari[(int) date('n', $ilk_gun)];
$son_ay  = $ay_adlari[(int) date('n', $son_gun)];

if ($ilk_ay === $son_ay) {
    $tarih_araligi = date('j', $ilk_gun) . ' – ' . date('j', $son_gun) . ' ' . $son_ay . ' ' . date('Y', $son_gun);
} else {
    $tarih_araligi = date('j', $ilk_gun) . ' ' . $ilk_ay . ' – ' . date('j', $son_gun) . ' ' . $son_ay . ' ' . date('Y', $son_gun);
}

/* Haftada hiç yayın yoksa (izlenecek ve yarım kaset yoksa) boş sayfa uyarısı */
$yayin_var = false;
foreach ($hafta as $gun) {
    if (count($gun['yayinlar']) > 0) {
        $yayin_var = true;
        break;
    }
}

/* Haftanın seçimi: öneri sistemindeki en uygun raf kaseti */
$haftanin_secimi = null;
$tercih_varsayilan = ['kategori' => '', 'tip' => '', 'donem' => 'hepsi', 'kaynak' => 'raf', 'yarim' => true];
$oneriler = oneriBul($arsiv, $katalog, $kategoriler, $durumlar, $tercih_varsayilan);
if (count($oneriler) > 0) {
    $haftanin_secimi = $oneriler[0];
}

$sayfa_basligi = 'TV Rehberi';
include 'parcalar/ust.php';
?>

<article class="gazete">
    <header class="gazete-baslik">
        <p class="gazete-ust">
            <span>Sayı <?= date('W', $simdi) ?></span>
            <span><?= guvenli($tarih_araligi) ?></span>
            <button type="button" class="gazete-yazdir" onclick="window.print()">🖨 Yazdır</button>
        </p>
        <h1>Film Rafı <span>TV Rehberi</span></h1>
        <p class="gazete-alt">Rafındaki kasetlerden hazırlanan haftalık yayın akışı · Her pazartesi yenilenir</p>
    </header>

    <?php if (!$yayin_var): ?>
        <div class="bos-durum gazete-bos">
            <p>Bu hafta yayın yok: izlenecekler listen boş.</p>
            <a href="ekle.php" class="btn btn--ikincil">Rafa kaset ekle</a>
        </div>
    <?php else: ?>

        <?php if ($haftanin_secimi !== null): ?>
            <aside class="haftanin-secimi">
                <span class="hs-etiket">HAFTANIN SEÇİMİ</span>
                <strong lang="en"><?= guvenli($haftanin_secimi['baslik']) ?></strong>
                <span><?= guvenli($haftanin_secimi['tip']) ?> · <?= guvenli($haftanin_secimi['yil']) ?> · <?= guvenli($haftanin_secimi['kategori']) ?></span>
                <em><?= guvenli($haftanin_secimi['nedenler'][0]) ?></em>
                <a href="izle.php?id=<?= $haftanin_secimi['id'] ?>" data-ses="kaset">▶ Şimdi izle</a>
            </aside>
        <?php endif; ?>

        <div class="gunler">
            <?php foreach ($hafta as $gun): ?>
                <section class="gun <?= $gun['bugun'] ? 'gun--bugun' : '' ?>">
                    <h2>
                        <?= guvenli($gun['gun_adi']) ?>
                        <small><?= date('j', $gun['tarih']) ?> <?= guvenli($ay_adlari[(int) date('n', $gun['tarih'])]) ?></small>
                        <?php if ($gun['bugun']): ?><span class="bugun-damga">BUGÜN</span><?php endif; ?>
                    </h2>

                    <?php foreach ($gun['yayinlar'] as $yayin): ?>
                        <a class="yayin" href="izle.php?id=<?= $yayin['kayit']['id'] ?>" data-ses="kaset">
                            <span class="yayin-saat"><?= guvenli($yayin['saat']) ?></span>
                            <span class="yayin-kanal">K<?= guvenli($yayin['kanal']) ?></span>
                            <span class="yayin-bilgi">
                                <strong lang="en"><?= guvenli($yayin['kayit']['baslik']) ?></strong>
                                <small><?= guvenli($yayin['etiket']) ?> · <?= guvenli($yayin['kayit']['kategori']) ?> · <?= guvenli($yayin['kayit']['yil']) ?></small>
                            </span>
                        </a>
                    <?php endforeach; ?>

                    <?php if (count($gun['yayinlar']) === 0): ?>
                        <p class="yayin-yok">Yayın yok · Test kartı</p>
                    <?php endif; ?>
                </section>
            <?php endforeach; ?>
        </div>

        <p class="gazete-dipnot">
            Akışa yalnızca <strong>İzlenecek</strong> ve <strong>İzleniyor</strong> durumundaki kasetler girer.
            Pazar matinesinde en yüksek puan verdiğin kaset tekrar yayınlanır.
        </p>
    <?php endif; ?>
</article>

<?php include 'parcalar/alt.php'; ?>
