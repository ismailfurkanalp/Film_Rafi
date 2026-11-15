<?php
/* ==========================================================
   FİLM RAFI - İSTATİSTİKLER (ARŞİV DEFTERİ)
   Arşivdeki kayıtları özetler: genel sayılar, raflara göre
   durum dağılımı, ortalama puanlar ve en yüksek puanlılar.
========================================================== */
$giris_zorunlu = true;        // kişisel rafa dayanır, yalnızca üyeler
require_once 'baslat.php';   // oturum, veritabanı, giriş kontrolü, $arsiv ve $katalog


/* --- Genel sayılar --- */
$sayac    = istatistikHesapla($arsiv, $durumlar);
$ortalama = ortalamaPuan($arsiv);

$film_sayisi = 0;
$dizi_sayisi = 0;
foreach ($arsiv as $kayit) {
    if ($kayit['tip'] === 'Dizi') {
        $dizi_sayisi++;
    } else {
        $film_sayisi++;
    }
}

/* --- Raflara göre dağılım --- */
$turler = turIstatistikleri($arsiv, $kategoriler, $durumlar);

// Çubuk uzunluklarını en kalabalık rafa göre oranlamak için
$en_fazla = 0;
foreach ($turler as $tur) {
    $en_fazla = max($en_fazla, $tur['toplam']);
}

/* --- En yüksek puanlı 3 kaset --- */
$zirve = enYuksekPuanlilar($arsiv, 3);

/* Grafikte segmentlerin sırası: tamamlanan → izlenen → izlenecek */
$grafik_sirasi = ['tamamlandi', 'izleniyor', 'izlenecek'];

$sayfa_basligi = 'İstatistikler';
include 'parcalar/ust.php';
?>

<section class="defter-baslik">
    <a href="index.php" class="geri">← Raflara dön</a>
    <h1>Arşiv Defteri</h1>
    <p>Arşivinin özeti: kaç kaset var, hangi raf ne durumda ve en çok neyi sevdin.</p>
</section>

<!-- ================= GENEL SAYILAR ================= -->
<dl class="kutucuklar">
    <div class="kutucuk">
        <dt>Toplam kaset</dt>
        <dd><?= $sayac['toplam'] ?></dd>
        <p><?= $film_sayisi ?> film · <?= $dizi_sayisi ?> dizi</p>
    </div>
    <div class="kutucuk">
        <dt>Tamamlanma</dt>
        <dd>%<?= $sayac['yuzde'] ?></dd>
        <p><?= $sayac['tamamlandi'] ?> / <?= $sayac['toplam'] ?> kaset izlendi</p>
    </div>
    <div class="kutucuk">
        <dt>Ortalama puan</dt>
        <dd><?= $ortalama !== null ? '★ ' . number_format($ortalama, 1, ',', '') : '—' ?></dd>
        <p>Puan verilen kasetler üzerinden</p>
    </div>
    <div class="kutucuk">
        <dt>Sırada bekleyen</dt>
        <dd><?= $sayac['izlenecek'] ?></dd>
        <p><a href="index.php?durum=izlenecek">İzlenecekleri gör →</a></p>
    </div>
</dl>

<!-- ================= RAFLARA GÖRE DAĞILIM (yatay yığılmış çubuk) ================= -->
<section class="kart grafik-kart" aria-labelledby="grafik-baslik">
    <div class="kart-ust">
        <h2 id="grafik-baslik">Raflara göre durum dağılımı</h2>
        <ul class="lejant">
            <?php foreach ($grafik_sirasi as $anahtar): ?>
                <li><span class="lejant-isaret lejant-isaret--<?= $anahtar ?>"></span><?= guvenli($durumlar[$anahtar]) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>

    <div class="grafik">
        <?php foreach ($turler as $tur): ?>
            <div class="grafik-satir">
                <a class="grafik-etiket" href="index.php?kategori=<?= urlencode($tur['kategori']) ?>"><?= guvenli($tur['kategori']) ?></a>

                <div class="grafik-cubuk-alani">
                    <?php if ($tur['toplam'] > 0): ?>
                        <!-- Çubuğun boyu, rafın en kalabalık rafa oranıdır -->
                        <div class="grafik-cubuk" style="width: <?= round($tur['toplam'] / $en_fazla * 100, 1) ?>%">
                            <?php foreach ($grafik_sirasi as $anahtar): ?>
                                <?php if ($tur[$anahtar] > 0): ?>
                                    <span class="grafik-dilim grafik-dilim--<?= $anahtar ?>"
                                          style="flex-grow: <?= $tur[$anahtar] ?>"
                                          title="<?= guvenli($tur['kategori'] . ' · ' . $durumlar[$anahtar] . ': ' . $tur[$anahtar]) ?>"></span>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <span class="grafik-deger"><?= $tur['toplam'] ?></span>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Aynı verinin tablo görünümü -->
    <details class="tablo-gorunumu">
        <summary>Tablo olarak göster</summary>
        <table>
            <thead>
                <tr>
                    <th scope="col">Raf</th>
                    <?php foreach ($grafik_sirasi as $anahtar): ?>
                        <th scope="col"><?= guvenli($durumlar[$anahtar]) ?></th>
                    <?php endforeach; ?>
                    <th scope="col">Toplam</th>
                    <th scope="col">Ort. puan</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($turler as $tur): ?>
                    <tr>
                        <th scope="row"><?= guvenli($tur['kategori']) ?></th>
                        <?php foreach ($grafik_sirasi as $anahtar): ?>
                            <td><?= $tur[$anahtar] ?></td>
                        <?php endforeach; ?>
                        <td><strong><?= $tur['toplam'] ?></strong></td>
                        <td><?= $tur['ortalama'] !== null ? number_format($tur['ortalama'], 1, ',', '') : '—' ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </details>
</section>

<!-- ================= EN YÜKSEK PUANLILAR ================= -->
<section class="kart" aria-labelledby="zirve-baslik">
    <h2 id="zirve-baslik">Rafın zirvesi</h2>

    <?php if (count($zirve) === 0): ?>
        <p class="soluk">Henüz puan verilmiş bir kaset yok.</p>
    <?php else: ?>
        <ol class="zirve">
            <?php foreach ($zirve as $sira => $kayit): ?>
                <li>
                    <span class="zirve-sira"><?= $sira + 1 ?></span>
                    <a href="index.php?film=<?= $kayit['id'] ?>" lang="en"><?= guvenli($kayit['baslik']) ?></a>
                    <span class="soluk"><?= guvenli($kayit['tip']) ?> · <?= guvenli($kayit['yil']) ?></span>
                    <?= puanRozetiOlustur($kayit['puan']) ?>
                </li>
            <?php endforeach; ?>
        </ol>
    <?php endif; ?>
</section>

<?php include 'parcalar/alt.php'; ?>
