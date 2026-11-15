<?php
/* Boş durum kutusu: çizilmiş (yalnızca CSS) yalnız bir kaset ve kısa bir mesaj.
   Çağıran: $bos_mesaj (metin), isteğe bağlı $bos_link = [adres, yazı] */
?>
<div class="bos-durum">
    <span class="bos-kaset" aria-hidden="true"><span></span><span></span></span>
    <p><?= guvenli($bos_mesaj) ?></p>
    <?php if (!empty($bos_link)): ?>
        <a href="<?= guvenli($bos_link[0]) ?>" class="btn btn--ikincil"><?= guvenli($bos_link[1]) ?></a>
    <?php endif; ?>
</div>
<?php $bos_link = null; ?>
