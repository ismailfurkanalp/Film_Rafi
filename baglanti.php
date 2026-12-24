<?php
/* ==========================================================
   FİLM RAFI - VERİTABANI BAĞLANTISI (PDO)
   MySQL bağlantısı yalnızca bu dosyada kurulur. Diğer sayfalar
   baslat.php üzerinden bu dosyayı yükler ve veritabani() ile
   aynı PDO nesnesini kullanır.
========================================================== */

/* ----- 1. Bağlantı bilgileri -----
   XAMPP'ın varsayılanları: sunucu localhost, kullanıcı root, parola boş.
   Farklıysa ayarlar.php içinde aynı adlarla tanımlayın (ayarlar.php
   .gitignore sayesinde GitHub'a gönderilmez). Hosting'de aynı adlı
   ortam değişkenleri de kullanılabilir. */
if (is_file(__DIR__ . '/ayarlar.php')) {
    require_once __DIR__ . '/ayarlar.php';
}
if (!defined('VT_SUNUCU'))    { define('VT_SUNUCU', getenv('VT_SUNUCU') ?: 'localhost'); }
if (!defined('VT_ADI'))       { define('VT_ADI', getenv('VT_ADI') ?: 'film_rafi'); }
if (!defined('VT_KULLANICI')) { define('VT_KULLANICI', getenv('VT_KULLANICI') ?: 'root'); }
if (!defined('VT_PAROLA'))    { define('VT_PAROLA', (string) (getenv('VT_PAROLA') ?: '')); }
if (!defined('VT_PORT'))      { define('VT_PORT', (int) (getenv('VT_PORT') ?: 3306)); }

/* ----- 2. Bağlantıyı açan fonksiyon -----
   Her istekte bağlantı bir kez açılır (static değişken), sonraki çağrılar
   aynı nesneyi döndürür. Veritabanı veya tablolar yoksa oluşturulur
   (tablolariOlustur() functions.php içindedir; tanımlar kurulum.sql ile aynıdır).
   Bağlantı kurulamazsa PDOException fırlatılır; baslat.php bunu yakalayıp
   kullanıcıya anlaşılır bir uyarı sayfası gösterir. */
function veritabani(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $pdo = new PDO(
        'mysql:host=' . VT_SUNUCU . ';port=' . (int) VT_PORT . ';charset=utf8mb4',
        VT_KULLANICI,
        VT_PAROLA,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,   // hatalar istisna olarak gelsin
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,         // satırlar dizi olarak gelsin
            PDO::ATTR_EMULATE_PREPARES   => false,                    // gerçek hazırlanmış sorgular
        ]
    );

    // Veritabanı adında yalnızca harf, rakam ve _ kabul edilir (sorguya güvenle yazılabilsin)
    $vt_adi = preg_replace('/[^A-Za-z0-9_]/', '', VT_ADI);
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$vt_adi` CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci");
    $pdo->exec("USE `$vt_adi`");

    tablolariOlustur($pdo);
    return $pdo;
}
