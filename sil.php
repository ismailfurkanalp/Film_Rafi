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

/* 2. Gelen id'yi doğrula ve kaydı veritabanından getir
      (sorguda kullanıcı kimliği de var: başkasının kaydı bulunmaz) */
$silinecek_id = idAl($_POST['id'] ?? '');
if ($silinecek_id === null) {
    bildirimAyarla('hata', 'Geçersiz kayıt numarası; silme yapılmadı.');
    yonlendir('index.php');
}

$kayit = kayitGetir($pdo, $kullanici['id'], $silinecek_id);
if ($kayit === null) {
    bildirimAyarla('hata', 'Kaset #' . $silinecek_id . ' bulunamadı. Silinmiş olabilir ya da başka bir üyeye ait olabilir.');
    yonlendir('index.php');
}

/* 3. Kaydı veritabanından sil (DELETE … WHERE id = ? AND kullanici_id = ?) */
if (!kayitSil($pdo, $kullanici['id'], $silinecek_id)) {
    bildirimAyarla('hata', 'Kaset silinemedi, lütfen tekrar deneyin.');
    yonlendir('index.php');
}

bildirimAyarla('basari', '"' . $kayit['baslik'] . '" raftan kaldırıldı.');
yonlendir('index.php');
