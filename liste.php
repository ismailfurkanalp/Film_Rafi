<?php
/* ==========================================================
   FİLM RAFI - LİSTE SAYFASI (herkese açık)
   liste.php?id=3 · Sahibi yapım çıkarabilir ve listeyi silebilir.
========================================================== */
require_once 'baslat.php';

$liste = listeGetir($pdo, (int) ($_GET['id'] ?? 0));
if ($liste === null) {
    bildirimAyarla('hata', 'Liste bulunamadı.');
    yonlendir('index.php');
}

$sahibi_mi = $kullanici !== null && (int) $liste['kullanici_id'] === $kullanici['id'];
$ogeler = listeOgeleri($pdo, (int) $liste['id']);

$sayfa_basligi = $liste['ad'];
include 'parcalar/ust.php';
?>

<section class="defter-baslik">
    <a href="<?= $sahibi_mi ? 'listeler.php' : 'uye.php?u=' . urlencode($liste['sahip_kadi']) ?>" class="geri">← <?= $sahibi_mi ? 'Listelerim' : guvenli($liste['sahip_ad']) . ' adlı üyenin profili' ?></a>
    <h1><?= guvenli($liste['ad']) ?></h1>
    <p>
        <?= count($ogeler) ?> yapım · Hazırlayan: <a href="uye.php?u=<?= urlencode($liste['sahip_kadi']) ?>"><?= guvenli($liste['sahip_ad']) ?></a>
        <?php if ($liste['aciklama'] !== ''): ?><br><?= guvenli($liste['aciklama']) ?><?php endif; ?>
    </p>
</section>

<?php if (count($ogeler) === 0): ?>
    <?php $bos_mesaj = 'Bu liste henüz boş.' . ($sahibi_mi ? ' Film sayfalarındaki "Listeye ekle" düğmesiyle doldurabilirsin.' : ''); include 'parcalar/bos_durum.php'; ?>
<?php endif; ?>

<ol class="liste-ogeleri">
    <?php foreach ($ogeler as $sira => $anahtar): ?>
        <?php if (!isset($katalog[$anahtar])) { continue; } $film = $katalog[$anahtar]; ?>
        <li>
            <span class="liste-sira"><?= $sira + 1 ?></span>
            <a href="film.php?k=<?= urlencode($anahtar) ?>" class="liste-afis"><?= kapakOlustur($anahtar, $film) ?></a>
            <div>
                <a href="film.php?k=<?= urlencode($anahtar) ?>" class="liste-ad"><?= guvenli($film['baslik']) ?></a>
                <small><?= guvenli($film['tip']) ?> · <?= guvenli($film['yil']) ?> · <?= guvenli($film['kategori']) ?></small>
            </div>
            <?php if ($sahibi_mi): ?>
                <form action="liste_islem.php" method="post">
                    <?= csrfAlani() ?>
                    <input type="hidden" name="islem" value="cikar">
                    <input type="hidden" name="liste_id" value="<?= (int) $liste['id'] ?>">
                    <input type="hidden" name="k" value="<?= guvenli($anahtar) ?>">
                    <button type="submit" class="btn-kucuk">Çıkar</button>
                </form>
            <?php endif; ?>
        </li>
    <?php endforeach; ?>
</ol>

<?php if ($sahibi_mi): ?>
    <form action="liste_islem.php" method="post" class="liste-sil" data-onay="'<?= guvenli($liste['ad']) ?>' listesi silinsin mi?">
        <?= csrfAlani() ?>
        <input type="hidden" name="islem" value="sil">
        <input type="hidden" name="liste_id" value="<?= (int) $liste['id'] ?>">
        <button type="submit" class="btn btn--tehlike">Listeyi sil</button>
    </form>
<?php endif; ?>

<?php include 'parcalar/alt.php'; ?>
