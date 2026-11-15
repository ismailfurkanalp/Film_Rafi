<?php
/* ==========================================================
   FİLM RAFI - LİSTELERİM (yalnızca üyeler)
   Üyenin kendi listeleri ve yeni liste formu (POST → liste_islem.php).
========================================================== */
$giris_zorunlu = true;
require_once 'baslat.php';

$listelerim = listeleriGetir($pdo, $kullanici['id']);

$sayfa_basligi = 'Listelerim';
include 'parcalar/ust.php';
?>

<section class="defter-baslik">
    <a href="index.php" class="geri">← Raflara dön</a>
    <h1>Listelerim</h1>
    <p>"Cadılar Bayramı gecesi", "Babamla izlenecekler" gibi kendi listelerini yap. Listelerin profilinde herkese görünür.</p>
</section>

<div class="liste-duzen">
    <form class="form-kart liste-yeni" action="liste_islem.php" method="post">
        <?= csrfAlani() ?>
        <input type="hidden" name="islem" value="olustur">
        <h2>Yeni liste</h2>
        <label class="alan">
            <span>Liste adı</span>
            <input type="text" name="ad" maxlength="80" required placeholder="Ör. Yağmurlu pazar filmleri">
        </label>
        <label class="alan">
            <span>Açıklama <small>(isteğe bağlı)</small></span>
            <textarea name="aciklama" rows="2" maxlength="300"></textarea>
        </label>
        <button type="submit" class="btn btn--ana">Listeyi oluştur</button>
    </form>

    <section class="liste-kartlari">
        <?php if (count($listelerim) === 0): ?>
            <?php $bos_mesaj = 'Henüz listen yok. Formdan ilkini oluştur, sonra film sayfalarındaki "Listeye ekle" ile doldur.'; include 'parcalar/bos_durum.php'; ?>
        <?php endif; ?>
        <?php foreach ($listelerim as $liste): ?>
            <a class="liste-karti" href="liste.php?id=<?= $liste['id'] ?>">
                <strong><?= guvenli($liste['ad']) ?></strong>
                <span><?= (int) $liste['adet'] ?> yapım</span>
                <?php if ($liste['aciklama'] !== ''): ?>
                    <small><?= guvenli($liste['aciklama']) ?></small>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </section>
</div>

<?php include 'parcalar/alt.php'; ?>
