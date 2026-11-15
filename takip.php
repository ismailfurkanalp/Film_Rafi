<?php
/* ==========================================================
   FİLM RAFI - TAKİP ET / TAKİBİ BIRAK (yalnızca POST, yalnızca üyeler)
   u=kullanici_adi · İşlemden sonra geldiği sayfaya döner.
========================================================== */
$giris_zorunlu = true;
require_once 'baslat.php';

$hedef = kullaniciBul($pdo, kucukHarf(trim($_POST['u'] ?? '')));
$donus = ($_POST['donus'] ?? '') === 'uyeler' ? 'uyeler.php' : 'uye.php?u=' . urlencode($hedef['kullanici_adi'] ?? '');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrfDogrula() || $hedef === null) {
    bildirimAyarla('hata', 'İşlem yapılamadı, lütfen tekrar deneyin.');
    yonlendir('uyeler.php');
}
if ((int) $hedef['id'] === $kullanici['id']) {
    bildirimAyarla('hata', 'Kendini takip edemezsin.');
    yonlendir($donus);
}

$takipte = takipDegistir($pdo, $kullanici['id'], (int) $hedef['id']);
bildirimAyarla('basari', $takipte
    ? $hedef['ad'] . ' takip ediliyor. Hareketleri akışında görünecek.'
    : $hedef['ad'] . ' artık takip edilmiyor.');
yonlendir($donus);
