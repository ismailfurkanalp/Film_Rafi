<?php
/* ==========================================================
   FİLM RAFI - VERİ DOSYASI
   Uygulamanın sabit verileri burada tutulur:
   durumlar, kategoriler (raflar), katalog ve başlangıç kayıtları.
   Yeni bir kategori ya da film eklemek için yalnızca bu dosyayı
   değiştirmek yeterlidir.
========================================================== */

/* Tarih ve saatler Türkiye saatine göre gösterilsin */
date_default_timezone_set('Europe/Istanbul');


/* İzleme durumları
   Anahtar (sol taraf): URL'de ve kayıtta saklanan değer (Türkçe karakter yok)
   Değer (sağ taraf):   Ekranda görünen ad */
$durumlar = [
    'izlenecek'  => 'İzlenecek',
    'izleniyor'  => 'İzleniyor',
    'tamamlandi' => 'Tamamlandı',
];

/* Sıralama seçenekleri: anahtar URL'de (?sirala=puan), değer ekranda görünür */
$siralamalar = [
    'eklenme' => 'Rafa eklenme sırası',
    'ad'      => 'Ada göre (A-Z)',
    'puan'    => 'Puana göre (yüksek → düşük)',
    'yil'     => 'Yıla göre (yeni → eski)',
];

/* Öneri formundaki seçenekler */
$tipler = [
    'Film' => 'Film',
    'Dizi' => 'Dizi',
];
$donemler = [
    'hepsi'  => 'Fark etmez',
    'klasik' => '1990 öncesi klasikler',
    '90lar'  => "90'lar",
    'yeni'   => '2000 ve sonrası',
];
$kaynaklar = [
    'hepsi'   => 'Rafımdakiler + yeni keşifler',
    'raf'     => 'Sadece rafımdaki izleneceklerden',
    'katalog' => 'Sadece rafımda olmayan yeni yapımlar',
];

/* TV rehberi için Türkçe gün ve ay adları (date('N') 1=Pazartesi ... 7=Pazar) */
$gun_adlari = [1 => 'Pazartesi', 2 => 'Salı', 3 => 'Çarşamba', 4 => 'Perşembe', 5 => 'Cuma', 6 => 'Cumartesi', 7 => 'Pazar'];
$ay_adlari  = [1 => 'Ocak', 2 => 'Şubat', 3 => 'Mart', 4 => 'Nisan', 5 => 'Mayıs', 6 => 'Haziran',
               7 => 'Temmuz', 8 => 'Ağustos', 9 => 'Eylül', 10 => 'Ekim', 11 => 'Kasım', 12 => 'Aralık'];

/* ----- TMDB: "Nerede izlenir?" için canlı platform verisi -----
   API anahtarı GİZLİDİR ve bu dosyada tutulmaz; GitHub'a gönderilmeyen
   ayarlar.php dosyasından okunur. Kurulum: ayarlar.ornek.php dosyasını
   ayarlar.php adıyla kopyalayıp anahtarı içine yapıştırın.
   Anahtar yoksa site yine çalışır; TMDB bölümlerinin yerinde kısa bir bilgi notu çıkar. */
if (is_file(__DIR__ . '/ayarlar.php')) {
    require_once __DIR__ . '/ayarlar.php';
}
/* Sıra: önce ayarlar.php, yoksa sunucunun ortam değişkeni (hosting için), o da yoksa boş.
   Böylece anahtar hiçbir zaman koda / GitHub'a yazılmak zorunda kalmaz. */
if (!defined('TMDB_API_ANAHTARI')) {
    define('TMDB_API_ANAHTARI', (string) (getenv('TMDB_API_ANAHTARI') ?: ''));
}

/* ----- MySQL bağlantı bilgileri -----
   XAMPP'ın varsayılanları: sunucu localhost, kullanıcı root, parola boş.
   Farklıysa ayarlar.php içinde aynı adlarla tanımlayın. Veritabanı ve tablolar
   ilk açılışta otomatik oluşturulur.
   Hosting'de ayarlar.php yerine aynı adlı ortam değişkenleri de kullanılabilir. */
if (!defined('VT_SUNUCU'))    { define('VT_SUNUCU', getenv('VT_SUNUCU') ?: 'localhost'); }
if (!defined('VT_ADI'))       { define('VT_ADI', getenv('VT_ADI') ?: 'film_rafi'); }
if (!defined('VT_KULLANICI')) { define('VT_KULLANICI', getenv('VT_KULLANICI') ?: 'root'); }
if (!defined('VT_PAROLA'))    { define('VT_PAROLA', (string) (getenv('VT_PAROLA') ?: '')); }
if (!defined('VT_PORT'))      { define('VT_PORT', (int) (getenv('VT_PORT') ?: 3306)); }

/* İlk kurulumda otomatik açılan deneme hesabı (sunum için) */
const DEMO_KULLANICI = 'demo';
const DEMO_PAROLA    = 'filmrafi123';

/* Yönetici kullanıcı adları: yönetim sayfasına girebilir, eleştiri gizleyip silebilir.
   ayarlar.php içinde tanımlanır (depoya girmez). Varsayılan: yönetici yok.
   Demo hesabı ASLA yönetici yapılmamalı: parolası giriş sayfasında herkese açık. */
if (!defined('YONETICILER')) { define('YONETICILER', []); }

/* Zevk uyumu yüzdesi için gereken en az ortak puanlı yapım sayısı */
const ZEVK_EN_AZ_ORTAK = 3;
const TMDB_BOLGE        = 'TR';        // Türkiye'deki platformlar
const TMDB_ONBELLEK_SN  = 6 * 3600;    // Aynı yapım için 6 saat tekrar sorulmaz

$justwatch_arama = 'https://www.justwatch.com/tr/arama?q=';

/* Bulunan platformu kendi sitesinde aramak için adresler (adına göre eşleştirilir) */
$platformlar = [
    'Netflix' => 'https://www.netflix.com/search?q=',
    'Amazon'  => 'https://www.primevideo.com/search/?phrase=',
    'Disney'  => 'https://www.disneyplus.com/search?q=',
    'Apple'   => 'https://tv.apple.com/search?term=',
    'Google'  => 'https://play.google.com/store/search?c=movies&q=',
    'YouTube' => 'https://www.youtube.com/results?search_query=',
    'MUBI'    => 'https://mubi.com/tr/search/films?query=',
];

/* Her kategori sitede ayrı bir raf olarak gösterilir. */
$kategoriler = [
    'Suç',
    'Bilim Kurgu',
    'Savaş / Tarih',
    'Korku / Gerilim',
    'Dram',
    'Aksiyon / Fantastik',
    'Komedi / Romantik',
];

/* TMDB tür kimliği => bizim rafımız.
   Bir yapımın TMDB'deki türleri sırayla gezilir; eşleşen ilk raf seçilir.
   Hiçbiri eşleşmezse yapım "Dram" rafına konur. */
$tmdb_tur_raf = [
    80    => 'Suç',
    27    => 'Korku / Gerilim',  53    => 'Korku / Gerilim',  9648  => 'Korku / Gerilim',
    878   => 'Bilim Kurgu',      10765 => 'Bilim Kurgu',
    10752 => 'Savaş / Tarih',    36    => 'Savaş / Tarih',    10768 => 'Savaş / Tarih',  37 => 'Savaş / Tarih',
    28    => 'Aksiyon / Fantastik', 12 => 'Aksiyon / Fantastik', 14 => 'Aksiyon / Fantastik',
    10759 => 'Aksiyon / Fantastik', 16 => 'Aksiyon / Fantastik', 10751 => 'Aksiyon / Fantastik',
    35    => 'Komedi / Romantik', 10749 => 'Komedi / Romantik',
    18    => 'Dram',             99    => 'Dram',
];

/* GELİŞMİŞ ARAMA SEÇENEKLERİ
   TMDB tür kimlikleri (filmler için) ve Türkçe adları. Diziler TMDB'de bazı
   türleri birleşik tutar (ör. "Aksiyon & Macera"); karşılıkları aşağıda. */
$arama_turleri = [
    28 => 'Aksiyon', 12 => 'Macera', 16 => 'Animasyon', 35 => 'Komedi', 80 => 'Suç',
    99 => 'Belgesel', 18 => 'Dram', 10751 => 'Aile', 14 => 'Fantastik', 36 => 'Tarih',
    27 => 'Korku', 9648 => 'Gizem', 10749 => 'Romantik', 878 => 'Bilim Kurgu',
    53 => 'Gerilim', 10752 => 'Savaş', 37 => 'Western',
];
// Film türü → dizi türü (karşılığı olmayanlar, ör. Korku, dizilerde filtrelenemez)
$dizi_tur_karsiligi = [
    28 => 10759, 12 => 10759, 14 => 10765, 878 => 10765, 10752 => 10768, 36 => 10768,
    16 => 16, 35 => 35, 80 => 80, 99 => 99, 18 => 18, 10751 => 10751, 9648 => 9648, 37 => 37,
];
$arama_dilleri = [
    'tr' => 'Türkçe', 'en' => 'İngilizce', 'fr' => 'Fransızca', 'it' => 'İtalyanca', 'es' => 'İspanyolca',
    'de' => 'Almanca', 'ja' => 'Japonca', 'ko' => 'Korece', 'hi' => 'Hintçe', 'sv' => 'İsveççe',
];
$arama_siralamalari = [
    'populer' => 'En popüler',
    'puan'    => 'En yüksek puan',
    'yeni'    => 'En yeni',
    'eski'    => 'En eski',
];

/* TMDB'den eklenen yapımların kaset sırtı renkleri (kimliğe göre sırayla seçilir) */
$sirt_renkleri = ['#8c1d1d', '#1f3a5a', '#2f5d3a', '#7a5524', '#4f7a8c', '#6b2d5c', '#5a4630', '#35495e', '#a3471b', '#3d4f5c'];

/* KATALOG: Rafa eklenebilecek tüm yapımlar.
   - Anahtar (ör. 'scarface'), kapak dosyasının adıdır:
     assets/kapaklar/scarface.jpg
   - 'fragman' : YouTube video kimliği (TMDB'deki resmi fragmanlardan doğrulandı)
   - 'renk'    : VHS kasetinin sırt rengi
   - 'tmdb'    : [tür, kimlik] — TMDB'deki kaydı ("Nerede izlenir?" için)
   - 'sirt'    : (isteğe bağlı) kaset sırtına sığmayan uzun adlar için kısa ad
   - 'poster'  : TMDB afişinin yolu (assets/kapaklar'da yerel kapak yoksa kullanılır) */
$katalog = [
    // --- Suç ---
    'scarface'        => ['baslik' => 'Scarface',          'tip' => 'Film', 'yil' => 1983, 'kategori' => 'Suç',             'fragman' => 'lZMIrD36MG8', 'renk' => '#8c1d1d', 'tmdb' => ['movie', 111], 'poster' => 'https://image.tmdb.org/t/p/w500/9F7xtVA6cKGdjkVu2s33C09oZAP.jpg'],
    'the-godfather'   => ['baslik' => 'The Godfather',     'tip' => 'Film', 'yil' => 1972, 'kategori' => 'Suç',             'fragman' => 'QV8OwaW8YsE', 'renk' => '#2b2b2b', 'tmdb' => ['movie', 238], 'poster' => 'https://image.tmdb.org/t/p/w500/vseIVRdN4xasYwStQIi6SI7DcEu.jpg'],
    'pulp-fiction'    => ['baslik' => 'Pulp Fiction',      'tip' => 'Film', 'yil' => 1994, 'kategori' => 'Suç',             'fragman' => 'tGpTpVyI_OQ', 'renk' => '#a3471b', 'tmdb' => ['movie', 680], 'poster' => 'https://image.tmdb.org/t/p/w500/AgY33Wtg4737MhYopJSFyKWhKsO.jpg'],
    'breaking-bad'    => ['baslik' => 'Breaking Bad',      'tip' => 'Dizi', 'yil' => 2008, 'kategori' => 'Suç',             'fragman' => 'bJoEU0PuqZY', 'renk' => '#2f5d3a', 'tmdb' => ['tv', 1396], 'poster' => 'https://image.tmdb.org/t/p/w500/anFx9aTOOYqgS3v7x3R84Kz67ly.jpg'],
    'peaky-blinders'  => ['baslik' => 'Peaky Blinders',    'tip' => 'Dizi', 'yil' => 2013, 'kategori' => 'Suç',             'fragman' => 'EM12mcTEI88', 'renk' => '#3b3a36', 'tmdb' => ['tv', 60574], 'poster' => 'https://image.tmdb.org/t/p/w500/5aHpODCpUa0kGTPXtiYC0moIPhT.jpg'],

    // --- Bilim Kurgu ---
    'interstellar'    => ['baslik' => 'Interstellar',      'tip' => 'Film', 'yil' => 2014, 'kategori' => 'Bilim Kurgu',     'fragman' => 'vVJeYMRam0o', 'renk' => '#1f3a5a', 'tmdb' => ['movie', 157336], 'poster' => 'https://image.tmdb.org/t/p/w500/xbiycuc84TrieEWwkkuH2hoEa9S.jpg'],
    'inception'       => ['baslik' => 'Inception',         'tip' => 'Film', 'yil' => 2010, 'kategori' => 'Bilim Kurgu',     'fragman' => 'JE9z-gy4De4', 'renk' => '#35495e', 'tmdb' => ['movie', 27205], 'poster' => 'https://image.tmdb.org/t/p/w500/xn0Kcg4e6p0mLxVS3nAWhNmW2Ni.jpg'],
    'the-matrix'      => ['baslik' => 'The Matrix',        'tip' => 'Film', 'yil' => 1999, 'kategori' => 'Bilim Kurgu',     'fragman' => 'FVI84Dfx2-I', 'renk' => '#1d4a2a', 'tmdb' => ['movie', 603], 'poster' => 'https://image.tmdb.org/t/p/w500/dXNAPwY7VrqMAo51EKhhCJfaGb5.jpg'],
    'back-to-the-future' => ['baslik' => 'Back to the Future', 'tip' => 'Film', 'yil' => 1985, 'kategori' => 'Bilim Kurgu', 'fragman' => 'ez6WQ7IX72U', 'renk' => '#b5541c', 'tmdb' => ['movie', 105], 'poster' => 'https://image.tmdb.org/t/p/w500/s6pfkJuTFZe7BCfJ5vOCECNmQbW.jpg'],
    'terminator-2'    => ['baslik' => 'Terminator 2',      'tip' => 'Film', 'yil' => 1991, 'kategori' => 'Bilim Kurgu',     'fragman' => 'x6ccwLSEr6Q', 'renk' => '#2c3e50', 'tmdb' => ['movie', 280], 'poster' => 'https://image.tmdb.org/t/p/w500/2e2oJJKdNrxg8k74ty3fB90xLfl.jpg'],
    'stranger-things' => ['baslik' => 'Stranger Things',   'tip' => 'Dizi', 'yil' => 2016, 'kategori' => 'Bilim Kurgu',     'fragman' => 'WZ0NsJNMREU', 'renk' => '#7a1414', 'tmdb' => ['tv', 66732], 'poster' => 'https://image.tmdb.org/t/p/w500/hjVNQA2a12OxkpDEOQTBMbKVZ1K.jpg'],

    // --- Savaş / Tarih ---
    'fury'            => ['baslik' => 'Fury',              'tip' => 'Film', 'yil' => 2014, 'kategori' => 'Savaş / Tarih',   'fragman' => '09w9MTtZDEM', 'renk' => '#4d4a2c', 'tmdb' => ['movie', 228150], 'poster' => 'https://image.tmdb.org/t/p/w500/ewShBTdF0fVPPK1XaItrE0sZHby.jpg'],
    'gladiator'       => ['baslik' => 'Gladiator',         'tip' => 'Film', 'yil' => 2000, 'kategori' => 'Savaş / Tarih',   'fragman' => 'P5ieIbInFpg', 'renk' => '#7a5524', 'tmdb' => ['movie', 98], 'poster' => 'https://image.tmdb.org/t/p/w500/aDb548BOkFfI4nFm0kx8A3Ezh7H.jpg'],
    'vikings'         => ['baslik' => 'Vikings',           'tip' => 'Dizi', 'yil' => 2013, 'kategori' => 'Savaş / Tarih',   'fragman' => '7rcozIVtujw', 'renk' => '#3d4f5c', 'tmdb' => ['tv', 44217], 'poster' => 'https://image.tmdb.org/t/p/w500/qkCh6cFSHikSIFTWUQyJ2qJzqsy.jpg'],

    // --- Korku / Gerilim ---
    'the-walking-dead' => ['baslik' => 'The Walking Dead', 'tip' => 'Dizi', 'yil' => 2010, 'kategori' => 'Korku / Gerilim', 'fragman' => 'cu2ApTImBKc', 'renk' => '#5a4630', 'tmdb' => ['tv', 1402], 'poster' => 'https://image.tmdb.org/t/p/w500/yTNP9UOdUbGBUZ7SSVng75IwAaY.jpg'],
    'the-shining'     => ['baslik' => 'The Shining',       'tip' => 'Film', 'yil' => 1980, 'kategori' => 'Korku / Gerilim', 'fragman' => 'BLs7P1xTUmw', 'renk' => '#9b2f1f', 'tmdb' => ['movie', 694], 'poster' => 'https://image.tmdb.org/t/p/w500/yA02bdLNrd8Vbots5qiw9zAD2jC.jpg'],
    'se7en'           => ['baslik' => 'Se7en',             'tip' => 'Film', 'yil' => 1995, 'kategori' => 'Korku / Gerilim', 'fragman' => 'KPOuJGkpblk', 'renk' => '#3a3226', 'tmdb' => ['movie', 807], 'poster' => 'https://image.tmdb.org/t/p/w500/3qpOnTbxPK2HeHObBHttcvQHLGI.jpg'],

    // --- Dram ---
    'forrest-gump'    => ['baslik' => 'Forrest Gump',      'tip' => 'Film', 'yil' => 1994, 'kategori' => 'Dram',            'fragman' => 'Mj9IA9tTfio', 'renk' => '#4f7a8c', 'tmdb' => ['movie', 13], 'poster' => 'https://image.tmdb.org/t/p/w500/saHP97rTPS5eLmrLQEcANmKrsFl.jpg'],
    'fight-club'      => ['baslik' => 'Fight Club',        'tip' => 'Film', 'yil' => 1999, 'kategori' => 'Dram',            'fragman' => '_8WFzt_tKAA', 'renk' => '#a33a5c', 'tmdb' => ['movie', 550], 'poster' => 'https://image.tmdb.org/t/p/w500/yjMuqAyJUoQZGWsZ0vZuYj5inAR.jpg'],
    'the-shawshank-redemption' => ['baslik' => 'The Shawshank Redemption', 'sirt' => 'Shawshank', 'tip' => 'Film', 'yil' => 1994, 'kategori' => 'Dram', 'fragman' => '7BG-BpvkYB8', 'renk' => '#5c4a32', 'tmdb' => ['movie', 278], 'poster' => 'https://image.tmdb.org/t/p/w500/bAEV6D3M4tRVGBZca69BMYtxxFv.jpg'],
    'joker'           => ['baslik' => 'Joker',             'tip' => 'Film', 'yil' => 2019, 'kategori' => 'Dram',            'fragman' => 'WVC1KC4Lauc', 'renk' => '#6b2d5c', 'tmdb' => ['movie', 475557], 'poster' => 'https://image.tmdb.org/t/p/w500/3DeEAwO42j4VmRdI4KSSN1VloM.jpg'],

    // --- Aksiyon / Fantastik ---
    'the-dark-knight' => ['baslik' => 'The Dark Knight',   'tip' => 'Film', 'yil' => 2008, 'kategori' => 'Aksiyon / Fantastik', 'fragman' => 'xl2NZ0Bt7yQ', 'renk' => '#1e2630', 'tmdb' => ['movie', 155], 'poster' => 'https://image.tmdb.org/t/p/w500/7IPCEr7ifdH5CtU97QG7XgAAtOp.jpg'],
    'the-lord-of-the-rings' => ['baslik' => 'The Lord of the Rings', 'sirt' => 'Lord of the Rings', 'tip' => 'Film', 'yil' => 2001, 'kategori' => 'Aksiyon / Fantastik', 'fragman' => 'ZQv4ah0N6mI', 'renk' => '#6e5a2e', 'tmdb' => ['movie', 120], 'poster' => 'https://image.tmdb.org/t/p/w500/37kdeAEyw8YlVLaAhYazBRAni9S.jpg'],
    'game-of-thrones' => ['baslik' => 'Game of Thrones',   'tip' => 'Dizi', 'yil' => 2011, 'kategori' => 'Aksiyon / Fantastik', 'fragman' => 'KPLWWIOCOOQ', 'renk' => '#4a4f57', 'tmdb' => ['tv', 1399], 'poster' => 'https://image.tmdb.org/t/p/w500/1XS1oqL89opfnbLl8WnZY1O1uJx.jpg'],
    // --- Rafları doldurmak için eklenenler (bilgiler TMDB'den alındı) ---
    // Suç
    'goodfellas' => ['baslik' => 'GoodFellas', 'tip' => 'Film', 'yil' => 1990, 'kategori' => 'Suç', 'fragman' => 'JtkTArGirFM', 'renk' => '#5c2a1e', 'tmdb' => ['movie', 769], 'poster' => 'https://image.tmdb.org/t/p/w500/oMPDt1rNLYEVRpigNLaiTnibVn8.jpg'],
    'the-departed' => ['baslik' => 'The Departed', 'tip' => 'Film', 'yil' => 2006, 'kategori' => 'Suç', 'fragman' => 'r-MiSNsCdQ4', 'renk' => '#2d3b4a', 'tmdb' => ['movie', 1422], 'poster' => 'https://image.tmdb.org/t/p/w500/8dnfEnLpLJh7dRHnkN8AfIo4mpq.jpg'],
    'heat' => ['baslik' => 'Heat', 'tip' => 'Film', 'yil' => 1995, 'kategori' => 'Suç', 'fragman' => '14oNcFxiVaQ', 'renk' => '#1e3a4f', 'tmdb' => ['movie', 949], 'poster' => 'https://image.tmdb.org/t/p/w500/avp9LgmtnCiOj9l07SYA7U0yNkG.jpg'],
    'reservoir-dogs' => ['baslik' => 'Reservoir Dogs', 'tip' => 'Film', 'yil' => 1992, 'kategori' => 'Suç', 'fragman' => 'a3AmdJnCPvY', 'renk' => '#3a3a3a', 'tmdb' => ['movie', 500], 'poster' => 'https://image.tmdb.org/t/p/w500/s20CFCa4rlkL2l3uDJyljkZwB90.jpg'],
    'eskiya' => ['baslik' => 'Eşkıya', 'tip' => 'Film', 'yil' => 1996, 'kategori' => 'Suç', 'fragman' => 'OPJwwRUCQd4', 'renk' => '#7a3a1c', 'tmdb' => ['movie', 26900], 'poster' => 'https://image.tmdb.org/t/p/w500/8M2DKRBI9O79dSXGGbshugpQgor.jpg'],
    // Bilim Kurgu
    'blade-runner' => ['baslik' => 'Blade Runner', 'tip' => 'Film', 'yil' => 1982, 'kategori' => 'Bilim Kurgu', 'fragman' => 'qoEyZoOTtss', 'renk' => '#1a2a4a', 'tmdb' => ['movie', 78], 'poster' => 'https://image.tmdb.org/t/p/w500/8VGASxEyFErWwEXDbyEKX9lKntZ.jpg'],
    'dune' => ['baslik' => 'Dune', 'tip' => 'Film', 'yil' => 2021, 'kategori' => 'Bilim Kurgu', 'fragman' => 'nXEXDl0Hau0', 'renk' => '#a3742c', 'tmdb' => ['movie', 438631], 'poster' => 'https://image.tmdb.org/t/p/w500/roeYIqWHyVHcjWDk6SOaepNEk0y.jpg'],
    'alien' => ['baslik' => 'Alien', 'tip' => 'Film', 'yil' => 1979, 'kategori' => 'Bilim Kurgu', 'fragman' => 'sVwH0hIvV5k', 'renk' => '#1f2b22', 'tmdb' => ['movie', 348], 'poster' => 'https://image.tmdb.org/t/p/w500/dH1emjWR6ZsYsnsetlFU65KaCnb.jpg'],
    'arrival' => ['baslik' => 'Arrival', 'tip' => 'Film', 'yil' => 2016, 'kategori' => 'Bilim Kurgu', 'fragman' => 'hT5ZHqRBo_0', 'renk' => '#4a5a66', 'tmdb' => ['movie', 329865], 'poster' => 'https://image.tmdb.org/t/p/w500/gZbIAIOwkjapfhBGOzPMCdjdih3.jpg'],
    // Savaş / Tarih
    'saving-private-ryan' => ['baslik' => 'Saving Private Ryan', 'tip' => 'Film', 'yil' => 1998, 'kategori' => 'Savaş / Tarih', 'fragman' => 'y4SA9yUDgW8', 'renk' => '#4a4a36', 'tmdb' => ['movie', 857], 'poster' => 'https://image.tmdb.org/t/p/w500/b9QqS5Hz1CqT16ZxwxJqwzCfIgr.jpg'],
    'braveheart' => ['baslik' => 'Braveheart', 'tip' => 'Film', 'yil' => 1995, 'kategori' => 'Savaş / Tarih', 'fragman' => 'WtO3CsleMDg', 'renk' => '#2f4a5c', 'tmdb' => ['movie', 197], 'poster' => 'https://image.tmdb.org/t/p/w500/h98Ml18umVRDuS9nLoJoLK7qIm8.jpg'],
    'schindlers-list' => ['baslik' => 'Schindler\'s List', 'tip' => 'Film', 'yil' => 1993, 'kategori' => 'Savaş / Tarih', 'fragman' => 'v0RB-3sWbBA', 'renk' => '#2b2b2b', 'tmdb' => ['movie', 424], 'poster' => 'https://image.tmdb.org/t/p/w500/2mOH8EqumIaepdP94e0cy4Xnyg7.jpg'],
    'band-of-brothers' => ['baslik' => 'Band of Brothers', 'tip' => 'Dizi', 'yil' => 2001, 'kategori' => 'Savaş / Tarih', 'fragman' => 'KKRBAFlN5ww', 'renk' => '#5a5230', 'tmdb' => ['tv', 4613], 'poster' => 'https://image.tmdb.org/t/p/w500/eLdcio9HBKzsdIJGeD80oObDfkr.jpg'],
    '1917' => ['baslik' => '1917', 'tip' => 'Film', 'yil' => 2019, 'kategori' => 'Savaş / Tarih', 'fragman' => 'w2OvD1hnSRE', 'renk' => '#6b4a2a', 'tmdb' => ['movie', 530915], 'poster' => 'https://image.tmdb.org/t/p/w500/cTzIxbvk3zcvN2X4PLaEdnRkPvh.jpg'],
    'chernobyl' => ['baslik' => 'Chernobyl', 'tip' => 'Dizi', 'yil' => 2019, 'kategori' => 'Savaş / Tarih', 'fragman' => 's9APLXM9Ei8', 'renk' => '#3d4a3a', 'tmdb' => ['tv', 87108], 'poster' => 'https://image.tmdb.org/t/p/w500/vDwYRtmfBgM9zq4o0xbeUuVo3DL.jpg'],
    // Korku / Gerilim
    'the-silence-of-the-lambs' => ['baslik' => 'The Silence of the Lambs', 'sirt' => 'The Silence', 'tip' => 'Film', 'yil' => 1991, 'kategori' => 'Korku / Gerilim', 'fragman' => '6iB21hsprAQ', 'renk' => '#5a2a3a', 'tmdb' => ['movie', 274], 'poster' => 'https://image.tmdb.org/t/p/w500/4AoIoP6q006blFeb7vV9kKPD4En.jpg'],
    'get-out' => ['baslik' => 'Get Out', 'tip' => 'Film', 'yil' => 2017, 'kategori' => 'Korku / Gerilim', 'fragman' => 'Ivl9YVTgsag', 'renk' => '#2a3a2a', 'tmdb' => ['movie', 419430], 'poster' => 'https://image.tmdb.org/t/p/w500/2Uo7WiwHKb27i8Qskqy4arxaoLz.jpg'],
    'the-exorcist' => ['baslik' => 'The Exorcist', 'tip' => 'Film', 'yil' => 1973, 'kategori' => 'Korku / Gerilim', 'fragman' => 'BU2eYAO31Cc', 'renk' => '#3a2a1e', 'tmdb' => ['movie', 9552], 'poster' => 'https://image.tmdb.org/t/p/w500/stZa9Qy4gTRlc6tDVUCSGxIH4XA.jpg'],
    'psycho' => ['baslik' => 'Psycho', 'tip' => 'Film', 'yil' => 1960, 'kategori' => 'Korku / Gerilim', 'fragman' => 'Wz719b9QUqY', 'renk' => '#2b2b33', 'tmdb' => ['movie', 539], 'poster' => 'https://image.tmdb.org/t/p/w500/uFEF28UQcxKAWKhOrK6RhS9S1Yj.jpg'],
    'hereditary' => ['baslik' => 'Hereditary', 'tip' => 'Film', 'yil' => 2018, 'kategori' => 'Korku / Gerilim', 'fragman' => 'ZAYZXbTXEao', 'renk' => '#4a2418', 'tmdb' => ['movie', 493922], 'poster' => 'https://image.tmdb.org/t/p/w500/tMIKsS1nbaJSVRfVqt4JN9A3eEI.jpg'],
    // Dram
    'the-green-mile' => ['baslik' => 'The Green Mile', 'tip' => 'Film', 'yil' => 1999, 'kategori' => 'Dram', 'fragman' => 'hfa5F-kRTq4', 'renk' => '#2f4a2f', 'tmdb' => ['movie', 497], 'poster' => 'https://image.tmdb.org/t/p/w500/6ZNnKbdDRQm0ftkq3OKiDrwZkIN.jpg'],
    'whiplash' => ['baslik' => 'Whiplash', 'tip' => 'Film', 'yil' => 2014, 'kategori' => 'Dram', 'fragman' => 'WF41WzUa-z0', 'renk' => '#8a5a1a', 'tmdb' => ['movie', 244786], 'poster' => 'https://image.tmdb.org/t/p/w500/q3Ev5vIC3fklycV9kfpVIdbRe14.jpg'],
    'titanic' => ['baslik' => 'Titanic', 'tip' => 'Film', 'yil' => 1997, 'kategori' => 'Dram', 'fragman' => 'BulFcN7DLAc', 'renk' => '#1f3a5f', 'tmdb' => ['movie', 597], 'poster' => 'https://image.tmdb.org/t/p/w500/hEntfzxB8yUXIxqZY929dELjLsi.jpg'],
    'babam-ve-oglum' => ['baslik' => 'Babam ve Oğlum', 'tip' => 'Film', 'yil' => 2005, 'kategori' => 'Dram', 'fragman' => 'UQoaqI_WnWM', 'renk' => '#6b5a2a', 'tmdb' => ['movie', 13393], 'poster' => 'https://image.tmdb.org/t/p/w500/hPRCaz9PEjUZOknzCdyWGaGUN3.jpg'],
    'parazit' => ['baslik' => 'Parazit', 'tip' => 'Film', 'yil' => 2019, 'kategori' => 'Dram', 'fragman' => 'WlRWypBw3kw', 'renk' => '#3a4a3a', 'tmdb' => ['movie', 496243], 'poster' => 'https://image.tmdb.org/t/p/w500/nx7TmJDMkgyBc09DVo5ze52Wt3F.jpg'],
    // Aksiyon / Fantastik
    'mad-max-fury-road' => ['baslik' => 'Mad Max: Fury Road', 'tip' => 'Film', 'yil' => 2015, 'kategori' => 'Aksiyon / Fantastik', 'fragman' => 'MonFNCgK4WE', 'renk' => '#a3471b', 'tmdb' => ['movie', 76341], 'poster' => 'https://image.tmdb.org/t/p/w500/mnKUoJFdNbQVs4f7nEGW6p7CgsA.jpg'],
    'die-hard' => ['baslik' => 'Die Hard', 'tip' => 'Film', 'yil' => 1988, 'kategori' => 'Aksiyon / Fantastik', 'fragman' => 'TotSHi0ViUc', 'renk' => '#7a1414', 'tmdb' => ['movie', 562], 'poster' => 'https://image.tmdb.org/t/p/w500/sORxMyv9odFNY97T9XMsS465293.jpg'],
    'ruhlarin-kacisi' => ['baslik' => 'Ruhların Kaçışı', 'tip' => 'Film', 'yil' => 2001, 'kategori' => 'Aksiyon / Fantastik', 'fragman' => '_5U_NsG6vr8', 'renk' => '#3d6b5a', 'tmdb' => ['movie', 129], 'poster' => 'https://image.tmdb.org/t/p/w500/xvOEOMCzfV8qXkd1n1btZ8q4Psd.jpg'],
    'harry-potter' => ['baslik' => 'Harry Potter and the Philosopher\'s Stone', 'sirt' => 'Harry Potter', 'tip' => 'Film', 'yil' => 2001, 'kategori' => 'Aksiyon / Fantastik', 'fragman' => '75esG8nCGfI', 'renk' => '#5a1e2a', 'tmdb' => ['movie', 671], 'poster' => 'https://image.tmdb.org/t/p/w500/3mDokw9KewPQMpY1pB912Y9SVYB.jpg'],
    'kill-bill' => ['baslik' => 'Kill Bill: Vol. 1', 'tip' => 'Film', 'yil' => 2003, 'kategori' => 'Aksiyon / Fantastik', 'fragman' => 'sXwXk3jcrfU', 'renk' => '#b5891c', 'tmdb' => ['movie', 24], 'poster' => 'https://image.tmdb.org/t/p/w500/v7TaX8kXMXs5yFFGR41guUDNcnB.jpg'],
    // Komedi / Romantik
    'home-alone' => ['baslik' => 'Home Alone', 'tip' => 'Film', 'yil' => 1990, 'kategori' => 'Komedi / Romantik', 'fragman' => 'Wb9um_4j2tM', 'renk' => '#8c1d1d', 'tmdb' => ['movie', 771], 'poster' => 'https://image.tmdb.org/t/p/w500/eW5LQO6pyd3WyFUvyeL5WAffZmL.jpg'],
    'the-hangover' => ['baslik' => 'The Hangover', 'tip' => 'Film', 'yil' => 2009, 'kategori' => 'Komedi / Romantik', 'fragman' => 'tlize92ffnY', 'renk' => '#4a5a2a', 'tmdb' => ['movie', 18785], 'poster' => 'https://image.tmdb.org/t/p/w500/5E3Ss66DcscchIbW7GCxFuqlKSZ.jpg'],
    'the-grand-budapest-hotel' => ['baslik' => 'The Grand Budapest Hotel', 'sirt' => 'Grand Budapest', 'tip' => 'Film', 'yil' => 2014, 'kategori' => 'Komedi / Romantik', 'fragman' => 'w0e_zqphqH0', 'renk' => '#a34a6b', 'tmdb' => ['movie', 120467], 'poster' => 'https://image.tmdb.org/t/p/w500/hYdclrAOjWtxTgE7PZy102hTYAf.jpg'],
    'la-la-land' => ['baslik' => 'La La Land', 'tip' => 'Film', 'yil' => 2016, 'kategori' => 'Komedi / Romantik', 'fragman' => 'Hbh20YGBk8k', 'renk' => '#3a2a6b', 'tmdb' => ['movie', 313369], 'poster' => 'https://image.tmdb.org/t/p/w500/xDBZNak6HyOEjKIbrjqDxllWXRn.jpg'],
    'notting-hill' => ['baslik' => 'Notting Hill', 'tip' => 'Film', 'yil' => 1999, 'kategori' => 'Komedi / Romantik', 'fragman' => 'sn-m50RUf_Q', 'renk' => '#2a5a7a', 'tmdb' => ['movie', 509], 'poster' => 'https://image.tmdb.org/t/p/w500/pDPCYN1KJPLbrtRXexHSchk0zZB.jpg'],
    'friends' => ['baslik' => 'Friends', 'tip' => 'Dizi', 'yil' => 1994, 'kategori' => 'Komedi / Romantik', 'fragman' => 'H29XSxoKp80', 'renk' => '#6b2d5c', 'tmdb' => ['tv', 1668], 'poster' => 'https://image.tmdb.org/t/p/w500/2koX1xLkpTQM4IZebYvKysFW1Nh.jpg'],
    'the-office' => ['baslik' => 'The Office', 'tip' => 'Dizi', 'yil' => 2005, 'kategori' => 'Komedi / Romantik', 'fragman' => 'HLZyi24Z90A', 'renk' => '#4a4f57', 'tmdb' => ['tv', 2316], 'poster' => 'https://image.tmdb.org/t/p/w500/4Sip027pKdNJctuFLFAeUbGNKvN.jpg'],
    'groundhog-day' => ['baslik' => 'Groundhog Day', 'tip' => 'Film', 'yil' => 1993, 'kategori' => 'Komedi / Romantik', 'fragman' => '_ADlbEQG_VA', 'renk' => '#7a5524', 'tmdb' => ['movie', 137], 'poster' => 'https://image.tmdb.org/t/p/w500/88NSZjWGBYoEsPpaxnM5SKthhuh.jpg'],
    'gora' => ['baslik' => 'G.O.R.A.', 'tip' => 'Film', 'yil' => 2004, 'kategori' => 'Komedi / Romantik', 'fragman' => 'b-xjnFcUGn8', 'renk' => '#2c3e50', 'tmdb' => ['movie', 27275], 'poster' => 'https://image.tmdb.org/t/p/w500/bxHULJqeW1GlPWr7uvRoWQWsDIe.jpg'],
];

/* BAŞLANGIÇ KAYITLARI
   Demo hesabının rafı ve misafir vitrini için örnek kasetler (en az 5 kayıt).
   Sıra: id, katalog anahtarı, durum, puan (null = puansız), not */
$baslangic_kayitlari = [
    [1,  'scarface',         'tamamlandi', 9,    "Al Pacino'nun en iyi performansı, final sahnesi efsane."],
    [2,  'interstellar',     'tamamlandi', 10,   'Hans Zimmer müziğiyle sinemada izlenmeli.'],
    [3,  'fury',             'izleniyor',  null, 'Yarısında kaldım, hafta sonu bitireceğim.'],
    [4,  'the-godfather',    'tamamlandi', 9,    'Açılıştaki düğün sahnesi çok iyi kurulmuş.'],
    [5,  'the-walking-dead', 'izleniyor',  8,    '11. sezon 10. bölümde kaldım.'],
    [6,  'inception',        'izlenecek',  null, 'Rüya katmanlarını anlamak için tekrar izlenecek.'],
    [7,  'breaking-bad',     'tamamlandi', 10,   'Tüm sezonlar bitti.'],
    [8,  'the-shining',      'izlenecek',  null, 'Cadılar Bayramı gecesine saklıyorum.'],
    [9,  'gladiator',        'izleniyor',  8,    'Arena sahnelerine kadar geldim.'],
    [10, 'forrest-gump',     'izlenecek',  null, 'Ailece izlenecek.'],
    [11, 'pulp-fiction', 'tamamlandi', 9, 'Diyaloglar efsane.'],
    [12, 'goodfellas', 'tamamlandi', 8, ''],
    [13, 'the-departed', 'izleniyor', null, 'Yarısındayım, sonunu merak ediyorum.'],
    [14, 'heat', 'izlenecek', null, ''],
    [15, 'reservoir-dogs', 'tamamlandi', 8, ''],
    [16, 'eskiya', 'tamamlandi', 10, 'Türk sinemasının klasiği.'],
    [17, 'peaky-blinders', 'izleniyor', 9, '3. sezondayım.'],
    [18, 'the-matrix', 'tamamlandi', 10, 'Kırmızı hap.'],
    [19, 'back-to-the-future', 'tamamlandi', 9, ''],
    [20, 'terminator-2', 'tamamlandi', 8, ''],
    [21, 'stranger-things', 'izleniyor', 8, '4. sezon.'],
    [22, 'blade-runner', 'izlenecek', null, 'Director\'s Cut izlenecek.'],
    [23, 'dune', 'tamamlandi', 9, 'Sinemada izlenmeli.'],
    [24, 'alien', 'izlenecek', null, ''],
    [25, 'arrival', 'tamamlandi', 8, ''],
    [26, 'saving-private-ryan', 'tamamlandi', 9, 'Açılış sahnesi ağır.'],
    [27, 'braveheart', 'izlenecek', null, ''],
    [28, 'schindlers-list', 'tamamlandi', 10, ''],
    [29, 'band-of-brothers', 'izleniyor', null, '5. bölümdeyim.'],
    [30, '1917', 'tamamlandi', 9, 'Tek plan gibi çekilmiş.'],
    [31, 'chernobyl', 'tamamlandi', 10, 'Kısa ama çarpıcı.'],
    [32, 'vikings', 'izlenecek', null, ''],
    [33, 'se7en', 'tamamlandi', 9, ''],
    [34, 'the-silence-of-the-lambs', 'tamamlandi', 9, ''],
    [35, 'get-out', 'izlenecek', null, ''],
    [36, 'the-exorcist', 'izlenecek', null, 'Gece yalnız izlenmez.'],
    [37, 'psycho', 'tamamlandi', 8, 'Duş sahnesi.'],
    [38, 'hereditary', 'izlenecek', null, ''],
    [39, 'fight-club', 'tamamlandi', 9, ''],
    [40, 'the-shawshank-redemption', 'tamamlandi', 10, 'Umut güzel şeydir.'],
    [41, 'joker', 'tamamlandi', 8, ''],
    [42, 'the-green-mile', 'izlenecek', null, ''],
    [43, 'whiplash', 'tamamlandi', 9, 'Final sahnesi.'],
    [44, 'titanic', 'izleniyor', null, 'Uzun film, iki güne böldüm.'],
    [45, 'babam-ve-oglum', 'tamamlandi', 10, 'Ağlamadan izlenmiyor.'],
    [46, 'parazit', 'izlenecek', null, ''],
    [47, 'the-dark-knight', 'tamamlandi', 10, ''],
    [48, 'the-lord-of-the-rings', 'tamamlandi', 10, 'Uzatılmış versiyon.'],
    [49, 'game-of-thrones', 'izleniyor', 9, '5. sezon.'],
    [50, 'mad-max-fury-road', 'tamamlandi', 8, ''],
    [51, 'die-hard', 'izlenecek', null, 'Yılbaşı filmi mi?'],
    [52, 'ruhlarin-kacisi', 'izlenecek', null, ''],
    [53, 'harry-potter', 'tamamlandi', 7, ''],
    [54, 'kill-bill', 'izleniyor', null, ''],
    [55, 'home-alone', 'tamamlandi', 8, 'Her yılbaşı.'],
    [56, 'the-hangover', 'tamamlandi', 7, ''],
    [57, 'the-grand-budapest-hotel', 'izlenecek', null, ''],
    [58, 'la-la-land', 'tamamlandi', 9, ''],
    [59, 'notting-hill', 'izlenecek', null, ''],
    [60, 'friends', 'izleniyor', 9, '7. sezon.'],
    [61, 'the-office', 'izlenecek', null, ''],
    [62, 'groundhog-day', 'tamamlandi', 8, ''],
    [63, 'gora', 'tamamlandi', 10, 'Bin kere izledim.'],
];
