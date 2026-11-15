<?php
/* ==========================================================
   FİLM RAFI - YÖNETİM (yalnızca yöneticiler)
   Hazır panel değil, kendi yazdığımız basit moderasyon sayfası:
   site özeti, son eleştiriler (gizle / göster / sil), üyeler (sil).
   Yöneticiler ayarlar.php içindeki YONETICILER listesinde tanımlıdır.
   Tüm işlemler POST + CSRF ile yonetim_islem.php'ye gider.
========================================================== */
$giris_zorunlu = true;
require_once 'baslat.php';
yoneticiGerekli($kullanici);

$ozet    = yonetimOzeti($pdo);
$yorumlar_tumu = tumYorumlar($pdo, 30);
$uyeler  = uyeleriGetir($pdo);

$sayfa_basligi = 'Yönetim';
include 'parcalar/ust.php';
?>

<section class="defter-baslik">
    <a href="index.php" class="geri">← Raflara dön</a>
    <h1>Yönetim</h1>
    <p>Eleştirileri denetle, gerekirse gizle ya da sil. Üye silmek geri alınamaz: rafı, eleştirileri ve listeleri de silinir.</p>
</section>

<dl class="kutucuklar">
    <div class="kutucuk"><dt>Üye</dt><dd><?= (int) $ozet['uye'] ?></dd><p><?= (int) $ozet['takip'] ?> takip ilişkisi</p></div>
    <div class="kutucuk"><dt>Raf kaydı</dt><dd><?= (int) $ozet['kayit'] ?></dd><p>Tüm üyelerin rafları</p></div>
    <div class="kutucuk"><dt>Eleştiri</dt><dd><?= (int) $ozet['yorum'] ?></dd><p><?= (int) $ozet['gizli_yorum'] ?> gizli</p></div>
    <div class="kutucuk"><dt>Liste</dt><dd><?= (int) $ozet['liste'] ?></dd><p>Kişisel listeler</p></div>
</dl>

<section class="kart">
    <h2>Son eleştiriler</h2>
    <?php if (count($yorumlar_tumu) === 0): ?>
        <p class="bos-not">Henüz eleştiri yok.</p>
    <?php endif; ?>
    <div class="tablo-kap">
        <table class="yonetim-tablo">
            <thead><tr><th>Yapım</th><th>Yazar</th><th>Eleştiri</th><th>Tarih</th><th>İşlem</th></tr></thead>
            <tbody>
            <?php foreach ($yorumlar_tumu as $y): ?>
                <tr class="<?= $y['gizli'] ? 'gizli-satir' : '' ?>">
                    <td><a href="film.php?k=<?= urlencode($y['katalog_id']) ?>"><?= guvenli($katalog[$y['katalog_id']]['baslik'] ?? $y['katalog_id']) ?></a></td>
                    <td><a href="uye.php?u=<?= urlencode($y['kullanici_adi']) ?>"><?= guvenli($y['ad']) ?></a></td>
                    <td>
                        <strong><?= guvenli($y['baslik']) ?></strong>
                        <?= $y['gizli'] ? '<span class="etiket-gizli">GİZLİ</span>' : '' ?>
                        <small><?= guvenli(mb_substr($y['metin'], 0, 120, 'UTF-8')) ?><?= mb_strlen($y['metin'], 'UTF-8') > 120 ? '…' : '' ?></small>
                    </td>
                    <td><?= date('d.m.Y H:i', strtotime($y['olusturma'])) ?></td>
                    <td class="islem-hucresi">
                        <form action="yonetim_islem.php" method="post">
                            <?= csrfAlani() ?>
                            <input type="hidden" name="islem" value="<?= $y['gizli'] ? 'goster' : 'gizle' ?>">
                            <input type="hidden" name="id" value="<?= (int) $y['id'] ?>">
                            <button type="submit" class="btn-kucuk"><?= $y['gizli'] ? 'Göster' : 'Gizle' ?></button>
                        </form>
                        <form action="yonetim_islem.php" method="post" data-onay="Bu eleştiri kalıcı olarak silinsin mi?">
                            <?= csrfAlani() ?>
                            <input type="hidden" name="islem" value="yorum_sil">
                            <input type="hidden" name="id" value="<?= (int) $y['id'] ?>">
                            <button type="submit" class="btn-kucuk btn-kucuk--tehlike">Sil</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="kart">
    <h2>Üyeler</h2>
    <div class="tablo-kap">
        <table class="yonetim-tablo">
            <thead><tr><th>Üye</th><th>Kaset</th><th>Eleştiri</th><th>Takipçi</th><th>Üyelik</th><th>İşlem</th></tr></thead>
            <tbody>
            <?php foreach ($uyeler as $uye): ?>
                <tr>
                    <td><a href="uye.php?u=<?= urlencode($uye['kullanici_adi']) ?>"><?= guvenli($uye['ad']) ?></a> <small>@<?= guvenli($uye['kullanici_adi']) ?></small>
                        <?= yoneticiMi($uye) ? '<span class="etiket-yonetici">YÖNETİCİ</span>' : '' ?></td>
                    <td><?= (int) $uye['kaset'] ?></td>
                    <td><?= (int) $uye['yorum'] ?></td>
                    <td><?= (int) $uye['takipci'] ?></td>
                    <td><?= date('d.m.Y', strtotime($uye['olusturma'])) ?></td>
                    <td class="islem-hucresi">
                        <?php if (!yoneticiMi($uye) && $uye['kullanici_adi'] !== DEMO_KULLANICI): ?>
                            <form action="yonetim_islem.php" method="post" data-onay="<?= guvenli($uye['ad']) ?> ve tüm verileri kalıcı olarak silinsin mi?">
                                <?= csrfAlani() ?>
                                <input type="hidden" name="islem" value="uye_sil">
                                <input type="hidden" name="id" value="<?= (int) $uye['id'] ?>">
                                <button type="submit" class="btn-kucuk btn-kucuk--tehlike">Üyeyi sil</button>
                            </form>
                        <?php else: ?>
                            <small>Korunuyor</small>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php include 'parcalar/alt.php'; ?>
