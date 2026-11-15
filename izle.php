<?php
/* ==========================================================
   FİLM RAFI - FRAGMAN SAYFASI (80'LER OTURMA ODASI)
   ?id=KAYIT_ID ile açılır. Kaydın fragmanını CSS ile çizilmiş
   antenli tüplü televizyonda oynatır. TV'nin kanal düğmeleri
   raftaki bir önceki / sonraki kasete geçer.
========================================================== */
require_once 'baslat.php';   // oturum, veritabanı, giriş kontrolü, $arsiv ve $katalog

/* İki türlü açılır:
   izle.php?id=5          → raftaki 5 numaralı kaset
   izle.php?k=scarface    → film sayfasından; yapım rafta yoksa geçici bir kaset hazırlanır */
$kayit = kayitBul($arsiv, (int) ($_GET['id'] ?? 0));

if ($kayit === null && isset($_GET['k'])) {
    $k = trim($_GET['k']);
    foreach ($arsiv as $eleman) {
        if ($eleman['katalog_id'] === $k) {
            $kayit = $eleman;   // rafta varsa raftaki kayıt
            break;
        }
    }
    $yapim = $kayit === null ? yapimBul($k, $katalog, $tmdb_tur_raf, $sirt_renkleri) : null;
    if ($yapim !== null) {
        $katalog[$k] = $yapim;
        $kayit = ['id' => 0, 'katalog_id' => $k, 'baslik' => $yapim['baslik'], 'kategori' => $yapim['kategori'],
                  'tip' => $yapim['tip'], 'yil' => $yapim['yil'], 'durum' => '', 'puan' => null, 'not' => '', 'eklenme' => ''];
    }
}

if ($kayit === null) {
    bildirimAyarla('hata', 'Oynatılmak istenen kaset bulunamadı.');
    yonlendir('index.php');
}

$film = $katalog[$kayit['katalog_id']];

/* YouTube kimliği 11 karakterlik harf, rakam, - ve _ dizisidir.
   Kimlik bu kurala uymuyorsa ekranda "SİNYAL YOK" gösterilir. */
$fragman = $film['fragman'] ?? '';
$fragman_gecerli = preg_match('/^[A-Za-z0-9_-]{11}$/', $fragman) === 1;

/* Kanal düğmeleri: rafta bir önceki ve bir sonraki kaset (başa/sona sarar) */
$sira = 0;
foreach ($arsiv as $i => $eleman) {
    if ($eleman['id'] === $kayit['id']) {
        $sira = $i;
        break;
    }
}
$adet = count($arsiv);
$rafta = $kayit['id'] !== 0;   // film sayfasından açılan geçici kaset rafta değildir
if ($adet > 0) {
    $onceki_id  = $rafta ? $arsiv[($sira - 1 + $adet) % $adet]['id'] : $arsiv[$adet - 1]['id'];
    $sonraki_id = $rafta ? $arsiv[($sira + 1) % $adet]['id'] : $arsiv[0]['id'];
} else {
    $onceki_id = $sonraki_id = null;   // raf boşsa kanal düğmesi yok
}
$kanal_no = $rafta ? str_pad((string) ($sira + 1), 2, '0', STR_PAD_LEFT) : 'AV';

/* "Geri dön" düğmesi: raftaki kaset rafa, geçici kaset film sayfasına döner */
$geri_adresi = $rafta ? 'index.php?film=' . $kayit['id'] : 'film.php?k=' . urlencode($kayit['katalog_id']);

/* Dolaptaki kaset yığını: raftaki diğer kasetlerden en fazla 3 tane */
$yigin = [];
foreach ($arsiv as $eleman) {
    if ($eleman['id'] !== $kayit['id'] && count($yigin) < 3) {
        $yigin[] = $eleman;
    }
}

$youtube_arama = 'https://www.youtube.com/results?search_query=' . urlencode($kayit['baslik'] . ' ' . $film['yil'] . ' trailer');
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= guvenli($kayit['baslik']) ?> · Fragman · Film Rafı</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bungee&family=Oswald:wght@500;600&family=Rubik:wght@400;500;600&family=Space+Mono:wght@400;700&family=VT323&display=swap" rel="stylesheet">
    <link rel="icon" href="assets/img/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="izle-sayfasi">

<!-- Gece modu anahtarı: JavaScript kullanmadan, CSS'teki :checked seçicisiyle çalışır.
     Abajura ya da üstteki "Işıklar" düğmesine tıklamak bu kutuyu işaretler/kaldırır.
     Sayfa yenilenmediği için fragman kaldığı yerden oynamaya devam eder. -->
<input type="checkbox" id="isik-anahtari" class="isik-anahtari" aria-label="Odanın ışıklarını kapat">

<!-- Üst şerit: eski gazete TV rehberi -->
<nav class="izle-ust">
    <a href="<?= guvenli($geri_adresi) ?>" class="geri" data-ses="tik">← <?= $rafta ? 'Rafa' : 'Film sayfasına' ?> dön</a>
    <p class="tv-rehberi">
        <span class="tv-rehberi-etiket">TV REHBERİ · KANAL <?= $kanal_no ?></span>
        <span class="tv-rehberi-baslik"><b lang="en"><?= guvenli($kayit['baslik']) ?></b> <small>(<?= guvenli($film['yil']) ?>) · <?= guvenli($kayit['kategori']) ?></small></span>
    </p>
    <div class="izle-sag">
        <a href="<?= guvenli($justwatch_arama . urlencode($kayit['baslik'])) ?>" target="_blank" rel="noopener" class="izle-yt">Nerede izlenir? ↗</a>
        <a href="<?= guvenli($youtube_arama) ?>" target="_blank" rel="noopener" class="izle-yt">Video açılmıyor mu? ↗</a>
        <label for="isik-anahtari" class="ses-dugme isik-dugme" title="Odanın ışıklarını aç / kapat"></label>
        <button type="button" class="ses-dugme" data-ses-dugme aria-pressed="false">🔇 Ses</button>
    </div>
</nav>

<div class="oda">
    <!-- ===== ODA DEKORU (yalnızca görsel, ekran okuyucular atlar) ===== -->
    <div class="tavan" aria-hidden="true">
        <span class="kiris kiris--1"></span><span class="kiris kiris--2"></span>
        <span class="su-lekesi"></span>
    </div>
    <div class="lambri" aria-hidden="true"></div>

    <!-- Köşede örümcek ağı ve duvarda çatlak -->
    <svg class="orumcek-agi" viewBox="0 0 100 100" aria-hidden="true">
        <g fill="none" stroke="currentColor" stroke-width=".6">
            <path d="M0 0 L100 30 M0 0 L80 70 M0 0 L35 100 M0 0 L100 5"/>
            <path d="M22 6 Q24 14 18 20 Q12 26 6 22"/>
            <path d="M45 13 Q46 28 35 40 Q22 52 12 44"/>
            <path d="M70 20 Q68 45 52 62 Q36 78 22 70"/>
        </g>
    </svg>
    <svg class="catlak" viewBox="0 0 60 120" aria-hidden="true">
        <path d="M30 0 L26 18 L34 30 L24 52 L31 64 L22 88 L28 100 L20 120 M34 30 L46 40 M24 52 L12 58" fill="none" stroke="currentColor" stroke-width="1.4"/>
    </svg>

    <!-- Renkli camlı pencere (bir camı kırık, bantlanmış) -->
    <div class="renkli-pencere" aria-hidden="true">
        <span></span><span class="kirik-cam"></span><span></span><span></span>
    </div>

    <!-- Eğri asılmış, köşesi yırtık afiş -->
    <div class="duvar-afis" aria-hidden="true">
        <?= kapakOlustur($kayit['katalog_id'], $film) ?>
    </div>

    <!-- Sarkaçlı duvar saati: tıklayınca haftalık TV rehberi açılır -->
    <a class="duvar-saati" href="rehber.php" title="Haftalık TV rehberi" aria-label="Haftalık TV rehberi" data-ses="tik">
        <span class="saat-kadran"><span class="akrep"></span><span class="yelkovan"></span></span>
        <span class="sarkac"></span>
    </a>

    <!-- Kirli akvaryum -->
    <div class="akvaryum" aria-hidden="true">
        <span class="akv-kapak"></span>
        <div class="akv-cam">
            <span class="akv-su"></span>
            <svg class="akv-bitkiler" viewBox="0 0 200 100" preserveAspectRatio="none">
                <path class="bitki b1" d="M30 100 C 25 70, 40 55, 28 20" />
                <path class="bitki b2" d="M45 100 C 52 75, 38 60, 50 35" />
                <path class="bitki b3" d="M150 100 C 145 72, 160 60, 148 30" />
                <path class="bitki b4" d="M168 100 C 175 80, 160 62, 172 45" />
                <path class="bitki b5" d="M160 100 C 158 85, 166 75, 158 58" />
            </svg>
            <span class="akv-kale"></span>
            <span class="balik"><span class="balik-yuzgec"></span></span>
            <span class="kabarcik k1"></span><span class="kabarcik k2"></span><span class="kabarcik k3"></span><span class="kabarcik k4"></span>
            <span class="akv-kum"></span>
            <span class="akv-yosun"></span>
        </div>
        <div class="akv-dolap"><span></span><span></span></div>
    </div>

    <!-- Abajur ve ışığında süzülen toz -->
    <label for="isik-anahtari" class="lamba" title="Abajuru aç / kapat">
        <span class="lamba-sapka"></span><span class="lamba-ayak"></span>
        <span class="toz">
            <i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i>
        </span>
    </label>

    <div class="tv-sahne">
        <!-- ===== TELEVİZYON ===== -->
        <div class="tv">
            <div class="anten" aria-hidden="true">
                <span class="anten-cubuk anten-cubuk--sol"></span>
                <span class="anten-cubuk anten-cubuk--sag"></span>
                <span class="anten-taban"></span>
            </div>

            <div class="tv-kasa">
                <div class="tv-ic">
                    <div class="ekran-cerceve">
                        <div class="ekran">
                            <?php if ($fragman_gecerli): ?>
                                <iframe class="ekran-icerik"
                                        src="https://www.youtube-nocookie.com/embed/<?= guvenli($fragman) ?>?autoplay=1&rel=0&modestbranding=1"
                                        title="<?= guvenli($kayit['baslik']) ?> fragmanı"
                                        allow="autoplay; encrypted-media; picture-in-picture; fullscreen"
                                        referrerpolicy="strict-origin-when-cross-origin"
                                        allowfullscreen></iframe>

                                <!-- Açılış efektleri: karıncalanma, kayan parazit bandı, VCR yazısı -->
                                <span class="acilis-parazit" aria-hidden="true"></span>
                                <span class="parazit-bandi" aria-hidden="true"></span>
                                <span class="osd" aria-hidden="true">
                                    <span class="osd-sol">▶ PLAY<br>SP</span>
                                    <span class="osd-sag">CH <?= $kanal_no ?></span>
                                </span>
                            <?php else: ?>
                                <!-- Fragman yoksa: eski video oynatıcının mavi ekranı -->
                                <div class="ekran-icerik mavi-ekran">
                                    <span class="osd-sag">CH <?= $kanal_no ?></span>
                                    <p>SİNYAL YOK<br><small>Bu kaset için fragman tanımlanmamış.</small></p>
                                </div>
                            <?php endif; ?>
                            <span class="ekran-cam" aria-hidden="true"></span>
                        </div>
                    </div>

                    <div class="kontrol">
                        <div class="dugme-plaka" aria-hidden="true">
                            <span class="topuz"></span>
                            <span class="topuz"></span>
                        </div>
                        <span class="kadran" aria-hidden="true"></span>
                        <span class="hoparlor" aria-hidden="true"></span>

                        <!-- Kanal değiştirme: raftaki önceki / sonraki kaset -->
                        <div class="kanal-paneli">
                            <?php if ($onceki_id !== null): ?>
                            <a class="kanal-dugme" href="izle.php?id=<?= $onceki_id ?>" title="Önceki kaset" aria-label="Önceki kaset" data-ses="kanal">◂</a>
                            <?php endif; ?>
                            <span class="kanal">CH <?= $kanal_no ?></span>
                            <?php if ($sonraki_id !== null): ?>
                            <a class="kanal-dugme" href="izle.php?id=<?= $sonraki_id ?>" title="Sonraki kaset" aria-label="Sonraki kaset" data-ses="kanal">▸</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <div class="tv-ayaklar" aria-hidden="true"><span></span><span></span></div>
        </div>

        <!-- ===== DOLAP: iki kapak + ortada video oynatıcı ve kaset yığını ===== -->
        <div class="dolap" aria-hidden="true">
            <div class="dolap-ust"></div>
            <div class="dolap-govde">
                <span class="dolap-kapak dolap-kapak--sag-kulp"></span>

                <div class="dolap-bolme">
                    <div class="vcr">
                        <span class="vcr-yuva"><span class="vcr-kaset" style="--renk: <?= guvenli($film['renk']) ?>"></span></span>
                        <span class="vcr-ekran">▶ 12<b>:</b>00</span>
                        <span class="vcr-dugmeler"><i></i><i></i><i></i><i></i><i></i></span>
                        <span class="vcr-marka">HI-FI STEREO · VHS</span>
                    </div>

                    <div class="kaset-yigini">
                        <?php foreach ($yigin as $sira_yigin => $eleman): ?>
                            <span class="yatik-kaset" style="--renk: <?= guvenli($katalog[$eleman['katalog_id']]['renk']) ?>; --kayma: <?= ($sira_yigin % 2 === 0 ? -1 : 1) * ($sira_yigin + 1) ?>em">
                                <b lang="en"><?= guvenli($eleman['baslik']) ?></b>
                            </span>
                        <?php endforeach; ?>
                    </div>
                </div>

                <span class="dolap-kapak dolap-kapak--sol-kulp"></span>
            </div>
            <div class="dolap-alt"></div>
        </div>
    </div>

    <!-- Zemin ve örgü halı -->
    <div class="zemin" aria-hidden="true"><span class="hali"></span></div>

    <!-- Odayı loşlaştıran gölge katmanı -->
    <div class="los-isik" aria-hidden="true"></div>

    <!-- ===== ÖN PLAN: KULLANICININ OTURDUĞU KOLTUK VE ÖNÜNDEKİ SEHPA ===== -->

    <!-- Sehpa (perspektifli üst yüzey) ve üstündeki dağınıklık -->
    <div class="pov-sehpa" aria-hidden="true">
        <span class="pov-sehpa-ust">
            <span class="kupa-izi"></span><span class="kupa-izi kupa-izi--2"></span><span class="kupa-izi kupa-izi--3"></span>
        </span>
        <span class="pov-sehpa-on"></span>

        <div class="pov-esyalar">
            <span class="misir"><span class="misir-taneler"></span></span>
            <span class="pizza">
                <span class="pizza-kapak"></span>
                <span class="pizza-taban">
                    <span class="pizza-yag"></span>
                    <span class="pizza-dilimler"></span>
                    <span class="pizza-kenar pizza-kenar--1"></span>
                    <span class="pizza-kenar pizza-kenar--2"></span>
                </span>
                <span class="sinek"><i></i></span>
            </span>
            <span class="kupa"><span class="buhar"></span></span>
            <span class="kola kola--ayakta"></span>
            <span class="kola kola--devrik"></span>
            <span class="kagit"></span>
        </div>
        <svg class="kaset-bandi" viewBox="0 0 200 60" preserveAspectRatio="none">
            <path d="M0 10 C 20 0, 30 30, 50 18 S 80 5, 95 28 S 110 60, 130 50" fill="none" stroke="currentColor" stroke-width="2.4"/>
        </svg>
    </div>

    <!-- Koltuğun iki kolu: kalın, eski, yırtık -->
    <div class="pov-kol pov-kol--sol" aria-hidden="true">
        <span class="kol-rulo"></span>
        <span class="kol-dikis"></span>
        <span class="kol-asinma"></span>
        <span class="kol-yama"></span>
        <span class="battaniye"></span>
    </div>
    <div class="pov-kol pov-kol--sag" aria-hidden="true">
        <span class="kol-rulo"></span>
        <span class="kol-dikis"></span>
        <span class="kol-asinma"></span>
        <span class="leke"></span>

        <!-- 90'lar TV kumandası -->
        <span class="tv-kumanda">
            <span class="kumanda-ir"></span>
            <span class="kumanda-guc"></span>
            <span class="kumanda-tuslar"><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i></span>
            <span class="kumanda-rocker"><i>CH</i><i>VOL</i></span>
            <span class="kumanda-marka">TELEVIDEO</span>
        </span>
    </div>
</div>

<script src="assets/js/ses.js"></script>
</body>
</html>
