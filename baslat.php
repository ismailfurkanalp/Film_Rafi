<?php
/* ==========================================================
   FİLM RAFI - ORTAK BAŞLANGIÇ
   Her sayfanın en başında çağrılır:
     1. Fonksiyonları ve verileri yükler
     2. Oturumu güvenli ayarlarla başlatır
     3. MySQL'e bağlanır (bağlanamazsa anlaşılır bir uyarı gösterir)
     4. Rafı hazırlar:
          - giriş yapan üye → kendi rafı (veritabanından)
          - misafir         → vitrin (data.php'deki örnek kayıtlar, salt okunur)
   Sayfanın çağırmadan önce tanımlayabileceği değişkenler:
     $giris_zorunlu   = true;  → yalnızca üyeler (ekle, güncelle, sil)
     $uyelik_sayfasi  = true;  → giriş / kayıt / çıkış sayfaları (raf yüklenmez)
========================================================== */
/* 0. Ortam kontrolü: PHP 8 ve MySQL eklentisi gerekli. Eksikse anlaşılır bir
      sayfa gösterilir (yoksa PHP anlaşılmaz bir hatayla dururdu). */
if (PHP_VERSION_ID < 80000 || !extension_loaded('pdo_mysql')) {
    http_response_code(500);
    $sorun = PHP_VERSION_ID < 80000 ? 'php' : 'pdo';
    include __DIR__ . '/parcalar/ortam_hatasi.php';
    exit;
}

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/data.php';
require_once __DIR__ . '/baglanti.php';   // PDO bağlantısı (tek dosya)

// Oturum çerezi JavaScript'ten okunamasın ve başka sitelerden gönderilmesin
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

try {
    $pdo = veritabani();
} catch (PDOException $hata) {
    http_response_code(503);
    $sebep = $hata->getMessage();
    include __DIR__ . '/parcalar/vt_hatasi.php';
    exit;
}

// Hiç üye yoksa (ilk kurulum) örnek rafla dolu bir deneme hesabı açılır
demoHesabiHazirla($pdo, $baslangic_kayitlari, $katalog);
yoneticiHesaplariniHazirla($pdo);

// Oturumdaki üye veritabanından silinmişse oturumu kapat
if (isset($_SESSION['kullanici']) && kullaniciBulId($pdo, (int) $_SESSION['kullanici']['id']) === null) {
    unset($_SESSION['kullanici']);
}
$kullanici = $_SESSION['kullanici'] ?? null;   // null = misafir

if (!empty($giris_zorunlu)) {
    girisGerekli();
}

if (empty($uyelik_sayfasi)) {
    $katalog = katalogBirlestir($pdo, $katalog);   // sabit katalog + TMDB'den eklenenler
    $arsiv   = $kullanici !== null
        ? arsivGetir($pdo, $kullanici['id'])         // üyenin kendi rafı
        : vitrinArsivi($baslangic_kayitlari, $katalog); // misafire vitrin
}
