<?php
/* TMDB anahtarı tanımlı değilse, kaybolan bölümün yerine kısa bir bilgi notu.
   Projeyi GitHub'dan indiren kişi neyin neden görünmediğini anlasın.
   Çağıran: $tmdb_uyari_metin (hangi bölümün eksik olduğu) */
if (TMDB_API_ANAHTARI !== '') {
    return;
}
?>
<aside class="tmdb-uyari" role="note">
    <span class="tmdb-uyari-simge" aria-hidden="true">📼</span>
    <p><strong><?= guvenli($tmdb_uyari_metin) ?></strong>
        Bu bölüm TMDB'den gelir ve bir API anahtarı ister. Ücretsiz anahtarı alıp
        <code>ayarlar.php</code> dosyasına ekleyin (adımlar README'de). Durumu görmek için:
        <a href="kontrol.php">kurulum kontrolü</a>.</p>
</aside>
