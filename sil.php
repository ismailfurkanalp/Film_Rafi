<?php
/* ==========================================================
   FİLM RAFI - KAYIT SİLME
   Yalnızca POST isteğini kabul eder. Silinecek kaydın id'si
   kapak penceresindeki gizli form alanından gelir.
========================================================== */
$giris_zorunlu = true;        // yalnızca üyeler
require_once 'baslat.php';   // oturum, veritabanı, giriş kontrolü, $arsiv ve $katalog

/* 1. Sayfa adres çubuğundan (GET) açılırsa silme yapma */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    bildirimAyarla('hata', 'Silme işlemi yalnızca "Raftan Kaldır" düğmesiyle yapılabilir.');
    yonlendir('index.php');
}
if (!csrfDogrula()) {
    bildirimAyarla('hata', 'Oturum süresi dolmuş olabilir, lütfen tekrar deneyin.');
    yonlendir('index.php');
}

/* 2. Gelen id'yi tam sayıya çevir ve kaydı bul */
$silinecek_id = (int) ($_POST['id'] ?? 0);
$kayit = kayitBul($arsiv, $silinecek_id);

if ($kayit === null) {
    bildirimAyarla('hata', 'Silinmek istenen kaset rafta bulunamadı.');
    yonlendir('index.php');
}

/* 3. Kaydı veritabanından sil (WHERE koşulunda kullanıcı kimliği de var) */
kayitSil($pdo, $kullanici['id'], $silinecek_id);

bildirimAyarla('basari', '"' . $kayit['baslik'] . '" raftan kaldırıldı.');
yonlendir('index.php');
