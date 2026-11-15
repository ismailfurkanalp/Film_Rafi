<?php
/* Takip et / bırak düğmesi (profil ve üyeler sayfası ortak kullanır).
   Çağıran: $hedef_uye (kullanici_adi içeren dizi), $takipte (bool), $donus ('uye' | 'uyeler') */
?>
<form action="takip.php" method="post" class="takip-form">
    <?= csrfAlani() ?>
    <input type="hidden" name="u" value="<?= guvenli($hedef_uye['kullanici_adi']) ?>">
    <input type="hidden" name="donus" value="<?= guvenli($donus) ?>">
    <button type="submit" class="btn <?= $takipte ? 'btn--ikincil' : 'btn--ana' ?> btn-takip">
        <?= $takipte ? '✓ Takip ediliyor' : '+ Takip et' ?>
    </button>
</form>
