<?php
/* ==========================================================
   FİLM RAFI - ÜYELER
   Tüm üyeler; giriş yapılmışsa her üyeyle zevk uyumu yüzdesi
   ve takip düğmesi. Uyumu en yüksek olan en üstte.
========================================================== */
require_once 'baslat.php';

$uyeler = uyeleriGetir($pdo);

foreach ($uyeler as $i => $uye) {
    $uyeler[$i]['kendisi'] = $kullanici !== null && (int) $uye['id'] === $kullanici['id'];
    $uyeler[$i]['uyum']    = null;
    $uyeler[$i]['takipte'] = false;
    if ($kullanici !== null && !$uyeler[$i]['kendisi']) {
        $uyeler[$i]['uyum']    = zevkUyumu($pdo, $kullanici['id'], (int) $uye['id']);
        $uyeler[$i]['takipte'] = takipEdiyorMu($pdo, $kullanici['id'], (int) $uye['id']);
    }
}

// Giriş yapılmışsa: uyumu hesaplanabilenler yüzdeye göre önde, kendisi en sonda
if ($kullanici !== null) {
    usort($uyeler, function (array $a, array $b): int {
        if ($a['kendisi'] !== $b['kendisi']) {
            return $a['kendisi'] ? 1 : -1;
        }
        return ($b['uyum']['yuzde'] ?? -1) <=> ($a['uyum']['yuzde'] ?? -1);
    });
}

$sayfa_basligi = 'Üyeler';
include 'parcalar/ust.php';
?>

<section class="defter-baslik">
    <a href="index.php" class="geri">← Raflara dön</a>
    <h1>Film Rafı Üyeleri</h1>
    <p>
        <?php if ($kullanici !== null): ?>
            Zevkine en yakın üyeler en üstte. Takip ettiklerinin hareketleri <a href="akis.php">Takip Akışı</a>'nda görünür.
        <?php else: ?>
            Zevk uyumunu görmek ve üyeleri takip etmek için <a href="giris.php">giriş yap</a>.
        <?php endif; ?>
    </p>
</section>

<div class="uye-listesi">
    <?php foreach ($uyeler as $uye): ?>
        <article class="uye-satiri">
            <a href="uye.php?u=<?= urlencode($uye['kullanici_adi']) ?>" class="uye-satiri-kimlik">
                <span class="avatar"><?= guvenli(basHarfler($uye['ad'])) ?></span>
                <span>
                    <strong><?= guvenli($uye['ad']) ?><?= $uye['kendisi'] ? ' (sen)' : '' ?></strong>
                    <small>@<?= guvenli($uye['kullanici_adi']) ?> · <?= (int) $uye['kaset'] ?> kaset · <?= (int) $uye['puanli'] ?> puan · <?= (int) $uye['yorum'] ?> eleştiri · <?= (int) $uye['takipci'] ?> takipçi</small>
                </span>
            </a>

            <?php if ($uye['uyum'] !== null): ?>
                <div class="uyum-mini" title="<?= guvenli(uyumYorumu($uye['uyum']['yuzde'])) ?>">
                    <?php if ($uye['uyum']['yuzde'] !== null): ?>
                        <strong>%<?= $uye['uyum']['yuzde'] ?></strong>
                        <small>uyum · <?= $uye['uyum']['ortak'] ?> ortak</small>
                    <?php else: ?>
                        <strong>—</strong>
                        <small><?= $uye['uyum']['ortak'] ?> ortak puan</small>
                    <?php endif; ?>
                </div>
                <?php $hedef_uye = $uye; $takipte = $uye['takipte']; $donus = 'uyeler'; include 'parcalar/takip_dugmesi.php'; ?>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
</div>

<?php include 'parcalar/alt.php'; ?>
