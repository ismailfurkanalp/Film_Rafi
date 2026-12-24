<?php
/* ==========================================================
   FİLM RAFI - KULLANICI TANIMLI FONKSİYONLAR
   Tüm sayfaların ortak kullandığı fonksiyonlar bu dosyadadır.
========================================================== */

/* ---------- 1. GÜVENLİ ÇIKTI ---------- */

/* Kullanıcıdan gelen her metin ekrana bu fonksiyonla basılır.
   htmlspecialchars(): < > " ' & karakterlerini zararsız hale getirir,
   böylece forma yazılan <script> gibi kodlar çalışmaz (XSS koruması). */
function guvenli($metin): string
{
    return htmlspecialchars((string) $metin, ENT_QUOTES, 'UTF-8');
}

/* Türkçe uyumlu küçük harfe çevirme.
   strtolower() Türkçe karakterleri bozduğu için mb_strtolower() kullanılır.
   'I' -> 'ı' ve 'İ' -> 'i' dönüşümü elle yapılır (Türkçe kuralı). */
function kucukHarf(string $metin): string
{
    $metin = str_replace(['I', 'İ'], ['ı', 'i'], $metin);
    return mb_strtolower($metin, 'UTF-8');
}


/* ---------- 2. VERİTABANI (MySQL + PDO) ---------- */

/* Bağlantıyı açan veritabani() fonksiyonu baglanti.php dosyasındadır.
   Aşağıdakiler tabloları hazırlayan yardımcı fonksiyonlardır. */

/* Eski bir kurulumda tabloda olmayan sütunu ekler. Sütun varsa SELECT çalışır;
   yoksa hata verir ve ALTER TABLE ile eklenir. Tablo ve sütun adları koddan
   gelir (kullanıcıdan değil), bu yüzden sorguya doğrudan yazılabilir. */
function sutunEkle(PDO $pdo, string $tablo, string $sutun, string $tanim): void
{
    try {
        $pdo->query("SELECT $sutun FROM $tablo LIMIT 1");
    } catch (PDOException $e) {
        $pdo->exec("ALTER TABLE $tablo ADD COLUMN $sutun $tanim");
    }
}

/* Tablolar yoksa oluşturur (kurulum.sql dosyasındaki tanımların aynısı). */
function tablolariOlustur(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS kullanicilar (
        id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        kullanici_adi VARCHAR(30)  NOT NULL UNIQUE,
        ad            VARCHAR(60)  NOT NULL,
        parola_hash   VARCHAR(255) NOT NULL,
        olusturma     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci");

    $pdo->exec("CREATE TABLE IF NOT EXISTS kayitlar (
        id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        kullanici_id INT UNSIGNED NOT NULL,
        katalog_id   VARCHAR(60)  NOT NULL,
        baslik       VARCHAR(200) NOT NULL,
        kategori     VARCHAR(40)  NOT NULL,
        tip          VARCHAR(10)  NOT NULL,
        yil          SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        durum        VARCHAR(15)  NOT NULL,
        puan         TINYINT UNSIGNED NULL,
        not_metni    VARCHAR(200) NOT NULL DEFAULT '',
        eklenme      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
        guncelleme   DATETIME     NULL,
        UNIQUE KEY kullanici_yapim (kullanici_id, katalog_id),
        CONSTRAINT fk_kayit_kullanici FOREIGN KEY (kullanici_id) REFERENCES kullanicilar(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci");

    // Eski kurulumlarda yeni sütun yoksa eklenir (takip akışı için gerekli)
    sutunEkle($pdo, 'kayitlar', 'guncelleme', 'DATETIME NULL');

    // Eleştiriler: her üye bir yapıma bir eleştiri yazabilir
    $pdo->exec("CREATE TABLE IF NOT EXISTS yorumlar (
        id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        kullanici_id INT UNSIGNED NOT NULL,
        katalog_id   VARCHAR(60)  NOT NULL,
        baslik       VARCHAR(100) NOT NULL,
        metin        TEXT         NOT NULL,
        spoiler      TINYINT(1)   NOT NULL DEFAULT 0,
        gizli        TINYINT(1)   NOT NULL DEFAULT 0,
        olusturma    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY kullanici_yorum (kullanici_id, katalog_id),
        CONSTRAINT fk_yorum_kullanici FOREIGN KEY (kullanici_id) REFERENCES kullanicilar(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci");

    // "Faydalı buldum" oyları: bir üye bir eleştiriye bir kez oy verir
    $pdo->exec("CREATE TABLE IF NOT EXISTS yorum_oylari (
        yorum_id     INT UNSIGNED NOT NULL,
        kullanici_id INT UNSIGNED NOT NULL,
        PRIMARY KEY (yorum_id, kullanici_id),
        CONSTRAINT fk_oy_yorum FOREIGN KEY (yorum_id) REFERENCES yorumlar(id) ON DELETE CASCADE,
        CONSTRAINT fk_oy_kullanici FOREIGN KEY (kullanici_id) REFERENCES kullanicilar(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci");

    // Kişisel listeler ve içlerindeki yapımlar
    $pdo->exec("CREATE TABLE IF NOT EXISTS listeler (
        id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        kullanici_id INT UNSIGNED NOT NULL,
        ad           VARCHAR(80)  NOT NULL,
        aciklama     VARCHAR(300) NOT NULL DEFAULT '',
        olusturma    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT fk_liste_kullanici FOREIGN KEY (kullanici_id) REFERENCES kullanicilar(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci");

    $pdo->exec("CREATE TABLE IF NOT EXISTS liste_ogeleri (
        liste_id   INT UNSIGNED NOT NULL,
        katalog_id VARCHAR(60)  NOT NULL,
        eklenme    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (liste_id, katalog_id),
        CONSTRAINT fk_oge_liste FOREIGN KEY (liste_id) REFERENCES listeler(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci");

    // Takip: "takip_eden" üye, "takip_edilen" üyenin hareketlerini akışında görür
    $pdo->exec("CREATE TABLE IF NOT EXISTS takipler (
        takip_eden_id   INT UNSIGNED NOT NULL,
        takip_edilen_id INT UNSIGNED NOT NULL,
        olusturma       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (takip_eden_id, takip_edilen_id),
        CONSTRAINT fk_takip_eden FOREIGN KEY (takip_eden_id) REFERENCES kullanicilar(id) ON DELETE CASCADE,
        CONSTRAINT fk_takip_edilen FOREIGN KEY (takip_edilen_id) REFERENCES kullanicilar(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci");

    // Yönetici tarafından gizlenen eleştiriler (eski kurulumlara sütun eklenir)
    sutunEkle($pdo, 'yorumlar', 'gizli', 'TINYINT(1) NOT NULL DEFAULT 0');

    // Dizi bölüm takibi: hangi üye hangi dizinin hangi bölümünü izledi
    $pdo->exec("CREATE TABLE IF NOT EXISTS bolum_izleme (
        kullanici_id INT UNSIGNED NOT NULL,
        katalog_id   VARCHAR(60)  NOT NULL,
        sezon        SMALLINT UNSIGNED NOT NULL,
        bolum        SMALLINT UNSIGNED NOT NULL,
        izlenme      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (kullanici_id, katalog_id, sezon, bolum),
        CONSTRAINT fk_bolum_kullanici FOREIGN KEY (kullanici_id) REFERENCES kullanicilar(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci");

    // Bildirimler: "seni takip etti", "eleştirini faydalı buldu", "eleştirin gizlendi"
    $pdo->exec("CREATE TABLE IF NOT EXISTS bildirimler (
        id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        alici_id     INT UNSIGNED NOT NULL,
        gonderen_id  INT UNSIGNED NULL,
        tur          VARCHAR(20)  NOT NULL,
        katalog_id   VARCHAR(60)  NULL,
        okundu       TINYINT(1)   NOT NULL DEFAULT 0,
        olusturma    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT fk_bildirim_alici FOREIGN KEY (alici_id) REFERENCES kullanicilar(id) ON DELETE CASCADE,
        CONSTRAINT fk_bildirim_gonderen FOREIGN KEY (gonderen_id) REFERENCES kullanicilar(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci");

    $pdo->exec("CREATE TABLE IF NOT EXISTS tmdb_yapimlar (
        katalog_id VARCHAR(60) PRIMARY KEY,
        veri       TEXT        NOT NULL,
        eklenme    DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci");
}

/* Veritabanı satırını sitenin kullandığı kayıt dizisine çevirir. */
function kayitSatiriniCevir(array $satir): array
{
    return [
        'id'         => (int) $satir['id'],
        'katalog_id' => $satir['katalog_id'],
        'baslik'     => $satir['baslik'],
        'kategori'   => $satir['kategori'],
        'tip'        => $satir['tip'],
        'yil'        => (int) $satir['yil'],
        'durum'      => $satir['durum'],
        'puan'       => $satir['puan'] === null ? null : (int) $satir['puan'],
        'not'        => $satir['not_metni'],
        'eklenme'    => date('d.m.Y', strtotime($satir['eklenme'])),
    ];
}

/* Kullanıcının rafındaki tüm kayıtları getirir. */
function arsivGetir(PDO $pdo, int $kullaniciId): array
{
    $sorgu = $pdo->prepare('SELECT * FROM kayitlar WHERE kullanici_id = ? ORDER BY id');
    $sorgu->execute([$kullaniciId]);
    return array_map('kayitSatiriniCevir', $sorgu->fetchAll());
}

/* Tek bir kaydı id ile veritabanından getirir. Sorguda kullanıcı kimliği de
   olduğundan başka bir üyenin kaydı hiçbir zaman gelmez; kayıt yoksa ya da
   başkasınınsa null döner. */
function kayitGetir(PDO $pdo, int $kullaniciId, int $id): ?array
{
    $sorgu = $pdo->prepare('SELECT * FROM kayitlar WHERE id = ? AND kullanici_id = ?');
    $sorgu->execute([$id, $kullaniciId]);
    $satir = $sorgu->fetch();
    return $satir === false ? null : kayitSatiriniCevir($satir);
}

/* Adresten ya da formdan gelen id'yi doğrular: yalnızca pozitif tam sayı
   kabul edilir ("abc", "-3", "5.5", boş → null). */
function idAl($deger): ?int
{
    if (!is_string($deger) || !ctype_digit($deger) || strlen($deger) > 10) {
        return null;
    }
    $id = (int) $deger;
    return $id > 0 ? $id : null;
}

/* Rafa yeni kayıt ekler; yeni kaydın id'sini döndürür.
   Başlık, kategori, tip ve yıl katalogdan kopyalanır. */
function kayitEkle(PDO $pdo, int $kullaniciId, string $katalogId, string $durum, ?int $puan, string $not, array $katalog): int
{
    $film = $katalog[$katalogId];
    $sorgu = $pdo->prepare('INSERT INTO kayitlar (kullanici_id, katalog_id, baslik, kategori, tip, yil, durum, puan, not_metni, guncelleme)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $sorgu->execute([$kullaniciId, $katalogId, $film['baslik'], $film['kategori'], $film['tip'], (int) $film['yil'], $durum, $puan, $not, date('Y-m-d H:i:s')]);
    return (int) $pdo->lastInsertId();
}

/* Kaydın durumunu, puanını ve notunu değiştirir (yalnızca kullanıcının kendi kaydı). */
function kayitGuncelle(PDO $pdo, int $kullaniciId, int $id, string $durum, ?int $puan, string $not): void
{
    $sorgu = $pdo->prepare('UPDATE kayitlar SET durum = ?, puan = ?, not_metni = ?, guncelleme = ? WHERE id = ? AND kullanici_id = ?');
    $sorgu->execute([$durum, $puan, $not, date('Y-m-d H:i:s'), $id, $kullaniciId]);
}

/* Kaydı siler (yalnızca kullanıcının kendi kaydı). */
function kayitSil(PDO $pdo, int $kullaniciId, int $id): bool
{
    $sorgu = $pdo->prepare('DELETE FROM kayitlar WHERE id = ? AND kullanici_id = ?');
    $sorgu->execute([$id, $kullaniciId]);
    return $sorgu->rowCount() > 0;
}

/* Demo hesabının rafını data.php'deki başlangıç kayıtlarıyla doldurur (en az 5 örnek kayıt).
   Hepsi tek bir işlem (transaction) içinde eklenir: ya hepsi ya hiçbiri.
   Bu kasetler üyenin kendi hareketi olmadığından "son hareket" tarihi boş bırakılır
   ve takip akışında görünmezler. Yeni üyelerin rafı ise boş başlar. */
function baslangicRafiniKur(PDO $pdo, int $kullaniciId, array $baslangicKayitlari, array $katalog): void
{
    $pdo->beginTransaction();
    foreach ($baslangicKayitlari as [$sira, $katalogId, $durum, $puan, $not]) {
        kayitEkle($pdo, $kullaniciId, $katalogId, $durum, $puan, $not, $katalog);
    }
    $sorgu = $pdo->prepare('UPDATE kayitlar SET guncelleme = NULL WHERE kullanici_id = ?');
    $sorgu->execute([$kullaniciId]);
    $pdo->commit();
}

/* TMDB'den rafa eklenen yapımın bilgilerini herkesin kullanabileceği şekilde saklar. */
function tmdbYapimKaydet(PDO $pdo, string $katalogId, array $yapim): void
{
    $sorgu = $pdo->prepare('INSERT IGNORE INTO tmdb_yapimlar (katalog_id, veri) VALUES (?, ?)');
    $sorgu->execute([$katalogId, json_encode($yapim, JSON_UNESCAPED_UNICODE)]);
}

/* Sabit katalog ile TMDB'den eklenmiş yapımları birleştirir. */
function katalogBirlestir(PDO $pdo, array $katalog): array
{
    foreach ($pdo->query('SELECT katalog_id, veri FROM tmdb_yapimlar') as $satir) {
        $yapim = json_decode($satir['veri'], true);
        if (is_array($yapim) && !isset($katalog[$satir['katalog_id']])) {
            $katalog[$satir['katalog_id']] = $yapim;
        }
    }
    return $katalog;
}


/* ---------- 2b. KULLANICI GİRİŞİ VE GÜVENLİK ---------- */

/* Kullanıcı adına göre üyeyi bulur. */
function kullaniciBul(PDO $pdo, string $kullaniciAdi): ?array
{
    $sorgu = $pdo->prepare('SELECT * FROM kullanicilar WHERE kullanici_adi = ?');
    $sorgu->execute([$kullaniciAdi]);
    return $sorgu->fetch() ?: null;
}

/* Kimliğe göre üyeyi bulur. */
function kullaniciBulId(PDO $pdo, int $id): ?array
{
    $sorgu = $pdo->prepare('SELECT id, kullanici_adi, ad FROM kullanicilar WHERE id = ?');
    $sorgu->execute([$id]);
    return $sorgu->fetch() ?: null;
}

/* İlk kurulumda hiç üye yoksa "demo" hesabını açar ve rafını örnek kasetlerle doldurur.
   Sunumda kayıt olmadan siteyi göstermek için kullanılır. */
function demoHesabiHazirla(PDO $pdo, array $baslangic, array $katalog): void
{
    if ((int) $pdo->query('SELECT COUNT(*) FROM kullanicilar')->fetchColumn() > 0) {
        return;
    }
    $id = kullaniciOlustur($pdo, DEMO_KULLANICI, 'Demo Üye', DEMO_PAROLA);
    baslangicRafiniKur($pdo, $id, $baslangic, $katalog);
}

/* Yönetici hesabı yoksa (temiz kurulum) ayarlar.php'deki YONETICI_ILK_PAROLA ile
   oluşturur. Parola tanımlı değilse hiçbir şey yapmaz. Hesap bir kez oluştuktan
   sonra bu fonksiyon onu değiştirmez. */
function yoneticiHesaplariniHazirla(PDO $pdo): void
{
    if (!defined('YONETICI_ILK_PAROLA') || YONETICI_ILK_PAROLA === '') {
        return;
    }
    foreach (YONETICILER as $kullanici_adi) {
        if (kullaniciBul($pdo, $kullanici_adi) === null) {
            $ad = defined('YONETICI_AD') ? YONETICI_AD : 'Yönetici';
            kullaniciOlustur($pdo, $kullanici_adi, $ad, YONETICI_ILK_PAROLA);
        }
    }
}

/* Giriş denemesini sınırlar: 5 hatalı denemeden sonra 60 saniye bekletir.
   Kalan bekleme süresini saniye olarak döndürür (0 = deneyebilir). */
function girisBeklemeSuresi(): int
{
    $deneme = $_SESSION['giris_deneme'] ?? ['sayi' => 0, 'zaman' => 0];
    if ($deneme['sayi'] < 5) {
        return 0;
    }
    $kalan = 60 - (time() - $deneme['zaman']);
    if ($kalan <= 0) {
        unset($_SESSION['giris_deneme']);   // süre doldu, sayaç sıfırlanır
        return 0;
    }
    return $kalan;
}

function hataliGirisKaydet(): void
{
    $deneme = $_SESSION['giris_deneme'] ?? ['sayi' => 0, 'zaman' => 0];
    $_SESSION['giris_deneme'] = ['sayi' => $deneme['sayi'] + 1, 'zaman' => time()];
}

/* Yeni üye oluşturur. Parola düz metin olarak değil, password_hash() ile saklanır. */
function kullaniciOlustur(PDO $pdo, string $kullaniciAdi, string $ad, string $parola): int
{
    $sorgu = $pdo->prepare('INSERT INTO kullanicilar (kullanici_adi, ad, parola_hash) VALUES (?, ?, ?)');
    $sorgu->execute([$kullaniciAdi, $ad, password_hash($parola, PASSWORD_DEFAULT)]);
    return (int) $pdo->lastInsertId();
}

/* Kayıt formunu doğrular; hata yoksa boş dizi döner. */
function kayitFormunuDogrula(array $veri, PDO $pdo): array
{
    $hatalar = [];

    if (mb_strlen($veri['ad'], 'UTF-8') < 2 || mb_strlen($veri['ad'], 'UTF-8') > 60) {
        $hatalar['ad'] = 'Adınız 2 ile 60 karakter arasında olmalıdır.';
    }

    if (!preg_match('/^[a-z0-9_]{3,30}$/', $veri['kullanici_adi'])) {
        $hatalar['kullanici_adi'] = 'Kullanıcı adı 3-30 karakter olmalı; yalnızca küçük harf, rakam ve _ içerebilir.';
    } elseif (kullaniciBul($pdo, $veri['kullanici_adi']) !== null
              || in_array($veri['kullanici_adi'], YONETICILER, true)) {
        // Yönetici adları ayrılmıştır: temiz bir kurulumda başkası "furkan" diye
        // kaydolup yönetici olamasın
        $hatalar['kullanici_adi'] = 'Bu kullanıcı adı alınmış.';
    }

    if (strlen($veri['parola']) < 8) {
        $hatalar['parola'] = 'Parola en az 8 karakter olmalıdır.';
    } elseif ($veri['parola'] !== $veri['parola_tekrar']) {
        $hatalar['parola_tekrar'] = 'Parolalar birbirini tutmuyor.';
    }

    return $hatalar;
}

/* Girişten sonra oturumu açar. Oturum kimliği yenilenir (oturum sabitleme saldırısına karşı). */
function oturumAc(array $kullanici): void
{
    session_regenerate_id(true);
    $_SESSION['kullanici'] = [
        'id'            => (int) $kullanici['id'],
        'kullanici_adi' => $kullanici['kullanici_adi'],
        'ad'            => $kullanici['ad'],
    ];
}

/* Yalnızca üyelerin yapabileceği işlemlerde çağrılır. Giriş yapılmamışsa
   istenen sayfayı hatırlar (girişten sonra oraya dönülür) ve giriş sayfasına yollar. */
function girisGerekli(): void
{
    if (isset($_SESSION['kullanici'])) {
        return;
    }
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // Yalnızca kendi sayfa adımızı saklarız (başka siteye yönlendirme açığı olmasın)
        $sayfa = basename($_SERVER['SCRIPT_NAME']);
        $sorgu = $_SERVER['QUERY_STRING'] ?? '';
        $_SESSION['donus'] = $sayfa . ($sorgu !== '' ? '?' . $sorgu : '');
    }
    bildirimAyarla('hata', 'Kendi rafını tutmak için önce giriş yap ya da üye ol.');
    yonlendir('giris.php');
}

/* Girişten sonra gidilecek adres: hatırlanan sayfa ya da ana sayfa. */
function donusAdresi(): string
{
    $adres = $_SESSION['donus'] ?? 'index.php';
    unset($_SESSION['donus']);
    return preg_match('/^[a-z_]+\.php(\?.*)?$/', $adres) ? $adres : 'index.php';
}

/* Üyenin ana sayfada gördüğü raflar: kendi kasetleri + katalogdaki diğer tüm kasetler.
   Kendi kasetleri durum ve puanıyla gelir; rafında olmayanlar "katalog kaseti" olarak
   (id = 0, durum yok) eklenir ve tıklanınca film sayfasına gider.
   Böylece yeni üyenin rafları da boş görünmez. */
function katalogRafi(array $arsiv, array $katalog): array
{
    $rafta = [];
    foreach ($arsiv as $kayit) {
        $rafta[$kayit['katalog_id']] = true;
    }

    $raflar = $arsiv;
    foreach ($katalog as $anahtar => $film) {
        if (isset($rafta[$anahtar])) {
            continue;   // üyenin rafında zaten var
        }
        $raflar[] = [
            'id'         => 0,
            'katalog_id' => $anahtar,
            'baslik'     => $film['baslik'],
            'kategori'   => $film['kategori'],
            'tip'        => $film['tip'],
            'yil'        => (int) $film['yil'],
            'durum'      => '',
            'puan'       => null,
            'not'        => '',
            'eklenme'    => '',
        ];
    }
    return $raflar;
}

/* Misafirlerin gördüğü vitrin: katalogdaki kasetler, veritabanına yazılmadan,
   üyelerin rafıyla aynı yapıda hazırlanır. Misafirin izleme geçmişi olmadığı için
   durum, puan ve not BOŞ bırakılır (kimse "izlendi" bilgisini görmez). */
function vitrinArsivi(array $baslangicKayitlari, array $katalog): array
{
    $vitrin = [];
    foreach ($baslangicKayitlari as [$sira, $katalogId, $durum, $puan, $not]) {
        if (!isset($katalog[$katalogId])) {
            continue;
        }
        $film = $katalog[$katalogId];
        $vitrin[] = [
            'id'         => $sira,
            'katalog_id' => $katalogId,
            'baslik'     => $film['baslik'],
            'kategori'   => $film['kategori'],
            'tip'        => $film['tip'],
            'yil'        => (int) $film['yil'],
            'durum'      => '',
            'puan'       => null,
            'not'        => '',
            'eklenme'    => '',
        ];
    }
    return $vitrin;
}

/* CSRF koruması: her oturuma özel rastgele bir jeton üretir.
   POST formlarına gizli alan olarak eklenir; başka bir siteden gönderilen
   sahte formlar bu jetonu bilemeyeceği için reddedilir. */
function csrfJetonu(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrfAlani(): string
{
    return '<input type="hidden" name="csrf" value="' . csrfJetonu() . '">';
}

function csrfDogrula(): bool
{
    return isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], (string) $_POST['csrf']);
}

/* Bir adın baş harflerini döndürür (profil rozeti için): "Furkan Alp" → "FA" */
function basHarfler(string $ad): string
{
    $harfler = '';
    foreach (array_slice(preg_split('/\s+/u', trim($ad)), 0, 2) as $parca) {
        $harfler .= mb_strtoupper(mb_substr($parca, 0, 1, 'UTF-8'), 'UTF-8');
    }
    return $harfler !== '' ? $harfler : '?';
}


/* ---------- 2c. KAYIT YARDIMCILARI ---------- */

/* Verilen id'ye sahip kaydı bulur; bulamazsa null döndürür. */
function kayitBul(array $arsiv, int $id): ?array
{
    foreach ($arsiv as $kayit) {
        if ($kayit['id'] === $id) {
            return $kayit;
        }
    }
    return null;
}

/* Katalogdaki bir yapım zaten rafta mı? (mükerrer kayıt kontrolü) */
function rafaEklenmisMi(array $arsiv, string $katalogId): bool
{
    foreach ($arsiv as $kayit) {
        if ($kayit['katalog_id'] === $katalogId) {
            return true;
        }
    }
    return false;
}


/* ---------- 3. FİLTRELEME VE İSTATİSTİK ---------- */

/* Kayıtları kategoriye, duruma ve arama kelimesine göre süzer.
   Boş bırakılan ölçüt dikkate alınmaz. */
function kayitlariFiltrele(array $arsiv, string $kategori, string $durum, string $arama): array
{
    $sonuc = [];
    $aranan = kucukHarf($arama);

    foreach ($arsiv as $kayit) {
        if ($kategori !== '' && $kayit['kategori'] !== $kategori) {
            continue;
        }
        if ($durum !== '' && $kayit['durum'] !== $durum) {
            continue;
        }
        if ($aranan !== '') {
            $metin = kucukHarf($kayit['baslik'] . ' ' . $kayit['kategori'] . ' ' . $kayit['not']);
            if (!str_contains($metin, $aranan)) {
                continue;
            }
        }
        $sonuc[] = $kayit;
    }

    return $sonuc;
}

/* Toplam kayıt, her durumun sayısı ve tamamlanma yüzdesini hesaplar. */
function istatistikHesapla(array $arsiv, array $durumlar): array
{
    $sayac = ['toplam' => count($arsiv)];

    foreach ($durumlar as $anahtar => $ad) {
        $sayac[$anahtar] = 0;
    }
    foreach ($arsiv as $kayit) {
        if (isset($sayac[$kayit['durum']])) {   // misafir vitrininde durum yoktur
            $sayac[$kayit['durum']]++;
        }
    }

    $sayac['yuzde'] = $sayac['toplam'] > 0
        ? round($sayac['tamamlandi'] / $sayac['toplam'] * 100)
        : 0;

    return $sayac;
}


/* ---------- 4. FORM DOĞRULAMA ---------- */

/* Hem ekleme hem güncelleme formunda ortak olan alanları kontrol eder:
   durum (zorunlu), puan (isteğe bağlı, 1-10) ve not (en fazla 200 karakter). */
function durumPuanNotDogrula(array $veri, array $durumlar): array
{
    $hatalar = [];

    // Durum (zorunlu)
    if ($veri['durum'] === '') {
        $hatalar['durum'] = 'Lütfen izleme durumunu seçin.';
    } elseif (!isset($durumlar[$veri['durum']])) {
        $hatalar['durum'] = 'Geçersiz bir durum gönderildi.';
    }

    // Puan (isteğe bağlı ama verilirse 1-10 arası olmalı)
    if ($veri['puan'] !== '') {
        if (!ctype_digit($veri['puan']) || (int) $veri['puan'] < 1 || (int) $veri['puan'] > 10) {
            $hatalar['puan'] = 'Puan 1 ile 10 arasında bir sayı olmalıdır.';
        } elseif ($veri['durum'] === 'izlenecek') {
            $hatalar['puan'] = 'Henüz izlemediğiniz bir yapıma puan veremezsiniz.';
        }
    }

    // Not (isteğe bağlı, en fazla 200 karakter)
    if (mb_strlen($veri['not'], 'UTF-8') > 200) {
        $hatalar['not'] = 'Not en fazla 200 karakter olabilir.';
    }

    return $hatalar;
}

/* Ekleme formunu doğrular: önce yapım seçimini, sonra ortak alanları kontrol eder.
   Hata yoksa boş dizi, hata varsa [alan_adi => mesaj] dizisi döndürür. */
function formuDogrula(array $veri, array $katalog, array $durumlar, array $arsiv): array
{
    $hatalar = [];

    // Yapım seçimi (zorunlu)
    if ($veri['katalog_id'] === '') {
        $hatalar['katalog_id'] = 'Lütfen raftan bir yapım seçin.';
    } elseif (!isset($katalog[$veri['katalog_id']])) {
        $hatalar['katalog_id'] = 'Seçilen yapım katalogda bulunamadı.';
    } elseif (rafaEklenmisMi($arsiv, $veri['katalog_id'])) {
        $hatalar['katalog_id'] = '"' . $katalog[$veri['katalog_id']]['baslik'] . '" zaten rafınızda.';
    }

    // Ortak alanları ekle (array_merge iki diziyi birleştirir)
    return array_merge($hatalar, durumPuanNotDogrula($veri, $durumlar));
}


/* ---------- 5. SIRALAMA VE RAPORLAMA ---------- */

/* Ölçüte göre varsayılan sıralama yönü: ad ve eklenme sırası artan,
   puan ve yıl azalan (en yüksek / en yeni önce). */
function varsayilanYon(string $olcut): string
{
    return in_array($olcut, ['puan', 'yil'], true) ? 'azalan' : 'artan';
}

/* Kayıt dizisini PHP tarafında sıralar (misafir vitrini ve katalog kasetleri için;
   üyenin kendi kayıtları veritabanında ORDER BY ile sıralanır, bkz. kayitlariAra).
   $yon verilmezse ölçütün varsayılan yönü kullanılır. Puanı olmayanlar her iki
   yönde de en sona konur; eşitlikte id'ye bakılır. */
function kayitlariSirala(array $kayitlar, string $olcut, ?string $yon = null): array
{
    $yon = $yon ?? varsayilanYon($olcut);
    $carpan = $yon === 'azalan' ? -1 : 1;

    usort($kayitlar, function (array $a, array $b) use ($olcut, $carpan): int {
        // Katalog kasetleri (id = 0) üyenin kendi kasetlerinden sonra gelir
        $aId = $a['id'] ?: PHP_INT_MAX;
        $bId = $b['id'] ?: PHP_INT_MAX;

        switch ($olcut) {
            case 'ad':
                $fark = strcmp(kucukHarf($a['baslik']), kucukHarf($b['baslik']));
                break;
            case 'yil':
                $fark = $a['yil'] <=> $b['yil'];
                break;
            case 'puan':
                if (($a['puan'] === null) !== ($b['puan'] === null)) {
                    return $a['puan'] === null ? 1 : -1;   // puansızlar en sona
                }
                $fark = ($a['puan'] ?? 0) <=> ($b['puan'] ?? 0);
                break;
            default: // 'eklenme' ve 'id': kayıtlar eklendikçe id büyür
                $fark = $aId <=> $bId;
        }
        return $fark !== 0 ? $fark * $carpan : ($aId <=> $bId) * $carpan;
    });

    return $kayitlar;
}

/* Üyenin kendi kayıtlarında arama, filtreleme ve sıralama: tek bir hazırlanmış sorgu.
   - Arama: başlık, tür veya not içinde kelime (LIKE ?, büyük/küçük harfe duyarsız)
   - Filtre: kategori = ?, durum = ? (boş bırakılan koşul eklenmez)
   - Sıralama: sütun ve yön yalnızca data.php'deki listelerden seçilir;
     kullanıcıdan gelen metin hiçbir zaman ORDER BY'a doğrudan yazılmaz. */
function kayitlariAra(PDO $pdo, int $kullaniciId, string $arama, string $kategori, string $durum,
                      string $siralama, string $yon, array $sutunlar): array
{
    $sql = 'SELECT * FROM kayitlar WHERE kullanici_id = ?';
    $degerler = [$kullaniciId];

    if ($arama !== '') {
        // % ve _ LIKE'ta joker karakterdir; kullanıcı yazdıysa düz karakter olarak aranır
        $kalip = '%' . addcslashes($arama, '%_\\') . '%';
        /* Tablo Türkçe karşılaştırma kuralını (utf8mb4_turkish_ci) kullanır: "CADILAR" ile
           "Cadılar" eşleşir ama bu kurala göre I'nın küçüğü ı olduğundan "inter" ile
           "Interstellar" eşleşmez. Bu yüzden her sütun bir de genel kuralla
           (utf8mb4_unicode_ci) karşılaştırılır; ikisinden biri tutarsa kayıt bulunur. */
        $kosullar = [];
        foreach (['baslik', 'kategori', 'not_metni'] as $sutun) {
            $kosullar[] = "$sutun LIKE ? OR $sutun LIKE ? COLLATE utf8mb4_unicode_ci";
            array_push($degerler, $kalip, $kalip);
        }
        $sql .= ' AND (' . implode(' OR ', $kosullar) . ')';
    }
    if ($kategori !== '') {
        $sql .= ' AND kategori = ?';
        $degerler[] = $kategori;
    }
    if ($durum !== '') {
        $sql .= ' AND durum = ?';
        $degerler[] = $durum;
    }

    $sutun = $sutunlar[$siralama] ?? 'id';
    $yonSql = $yon === 'azalan' ? 'DESC' : 'ASC';
    $sql .= ' ORDER BY ' . ($sutun === 'puan' ? 'puan IS NULL, ' : '') . "$sutun $yonSql, id $yonSql";

    $sorgu = $pdo->prepare($sql);
    $sorgu->execute($degerler);
    return array_map('kayitSatiriniCevir', $sorgu->fetchAll());
}

/* Puanı olan kayıtların ortalamasını hesaplar (puanlı kayıt yoksa null). */
function ortalamaPuan(array $kayitlar): ?float
{
    $toplam = 0;
    $adet = 0;
    foreach ($kayitlar as $kayit) {
        if ($kayit['puan'] !== null) {
            $toplam += $kayit['puan'];
            $adet++;
        }
    }
    return $adet > 0 ? round($toplam / $adet, 1) : null;
}

/* Her tür (raf) için toplam, durumlara göre sayı ve ortalama puan hesaplar. */
function turIstatistikleri(array $arsiv, array $kategoriler, array $durumlar): array
{
    $sonuc = [];

    foreach ($kategoriler as $kategori) {
        $raftakiler = kayitlariFiltrele($arsiv, $kategori, '', '');

        $satir = [
            'kategori' => $kategori,
            'toplam'   => count($raftakiler),
            'ortalama' => ortalamaPuan($raftakiler),
        ];
        foreach ($durumlar as $anahtar => $ad) {
            $satir[$anahtar] = count(kayitlariFiltrele($raftakiler, '', $anahtar, ''));
        }

        $sonuc[] = $satir;
    }

    return $sonuc;
}

/* En yüksek puanlı kayıtları döndürür (puansızlar hariç). */
function enYuksekPuanlilar(array $arsiv, int $adet): array
{
    $puanlilar = [];
    foreach ($arsiv as $kayit) {
        if ($kayit['puan'] !== null) {
            $puanlilar[] = $kayit;
        }
    }
    return array_slice(kayitlariSirala($puanlilar, 'puan'), 0, $adet);
}


/* ---------- 6. "BU AKŞAM NE İZLESEM?" ÖNERİ SİSTEMİ ---------- */

/* Yapımın yılı seçilen döneme uyuyor mu? */
function donemeUygunMu(int $yil, string $donem): bool
{
    switch ($donem) {
        case 'klasik': return $yil < 1990;
        case '90lar':  return $yil >= 1990 && $yil < 2000;
        case 'yeni':   return $yil >= 2000;
        default:       return true; // 'hepsi' = fark etmez
    }
}

/* Kullanıcının tercihlerine uyan yapımları bulur ve uygunluk puanına göre sıralar.
   Adaylar iki yerden gelir:
     - 'raf'     : rafındaki izlenecek (ve istenirse izlenmekte olan) kasetler
     - 'katalog' : katalogda olup henüz rafında olmayan yapımlar (yeni keşif)
   Uygunluk puanı = kullanıcının o türe verdiği ortalama puan + durum bonusu.
   Böylece en çok sevdiği türlerdeki yapımlar öne çıkar. */
function oneriBul(array $arsiv, array $katalog, array $kategoriler, array $durumlar, array $tercih): array
{
    // 1. Kullanıcının zevki: her türe verdiği ortalama puan
    $tur_ortalamasi = [];
    foreach (turIstatistikleri($arsiv, $kategoriler, $durumlar) as $satir) {
        $tur_ortalamasi[$satir['kategori']] = $satir['ortalama'];
    }
    $genel_ortalama = ortalamaPuan($arsiv) ?? 7.0;

    // 2. Aday listesini topla
    $adaylar = [];

    if ($tercih['kaynak'] !== 'katalog') {
        foreach ($arsiv as $kayit) {
            $uygun_durum = $kayit['durum'] === 'izlenecek'
                || ($tercih['yarim'] && $kayit['durum'] === 'izleniyor');
            if ($uygun_durum) {
                $adaylar[] = $kayit + ['kaynak' => 'raf'];
            }
        }
    }

    if ($tercih['kaynak'] !== 'raf') {
        foreach ($katalog as $anahtar => $film) {
            if (!rafaEklenmisMi($arsiv, $anahtar)) {
                $adaylar[] = $film + ['katalog_id' => $anahtar, 'kaynak' => 'katalog', 'durum' => null];
            }
        }
    }

    // 3. Tercihlere göre süz, her adaya puan ve gerekçe ver
    $oneriler = [];
    foreach ($adaylar as $aday) {
        if ($tercih['kategori'] !== '' && $aday['kategori'] !== $tercih['kategori']) {
            continue;
        }
        if ($tercih['tip'] !== '' && $aday['tip'] !== $tercih['tip']) {
            continue;
        }
        if (!donemeUygunMu($aday['yil'], $tercih['donem'])) {
            continue;
        }

        $nedenler = [];
        $ortalama = $tur_ortalamasi[$aday['kategori']] ?? null;

        if ($ortalama !== null) {
            $puan = $ortalama;
            $nedenler[] = $aday['kategori'] . ' türüne ortalama ' . number_format($ortalama, 1, ',', '') . ' puan vermişsin.';
        } else {
            $puan = $genel_ortalama - 1;   // hiç puanlanmamış tür: biraz geride
            $nedenler[] = 'Bu türde henüz puanın yok, farklı bir şey denemek için iyi bir fırsat.';
        }

        if ($aday['durum'] === 'izleniyor') {
            $puan += 2;
            $nedenler[] = 'Yarıda bıraktın, bitirme zamanı.';
        } elseif ($aday['durum'] === 'izlenecek') {
            $puan += 1.5;
            $nedenler[] = 'Zaten izlenecekler listende bekliyor.';
        } else {
            $nedenler[] = 'Rafında yok, yeni bir keşif olabilir.';
        }

        $aday['uygunluk'] = $puan;
        $aday['nedenler'] = $nedenler;
        $oneriler[] = $aday;
    }

    // 4. En uygun olan en üstte
    usort($oneriler, fn(array $a, array $b): int => $b['uygunluk'] <=> $a['uygunluk']);

    return $oneriler;
}


/* ---------- 7. HAFTALIK TV REHBERİ ---------- */

/* İzlenen ve izlenecek kasetlerden bu haftanın yayın akışını oluşturur.
   - Her gün 21.00'de bir "akşam kuşağı" yayını vardır.
   - Cuma ve cumartesi 23.30'da bir "gece kuşağı" eklenir.
   - Pazar 15.00'te en yüksek puanlı kaset "Pazar matinesi" olarak tekrar yayınlanır.
   Hafta numarasına göre sıra kaydırılır; böylece her hafta farklı bir akış çıkar
   ama aynı hafta içinde sayfa her açıldığında aynı kalır. */
function haftalikRehberOlustur(array $arsiv, array $gun_adlari, int $simdi): array
{
    // Yayınlanacak adaylar: önce yarıda kalanlar, sonra izlenecekler
    $adaylar = [];
    foreach (['izleniyor', 'izlenecek'] as $durum) {
        foreach ($arsiv as $kayit) {
            if ($kayit['durum'] === $durum) {
                $adaylar[] = $kayit;
            }
        }
    }

    // Kanal numarası = kasetin raftaki sırası
    $kanallar = [];
    foreach ($arsiv as $sira => $kayit) {
        $kanallar[$kayit['id']] = str_pad((string) ($sira + 1), 2, '0', STR_PAD_LEFT);
    }

    $adet     = count($adaylar);
    $kaydirma = $adet > 0 ? (int) date('W', $simdi) % $adet : 0;
    $pazartesi = strtotime('monday this week', $simdi);
    $matine   = enYuksekPuanlilar($arsiv, 1)[0] ?? null;

    $hafta = [];
    for ($gun = 0; $gun < 7; $gun++) {
        $tarih = strtotime('+' . $gun . ' day', $pazartesi);
        $yayinlar = [];

        if ($gun === 6 && $matine !== null) {
            $yayinlar[] = ['saat' => '15.00', 'kayit' => $matine, 'etiket' => 'Pazar matinesi · Tekrar'];
        }

        if ($adet > 0) {
            $kayit = $adaylar[($kaydirma + $gun) % $adet];
            if ($kayit['tip'] === 'Dizi') {
                $etiket = $kayit['durum'] === 'izleniyor' ? 'Yeni bölüm' : '1. bölüm';
            } else {
                $etiket = 'Akşam sineması';
            }
            $yayinlar[] = ['saat' => '21.00', 'kayit' => $kayit, 'etiket' => $etiket];

            if (($gun === 4 || $gun === 5) && $adet > 1) {
                $gece = $adaylar[($kaydirma + $gun + intdiv($adet, 2)) % $adet];
                $yayinlar[] = ['saat' => '23.30', 'kayit' => $gece, 'etiket' => 'Gece kuşağı'];
            }
        }

        foreach ($yayinlar as $i => $yayin) {
            $yayinlar[$i]['kanal'] = $kanallar[$yayin['kayit']['id']];
        }

        $hafta[] = [
            'tarih'    => $tarih,
            'gun_adi'  => $gun_adlari[(int) date('N', $tarih)],
            'bugun'    => date('Y-m-d', $tarih) === date('Y-m-d', $simdi),
            'yayinlar' => $yayinlar,
        ];
    }

    return $hafta;
}


/* ---------- 7b. "NEREDE İZLENİR?": TMDB'DEN CANLI PLATFORM VERİSİ ---------- */

/* TMDB API'sine istek gönderir ve JSON cevabını PHP dizisine çevirir.
   Başarısız olursa null döndürür, sebebini $hata değişkenine yazar.
   Not: İstek sunucu tarafında (PHP) yapılır; tarayıcı tarafında asenkron istek yoktur. */
function tmdbIstek(string $yol, ?string &$hata = null): ?array
{
    $anahtar = TMDB_API_ANAHTARI;
    $adres = 'https://api.themoviedb.org/3/' . $yol;
    $basliklar = ['Accept: application/json'];

    // Uzun anahtar = v4 "Read Access Token" (başlıkta gönderilir), kısa anahtar = v3 "API Key"
    if (strlen($anahtar) > 40) {
        $basliklar[] = 'Authorization: Bearer ' . $anahtar;
    } else {
        $adres .= (str_contains($adres, '?') ? '&' : '?') . 'api_key=' . urlencode($anahtar);
    }

    if (function_exists('curl_init')) {
        $istek = curl_init($adres);
        curl_setopt_array($istek, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 5,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_HTTPHEADER     => $basliklar,
        ]);

        // XAMPP'ta sertifika dosyası tanımlı değilse bilinen konumlardan birini kullan
        foreach ([dirname(PHP_BINARY) . '/extras/ssl/cacert.pem',
                  dirname(PHP_BINARY, 2) . '/apache/bin/curl-ca-bundle.crt'] as $ca) {
            if (ini_get('curl.cainfo') === '' && is_file($ca)) {
                curl_setopt($istek, CURLOPT_CAINFO, $ca);
                break;
            }
        }

        $cevap = curl_exec($istek);
        $kod   = curl_getinfo($istek, CURLINFO_HTTP_CODE);
        if ($cevap === false) {
            $hata = 'Bağlantı kurulamadı (' . curl_error($istek) . ')';
            return null;
        }
    } else {
        $baglam = stream_context_create(['http' => [
            'header' => implode("\r\n", $basliklar), 'timeout' => 5, 'ignore_errors' => true,
        ]]);
        $cevap = @file_get_contents($adres, false, $baglam);
        $kod = 200;
        if ($cevap === false) {
            $hata = 'Bağlantı kurulamadı';
            return null;
        }
        if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $e)) {
            $kod = (int) $e[1];
        }
    }

    if ($kod === 401) {
        $hata = 'API anahtarı geçersiz';
        return null;
    }
    if ($kod !== 200) {
        $hata = 'TMDB ' . $kod . ' kodu döndürdü';
        return null;
    }

    $veri = json_decode($cevap, true);
    if (!is_array($veri)) {
        $hata = 'Cevap okunamadı';
        return null;
    }
    return $veri;
}

/* Bir yapımın Türkiye'de hangi platformlarda olduğunu TMDB'den öğrenir.
   Dönen dizi:
     'durum'   => 'tamam' | 'yok' | 'hata' | 'anahtar_yok'
     'abonelik', 'ucretsiz', 'kirala', 'satin' => [ ['ad' => ..., 'logo' => ...], ... ]
     'zaman'   => kontrol zamanı, 'mesaj' => hata açıklaması
   Aynı yapım için cevap TMDB_ONBELLEK_SN süresince oturumda saklanır. */
function izlemeSecenekleriGetir(string $katalogId, array $film): array
{
    if (TMDB_API_ANAHTARI === '' || !isset($film['tmdb'])) {
        return ['durum' => 'anahtar_yok'];
    }

    // 1. Önbellekte taze bir cevap varsa onu kullan
    $onbellek = $_SESSION['tmdb_onbellek'][$katalogId] ?? null;
    if ($onbellek !== null && time() - $onbellek['zaman'] < TMDB_ONBELLEK_SN) {
        return $onbellek;
    }

    // 2. TMDB'ye sor: /movie/111/watch/providers veya /tv/1396/watch/providers
    [$tur, $tmdb_id] = $film['tmdb'];
    $hata = null;
    $veri = tmdbIstek($tur . '/' . $tmdb_id . '/watch/providers', $hata);

    if ($veri === null) {
        return ['durum' => 'hata', 'mesaj' => $hata];   // hatalar önbelleğe alınmaz
    }

    // 3. Yalnızca Türkiye bölgesindeki sonuçları ayıkla
    $bolge = $veri['results'][TMDB_BOLGE] ?? [];
    $sonuc = ['durum' => 'yok', 'zaman' => time(), 'abonelik' => [], 'ucretsiz' => [], 'kirala' => [], 'satin' => []];

    // TMDB alan adı => bizim başlığımız
    $turler = ['flatrate' => 'abonelik', 'free' => 'ucretsiz', 'ads' => 'ucretsiz', 'rent' => 'kirala', 'buy' => 'satin'];
    foreach ($turler as $tmdb_alani => $bizim_alan) {
        foreach ($bolge[$tmdb_alani] ?? [] as $saglayici) {
            $sonuc[$bizim_alan][] = [
                'ad'   => $saglayici['provider_name'],
                'logo' => isset($saglayici['logo_path']) ? 'https://image.tmdb.org/t/p/w92' . $saglayici['logo_path'] : null,
            ];
            $sonuc['durum'] = 'tamam';
        }
    }

    $_SESSION['tmdb_onbellek'][$katalogId] = $sonuc;
    return $sonuc;
}

/* "Nerede izlenir?" kutusunu HTML olarak üretir.
   Yalnızca TMDB'nin doğruladığı platformlar gösterilir; tahmin yapılmaz. */
function nereDeIzlenirOlustur(array $secenekler, string $baslik, string $justwatch_arama, array $platformlar): string
{
    $justwatch = guvenli($justwatch_arama . urlencode($baslik));
    $html = '<div class="nerede-izlenir">';
    $html .= '<p class="nerede-baslik">Türkiye\'de nerede izlenir?</p>';

    if ($secenekler['durum'] === 'tamam') {
        $basliklar = ['abonelik' => 'Abonelikle izle', 'ucretsiz' => 'Ücretsiz', 'kirala' => 'Kirala', 'satin' => 'Satın al'];

        foreach ($basliklar as $alan => $etiket) {
            if (count($secenekler[$alan]) === 0) {
                continue;
            }
            $html .= '<div class="saglayici-grup"><span class="saglayici-etiket">' . $etiket . '</span><div class="platformlar">';

            $gosterilen = [];
            foreach ($secenekler[$alan] as $saglayici) {
                if (in_array($saglayici['ad'], $gosterilen, true)) {
                    continue;   // aynı platform iki kez listelenmesin
                }
                $gosterilen[] = $saglayici['ad'];

                // Platformun kendi sitesinde arama adresi (bilinmiyorsa JustWatch)
                $hedef = $justwatch;
                foreach ($platformlar as $anahtar_kelime => $arama) {
                    if (stripos($saglayici['ad'], $anahtar_kelime) !== false) {
                        $hedef = guvenli($arama . urlencode($baslik));
                        break;
                    }
                }

                $logo = $saglayici['logo'] !== null
                    ? '<img src="' . guvenli($saglayici['logo']) . '" alt="" loading="lazy">'
                    : '';
                $html .= '<a class="platform" href="' . $hedef . '" target="_blank" rel="noopener">' . $logo . guvenli($saglayici['ad']) . '</a>';
            }
            $html .= '</div></div>';
        }
        $html .= '<p class="nerede-not">✓ Son kontrol: ' . date('d.m.Y H.i', $secenekler['zaman'])
               . ' · Kaynak: <a href="https://www.themoviedb.org" target="_blank" rel="noopener">TMDB</a> / JustWatch</p>';

    } elseif ($secenekler['durum'] === 'yok') {
        $html .= '<p class="nerede-yok">Bu yapım şu an Türkiye\'de hiçbir dijital platformda yok. Üyelik almana gerek yok.</p>';
        $html .= '<p class="nerede-not">Son kontrol: ' . date('d.m.Y H.i', $secenekler['zaman'])
               . ' · <a href="' . $justwatch . '" target="_blank" rel="noopener">Eklenince haber almak için JustWatch ↗</a></p>';

    } else {
        // Anahtar yok veya bağlantı hatası: tahmin yerine kullanıcıyı kontrol edebileceği yere yönlendir
        $sebep = $secenekler['durum'] === 'hata'
            ? 'Platform bilgisi şu an alınamadı (' . guvenli($secenekler['mesaj'] ?? 'bilinmeyen hata') . ').'
            : 'Platform bilgisi için TMDB bağlantısı kurulmamış.';
        $html .= '<p class="nerede-yok">' . $sebep . '</p>';
        $html .= '<a class="nerede-ana" href="' . $justwatch . '" target="_blank" rel="noopener">Üyelik almadan önce JustWatch\'tan kontrol et ↗</a>';
    }

    $html .= '</div>';
    return $html;
}


/* ---------- 7c. SINIRSIZ KATALOG: TMDB'DE ARAMA VE YAPIM BİLGİLERİ ---------- */

/* TMDB'deki bir yapımın bizim katalogdaki anahtarını bulur.
   Yapım hazır katalogda zaten varsa (ör. 'breaking-bad') o anahtar döner;
   böylece aynı yapım rafa iki farklı anahtarla eklenemez. */
function katalogAnahtariBul(array $katalog, string $tur, int $id): string
{
    foreach ($katalog as $anahtar => $film) {
        if (isset($film['tmdb']) && $film['tmdb'][0] === $tur && $film['tmdb'][1] === $id) {
            return $anahtar;
        }
    }
    return 'tmdb-' . $tur . '-' . $id;
}

/* TMDB'de film ve dizi arar. Her sonuç için kısa bilgi döndürür. */
function tmdbAra(string $sorgu, array $katalog, ?string &$hata = null): ?array
{
    $veri = tmdbIstek('search/multi?language=tr-TR&include_adult=false&query=' . urlencode($sorgu), $hata);
    if ($veri === null) {
        return null;
    }

    $sonuclar = [];
    foreach ($veri['results'] ?? [] as $s) {
        if (!in_array($s['media_type'] ?? '', ['movie', 'tv'], true)) {
            continue;   // kişileri (oyuncu vb.) atla
        }
        $tarih = $s['release_date'] ?? $s['first_air_date'] ?? '';
        $sonuclar[] = [
            'anahtar' => katalogAnahtariBul($katalog, $s['media_type'], (int) $s['id']),
            'tur'     => $s['media_type'],
            'id'      => (int) $s['id'],
            'baslik'  => $s['title'] ?? $s['name'] ?? '?',
            'orijinal'=> $s['original_title'] ?? $s['original_name'] ?? '',
            'tip'     => $s['media_type'] === 'tv' ? 'Dizi' : 'Film',
            'yil'     => $tarih !== '' ? (int) substr($tarih, 0, 4) : null,
            'poster'  => !empty($s['poster_path']) ? 'https://image.tmdb.org/t/p/w185' . $s['poster_path'] : null,
        ];
    }
    return array_slice($sonuclar, 0, 12);
}

/* TMDB türlerinden bizim rafımızı bulur (eşleşme yoksa Dram). */
function tmdbRafBul(array $tur_kimlikleri, array $tmdb_tur_raf): string
{
    foreach ($tur_kimlikleri as $kimlik) {
        if (isset($tmdb_tur_raf[$kimlik])) {
            return $tmdb_tur_raf[$kimlik];
        }
    }
    return 'Dram';
}

/* Bir yapımın ayrıntılarını TMDB'den alır ve katalog biçimine çevirir:
   başlık, tip, yıl, raf, Türkçe özet, afiş, en uygun fragman, renk. */
function tmdbYapimGetir(string $tur, int $id, array $tmdb_tur_raf, array $sirt_renkleri, ?string &$hata = null): ?array
{
    if (!in_array($tur, ['movie', 'tv'], true) || $id <= 0) {
        $hata = 'Geçersiz yapım';
        return null;
    }

    $veri = tmdbIstek($tur . '/' . $id . '?language=tr-TR&append_to_response=videos&include_video_language=tr,en', $hata);
    if ($veri === null) {
        return null;
    }

    // Başlık: İngilizce ya da Türkçe yapımlarda orijinal ad, diğerlerinde Türkçe ad
    $orijinal = $veri['original_title'] ?? $veri['original_name'] ?? '';
    $turkce   = $veri['title'] ?? $veri['name'] ?? $orijinal;
    $baslik   = in_array($veri['original_language'] ?? '', ['en', 'tr'], true) && $orijinal !== '' ? $orijinal : $turkce;

    $tarih = $veri['release_date'] ?? $veri['first_air_date'] ?? '';

    // Fragman seçimi: önce "Trailer", sonra "Teaser"; Türkçe olan öne geçer
    $fragman = '';
    $en_iyi  = 99;
    foreach ($veri['videos']['results'] ?? [] as $video) {
        if (($video['site'] ?? '') !== 'YouTube') {
            continue;
        }
        $puan = ['Trailer' => 0, 'Teaser' => 2][$video['type'] ?? ''] ?? 5;
        $puan += ($video['iso_639_1'] ?? '') === 'tr' ? 0 : 1;
        if ($puan < $en_iyi) {
            $en_iyi  = $puan;
            $fragman = $video['key'];
        }
    }

    $tur_kimlikleri = array_map(fn($g) => $g['id'], $veri['genres'] ?? []);

    return [
        'baslik'   => $baslik,
        'yerel'    => $turkce !== $baslik ? $turkce : '',
        'tip'      => $tur === 'tv' ? 'Dizi' : 'Film',
        'yil'      => $tarih !== '' ? (int) substr($tarih, 0, 4) : 0,
        'kategori' => tmdbRafBul($tur_kimlikleri, $tmdb_tur_raf),
        'fragman'  => $fragman,
        'renk'     => $sirt_renkleri[$id % count($sirt_renkleri)],
        'tmdb'     => [$tur, $id],
        'poster'   => !empty($veri['poster_path']) ? 'https://image.tmdb.org/t/p/w500' . $veri['poster_path'] : null,
        'ozet'     => trim($veri['overview'] ?? ''),
    ];
}


/* Bir yapımın yönetmenini (dizilerde yaratıcısını), süresini ve ilk 6 oyuncusunu TMDB'den alır.
   Sonuç oturumda 24 saat saklanır; bağlantı yoksa 'durum' => 'yok' döner ve bölüm gösterilmez. */
function tmdbEkipGetir(string $katalogId, array $film): array
{
    if (TMDB_API_ANAHTARI === '' || !isset($film['tmdb'])) {
        return ['durum' => 'yok'];
    }

    $onbellek = $_SESSION['tmdb_ekip3'][$katalogId] ?? null;
    if ($onbellek !== null && time() - $onbellek['zaman'] < 24 * 3600) {
        return $onbellek;
    }

    [$tur, $tmdb_id] = $film['tmdb'];
    $hata = null;
    $veri = tmdbIstek($tur . '/' . $tmdb_id . '?language=tr-TR&append_to_response=credits,recommendations', $hata);
    if ($veri === null) {
        return ['durum' => 'yok'];
    }

    // Filmlerde ekipten "Director", dizilerde "created_by" (yaratıcı)
    $yonetmenler = [];   // [kimlik => ad] (kimlik, kişi sayfasına bağlantı için)
    if ($tur === 'movie') {
        foreach ($veri['credits']['crew'] ?? [] as $kisi) {
            if (($kisi['job'] ?? '') === 'Director') {
                $yonetmenler[(int) $kisi['id']] = $kisi['name'];
            }
        }
    } else {
        foreach ($veri['created_by'] ?? [] as $kisi) {
            $yonetmenler[(int) $kisi['id']] = $kisi['name'];
        }
    }

    // Benzer yapımlar (TMDB önerileri), en fazla 6
    $benzerler = [];
    foreach (array_slice($veri['recommendations']['results'] ?? [], 0, 6) as $b) {
        $benzerler[] = tmdbKartBilgisi($b, $b['media_type'] ?? $tur);
    }

    $oyuncular = [];
    foreach (array_slice($veri['credits']['cast'] ?? [], 0, 6) as $kisi) {
        $oyuncular[] = [
            'id'       => (int) $kisi['id'],
            'ad'       => $kisi['name'],
            'karakter' => $kisi['character'] ?? '',
            'foto'     => !empty($kisi['profile_path']) ? 'https://image.tmdb.org/t/p/w185' . $kisi['profile_path'] : null,
        ];
    }

    $sure = $veri['runtime'] ?? ($veri['episode_run_time'][0] ?? null);

    $sonuc = [
        'durum'           => 'tamam',
        'zaman'           => time(),
        'yonetmen_etiket' => $tur === 'movie' ? 'Yönetmen' : 'Yaratıcı',
        'yonetmenler'     => $yonetmenler,
        'tmdb_puan'       => isset($veri['vote_average']) ? round((float) $veri['vote_average'], 1) : null,
        'tmdb_oy'         => (int) ($veri['vote_count'] ?? 0),
        'benzerler'       => $benzerler,
        'oyuncular'       => $oyuncular,
        'sure'            => $sure ? (int) $sure : null,
        'sezon'           => $veri['number_of_seasons'] ?? null,
        // Film bir serinin parçasıysa (ör. Baba üçlemesi) serinin kimliği ve adı
        'koleksiyon'      => isset($veri['belongs_to_collection']['id'])
                             ? ['id' => (int) $veri['belongs_to_collection']['id'], 'ad' => $veri['belongs_to_collection']['name'] ?? 'Seri']
                             : null,
    ];
    $_SESSION['tmdb_ekip3'][$katalogId] = $sonuc;
    return $sonuc;
}



/* ---------- 7d. IMDb TARZI ÖZELLİKLER ----------
   Film sayfası, topluluk puanı, En İyi 50, eleştiriler, kişi sayfası,
   keşfet rafları, üye profili ve kişisel listeler. */

/* TMDB'nin liste sonuçlarındaki bir yapımı küçük kart bilgisine çevirir
   (arama, benzerler, keşfet ve filmografi aynı biçimi kullanır). */
function tmdbKartBilgisi(array $s, string $tur): array
{
    $tarih = $s['release_date'] ?? $s['first_air_date'] ?? '';
    return [
        'tur'    => $tur,
        'id'     => (int) $s['id'],
        'baslik' => $s['title'] ?? $s['name'] ?? '?',
        'yil'    => $tarih !== '' ? (int) substr($tarih, 0, 4) : null,
        'tip'    => $tur === 'tv' ? 'Dizi' : 'Film',
        'poster' => !empty($s['poster_path']) ? 'https://image.tmdb.org/t/p/w185' . $s['poster_path'] : null,
        'tmdb_puan' => isset($s['vote_average']) ? round((float) $s['vote_average'], 1) : null,
        // Ana sayfadaki büyük vitrin için geniş sahne görseli ve kısa özet
        'arka'   => !empty($s['backdrop_path']) ? 'https://image.tmdb.org/t/p/w1280' . $s['backdrop_path'] : null,
        'ozet'   => $s['overview'] ?? '',
        // Başlığın dili: Türk yapımıysa ya da başlıkta Türkçe harf varsa "tr", yoksa "en".
        // (büyük harfe çevirmede "i → İ" kuralı yalnızca Türkçe başlıklarda uygulansın)
        'dil'    => (($s['original_language'] ?? '') === 'tr'
                     || preg_match('/[çğıöşüÇĞİÖŞÜ]/u', $s['title'] ?? $s['name'] ?? '')) ? 'tr' : 'en',
    ];
}

/* Film sayfasının adresi. Hazır katalogdaki yapım kendi anahtarıyla,
   diğerleri "tmdb-movie-603" biçiminde açılır. */
function filmAdresi(array $katalog, string $tur, int $id): string
{
    return 'film.php?k=' . urlencode(katalogAnahtariBul($katalog, $tur, $id));
}

/* Anahtara göre yapımı bulur: önce katalogda arar; "tmdb-movie-603" gibi bir
   anahtar katalogda yoksa TMDB'den getirir ve oturumda saklar. */
function yapimBul(string $anahtar, array $katalog, array $tmdb_tur_raf, array $sirt_renkleri): ?array
{
    if (isset($katalog[$anahtar])) {
        return $katalog[$anahtar];
    }
    if (!preg_match('/^tmdb-(movie|tv)-(\d+)$/', $anahtar, $parca)) {
        return null;
    }
    if (!isset($_SESSION['tmdb_aday'][$anahtar])) {
        $hata = null;
        $yapim = tmdbYapimGetir($parca[1], (int) $parca[2], $tmdb_tur_raf, $sirt_renkleri, $hata);
        if ($yapim === null) {
            return null;
        }
        $_SESSION['tmdb_aday'][$anahtar] = $yapim;
    }
    return $_SESSION['tmdb_aday'][$anahtar];
}

/* Bir yapımın Film Rafı üyelerinden aldığı puanlar: ortalama, oy sayısı ve
   1-10 arası her puanın kaç kez verildiği (IMDb'deki puan dağılımı). */
function toplulukPuani(PDO $pdo, string $katalogId): array
{
    // Yalnızca gerçek üyelerin oyları: demo hesabının örnek puanları sayılmaz
    $sorgu = $pdo->prepare('SELECT k.puan, COUNT(*) AS adet FROM kayitlar k
                            JOIN kullanicilar u ON u.id = k.kullanici_id
                            WHERE k.katalog_id = ? AND k.puan IS NOT NULL AND u.kullanici_adi <> ?
                            GROUP BY k.puan');
    $sorgu->execute([$katalogId, DEMO_KULLANICI]);

    $dagilim = array_fill(1, 10, 0);
    $toplam = 0;
    $oy = 0;
    foreach ($sorgu->fetchAll() as $satir) {
        $dagilim[(int) $satir['puan']] = (int) $satir['adet'];
        $toplam += $satir['puan'] * $satir['adet'];
        $oy     += $satir['adet'];
    }

    return [
        'ortalama' => $oy > 0 ? $toplam / $oy : null,
        'oy'       => $oy,
        'dagilim'  => array_reverse($dagilim, true),   // 10'dan 1'e
        'en_cok'   => max($dagilim),
    ];
}

/* IMDb'nin Top 250 listesinde kullandığı ağırlıklı puan (Bayes ortalaması):
     WR = (v / (v + m)) × R + (m / (v + m)) × C
   R: yapımın ortalaması, v: oy sayısı, C: tüm puanların ortalaması, m: güven eşiği.
   Az oy alan yapımın puanı genel ortalamaya çekilir; tek kişinin verdiği 10 puan
   yapımı listenin zirvesine taşıyamaz. */
function agirlikliPuan(float $R, int $v, float $C, int $m): float
{
    return ($v / ($v + $m)) * $R + ($m / ($v + $m)) * $C;
}

/* En İyiler: üyelerin puanladığı yapımlar ağırlıklı puana göre sıralanır. */
function enIyilerListesi(PDO $pdo, array $katalog, int $adet, int $m): array
{
    // Yalnızca gerçek üyelerin oyları (demo hesabının örnek puanları hariç)
    $gercek = 'FROM kayitlar k JOIN kullanicilar u ON u.id = k.kullanici_id
               WHERE k.puan IS NOT NULL AND u.kullanici_adi <> ?';

    $sorgu = $pdo->prepare('SELECT AVG(k.puan) ' . $gercek);
    $sorgu->execute([DEMO_KULLANICI]);
    $C = (float) $sorgu->fetchColumn();

    $sorgu = $pdo->prepare('SELECT k.katalog_id, AVG(k.puan) AS ortalama, COUNT(k.puan) AS oy '
                         . $gercek . ' GROUP BY k.katalog_id');
    $sorgu->execute([DEMO_KULLANICI]);
    $satirlar = $sorgu->fetchAll();

    $liste = [];
    foreach ($satirlar as $satir) {
        if (!isset($katalog[$satir['katalog_id']])) {
            continue;
        }
        $liste[] = [
            'katalog_id' => $satir['katalog_id'],
            'film'       => $katalog[$satir['katalog_id']],
            'ortalama'   => (float) $satir['ortalama'],
            'oy'         => (int) $satir['oy'],
            'agirlikli'  => agirlikliPuan((float) $satir['ortalama'], (int) $satir['oy'], $C, $m),
        ];
    }

    // Önce ağırlıklı puan, eşitlikte oy sayısı
    usort($liste, fn($a, $b) => [$b['agirlikli'], $b['oy']] <=> [$a['agirlikli'], $a['oy']]);
    return ['liste' => array_slice($liste, 0, $adet), 'genel_ortalama' => $C];
}

/* ----- Eleştiriler ----- */

/* Bir yapımın eleştirileri: yazarın adı, o yapıma verdiği puan, "faydalı" oy sayısı
   ve (giriş yapılmışsa) okuyanın oy verip vermediği. En faydalı olan en üstte. */
function yorumlariGetir(PDO $pdo, string $katalogId, ?int $okuyanId): array
{
    $sorgu = $pdo->prepare('
        SELECT y.*, u.ad, u.kullanici_adi, k.puan,
               (SELECT COUNT(*) FROM yorum_oylari o WHERE o.yorum_id = y.id) AS faydali,
               (SELECT COUNT(*) FROM yorum_oylari o WHERE o.yorum_id = y.id AND o.kullanici_id = ?) AS oyladim
        FROM yorumlar y
        JOIN kullanicilar u ON u.id = y.kullanici_id
        LEFT JOIN kayitlar k ON k.kullanici_id = y.kullanici_id AND k.katalog_id = y.katalog_id
        WHERE y.katalog_id = ? AND y.gizli = 0
        ORDER BY faydali DESC, y.olusturma DESC');
    $sorgu->execute([$okuyanId ?? 0, $katalogId]);
    return $sorgu->fetchAll();
}

/* Eleştiri formunu doğrular. */
function yorumDogrula(array $veri): array
{
    $hatalar = [];
    $baslik_uzunluk = mb_strlen($veri['baslik'], 'UTF-8');
    $metin_uzunluk  = mb_strlen($veri['metin'], 'UTF-8');

    if ($baslik_uzunluk < 3 || $baslik_uzunluk > 100) {
        $hatalar[] = 'Başlık 3 ile 100 karakter arasında olmalı.';
    }
    if ($metin_uzunluk < 20 || $metin_uzunluk > 2000) {
        $hatalar[] = 'Eleştiri 20 ile 2000 karakter arasında olmalı.';
    }
    return $hatalar;
}

/* Üyenin eleştirisini kaydeder: daha önce yazdıysa günceller, yazmadıysa ekler. */
function yorumKaydet(PDO $pdo, int $kullaniciId, string $katalogId, string $baslik, string $metin, bool $spoiler): void
{
    $sorgu = $pdo->prepare('SELECT id FROM yorumlar WHERE kullanici_id = ? AND katalog_id = ?');
    $sorgu->execute([$kullaniciId, $katalogId]);
    $var_olan = $sorgu->fetchColumn();

    if ($var_olan !== false) {
        $sorgu = $pdo->prepare('UPDATE yorumlar SET baslik = ?, metin = ?, spoiler = ? WHERE id = ?');
        $sorgu->execute([$baslik, $metin, (int) $spoiler, $var_olan]);
    } else {
        $sorgu = $pdo->prepare('INSERT INTO yorumlar (kullanici_id, katalog_id, baslik, metin, spoiler) VALUES (?, ?, ?, ?, ?)');
        $sorgu->execute([$kullaniciId, $katalogId, $baslik, $metin, (int) $spoiler]);
    }
}

function yorumSil(PDO $pdo, int $kullaniciId, int $yorumId): void
{
    $sorgu = $pdo->prepare('DELETE FROM yorumlar WHERE id = ? AND kullanici_id = ?');
    $sorgu->execute([$yorumId, $kullaniciId]);
}

/* "Faydalı buldum" oyunu açar/kapatır. Kendi eleştirisine oy verilemez. */
function yorumOyuDegistir(PDO $pdo, int $kullaniciId, int $yorumId): void
{
    $sorgu = $pdo->prepare('SELECT kullanici_id FROM yorumlar WHERE id = ?');
    $sorgu->execute([$yorumId]);
    $yazar = $sorgu->fetchColumn();
    if ($yazar === false || (int) $yazar === $kullaniciId) {
        return;
    }

    $sorgu = $pdo->prepare('DELETE FROM yorum_oylari WHERE yorum_id = ? AND kullanici_id = ?');
    $sorgu->execute([$yorumId, $kullaniciId]);
    if ($sorgu->rowCount() === 0) {   // silinecek oy yoksa: yeni oy
        $sorgu = $pdo->prepare('INSERT INTO yorum_oylari (yorum_id, kullanici_id) VALUES (?, ?)');
        $sorgu->execute([$yorumId, $kullaniciId]);

        // Eleştiri sahibine bildirim (hangi yapım olduğu da yazılır)
        $sorgu = $pdo->prepare('SELECT katalog_id FROM yorumlar WHERE id = ?');
        $sorgu->execute([$yorumId]);
        bildirimGonder($pdo, (int) $yazar, $kullaniciId, 'faydali', $sorgu->fetchColumn() ?: null);
    }
}

/* Bir üyenin yazdığı eleştiriler (profil sayfası için). */
function uyeninYorumlari(PDO $pdo, int $kullaniciId): array
{
    $sorgu = $pdo->prepare('SELECT y.*, (SELECT COUNT(*) FROM yorum_oylari o WHERE o.yorum_id = y.id) AS faydali
                            FROM yorumlar y WHERE y.kullanici_id = ? AND y.gizli = 0 ORDER BY y.olusturma DESC');
    $sorgu->execute([$kullaniciId]);
    return $sorgu->fetchAll();
}

/* ----- Kişisel listeler ----- */

function listeleriGetir(PDO $pdo, int $kullaniciId): array
{
    $sorgu = $pdo->prepare('SELECT l.*, (SELECT COUNT(*) FROM liste_ogeleri o WHERE o.liste_id = l.id) AS adet
                            FROM listeler l WHERE l.kullanici_id = ? ORDER BY l.olusturma DESC');
    $sorgu->execute([$kullaniciId]);
    return $sorgu->fetchAll();
}

function listeGetir(PDO $pdo, int $listeId): ?array
{
    $sorgu = $pdo->prepare('SELECT l.*, u.ad AS sahip_ad, u.kullanici_adi AS sahip_kadi
                            FROM listeler l JOIN kullanicilar u ON u.id = l.kullanici_id WHERE l.id = ?');
    $sorgu->execute([$listeId]);
    return $sorgu->fetch() ?: null;
}

function listeOgeleri(PDO $pdo, int $listeId): array
{
    $sorgu = $pdo->prepare('SELECT katalog_id FROM liste_ogeleri WHERE liste_id = ? ORDER BY eklenme');
    $sorgu->execute([$listeId]);
    return $sorgu->fetchAll(PDO::FETCH_COLUMN);
}

function listeDogrula(array $veri): array
{
    $hatalar = [];
    $uzunluk = mb_strlen($veri['ad'], 'UTF-8');
    if ($uzunluk < 2 || $uzunluk > 80) {
        $hatalar[] = 'Liste adı 2 ile 80 karakter arasında olmalı.';
    }
    if (mb_strlen($veri['aciklama'], 'UTF-8') > 300) {
        $hatalar[] = 'Açıklama en fazla 300 karakter olabilir.';
    }
    return $hatalar;
}

function listeOlustur(PDO $pdo, int $kullaniciId, string $ad, string $aciklama): int
{
    $sorgu = $pdo->prepare('INSERT INTO listeler (kullanici_id, ad, aciklama) VALUES (?, ?, ?)');
    $sorgu->execute([$kullaniciId, $ad, $aciklama]);
    return (int) $pdo->lastInsertId();
}

/* Liste üyenin mi? (başkasının listesi değiştirilemesin) */
function listeSahibiMi(PDO $pdo, int $kullaniciId, int $listeId): bool
{
    $sorgu = $pdo->prepare('SELECT COUNT(*) FROM listeler WHERE id = ? AND kullanici_id = ?');
    $sorgu->execute([$listeId, $kullaniciId]);
    return (int) $sorgu->fetchColumn() === 1;
}

function listeSil(PDO $pdo, int $kullaniciId, int $listeId): void
{
    $sorgu = $pdo->prepare('DELETE FROM listeler WHERE id = ? AND kullanici_id = ?');
    $sorgu->execute([$listeId, $kullaniciId]);
}

/* Yapımı listeye ekler; zaten varsa false döner. */
function listeyeEkle(PDO $pdo, int $listeId, string $katalogId): bool
{
    $sorgu = $pdo->prepare('SELECT COUNT(*) FROM liste_ogeleri WHERE liste_id = ? AND katalog_id = ?');
    $sorgu->execute([$listeId, $katalogId]);
    if ((int) $sorgu->fetchColumn() > 0) {
        return false;
    }
    $sorgu = $pdo->prepare('INSERT INTO liste_ogeleri (liste_id, katalog_id) VALUES (?, ?)');
    $sorgu->execute([$listeId, $katalogId]);
    return true;
}

function listedenCikar(PDO $pdo, int $listeId, string $katalogId): void
{
    $sorgu = $pdo->prepare('DELETE FROM liste_ogeleri WHERE liste_id = ? AND katalog_id = ?');
    $sorgu->execute([$listeId, $katalogId]);
}

/* ----- Üye profili ----- */

/* Üyenin rafından favori türünü bulur: en çok kaset olan raf. */
function favoriTur(array $arsiv): ?string
{
    $sayilar = [];
    foreach ($arsiv as $kayit) {
        $sayilar[$kayit['kategori']] = ($sayilar[$kayit['kategori']] ?? 0) + 1;
    }
    if (count($sayilar) === 0) {
        return null;
    }
    arsort($sayilar);
    return array_key_first($sayilar);
}

/* ----- TMDB: kişi sayfası ve keşfet rafları ----- */

/* Oyuncu ya da yönetmenin bilgisi ve filmografisi (24 saat oturumda saklanır). */
function kisiGetir(int $kisiId): ?array
{
    if (TMDB_API_ANAHTARI === '' || $kisiId <= 0) {
        return null;
    }
    $onbellek = $_SESSION['tmdb_kisi'][$kisiId] ?? null;
    if ($onbellek !== null && time() - $onbellek['zaman'] < 24 * 3600) {
        return $onbellek;
    }

    $hata = null;
    $veri = tmdbIstek('person/' . $kisiId . '?language=tr-TR&append_to_response=combined_credits', $hata);
    if ($veri === null) {
        return null;
    }

    // Türkçe biyografi yoksa İngilizcesi alınır
    $biyografi = trim($veri['biography'] ?? '');
    if ($biyografi === '') {
        $ingilizce = tmdbIstek('person/' . $kisiId . '?language=en-US', $hata);
        $biyografi = trim($ingilizce['biography'] ?? '');
    }

    // Filmografi: oyunculuk ve yönetmenlik ayrı ayrı; aynı yapım bir kez
    $oyunculuk = [];
    foreach ($veri['combined_credits']['cast'] ?? [] as $is) {
        $tur = $is['media_type'] ?? '';
        // Talk show, haber vb. "kendisi" olarak çıktığı yapımları atla
        if (!in_array($tur, ['movie', 'tv'], true) || ($is['vote_count'] ?? 0) < 20) {
            continue;
        }
        $oyunculuk[$tur . $is['id']] = tmdbKartBilgisi($is, $tur) + ['rol' => $is['character'] ?? '', 'populerlik' => $is['vote_count'] ?? 0];
    }
    $yonetmenlik = [];
    foreach ($veri['combined_credits']['crew'] ?? [] as $is) {
        $tur = $is['media_type'] ?? '';
        if (in_array($tur, ['movie', 'tv'], true) && in_array($is['job'] ?? '', ['Director', 'Creator'], true)) {
            $yonetmenlik[$tur . $is['id']] = tmdbKartBilgisi($is, $tur) + ['rol' => 'Yönetmen', 'populerlik' => $is['vote_count'] ?? 0];
        }
    }

    // "Bilinen işleri": en çok oy alan 8 yapım; tam liste yıla göre (yeniden eskiye)
    $hepsi = $oyunculuk + $yonetmenlik;
    $bilinen = $hepsi;
    usort($bilinen, fn($a, $b) => $b['populerlik'] <=> $a['populerlik']);
    $yila_gore = fn($a, $b) => ($b['yil'] ?? 0) <=> ($a['yil'] ?? 0);
    usort($oyunculuk, $yila_gore);
    usort($yonetmenlik, $yila_gore);

    $sonuc = [
        'zaman'      => time(),
        'ad'         => $veri['name'] ?? '?',
        'meslek'     => ['Acting' => 'Oyuncu', 'Directing' => 'Yönetmen', 'Writing' => 'Senarist', 'Production' => 'Yapımcı'][$veri['known_for_department'] ?? ''] ?? 'Sinema emekçisi',
        'dogum'      => $veri['birthday'] ?? null,
        'olum'       => $veri['deathday'] ?? null,
        'yer'        => $veri['place_of_birth'] ?? null,
        'biyografi'  => $biyografi,
        'bilinen'    => array_slice($bilinen, 0, 8),
        'oyunculuk'  => array_slice($oyunculuk, 0, 40),
        'yonetmenlik'=> $yonetmenlik,
    ];
    $_SESSION['tmdb_kisi'][$kisiId] = $sonuc;
    return $sonuc;
}

/* Keşfet rafları: "populer" (haftanın en çok konuşulanları) ya da
   "vizyon" (Türkiye'de sinemalarda). 6 saat oturumda saklanır. */
function kesfetListesi(string $tur): array
{
    $yollar = [
        'populer' => 'trending/all/week?language=tr-TR',
        'vizyon'  => 'movie/now_playing?language=tr-TR&region=' . TMDB_BOLGE,
        'yakinda' => 'movie/upcoming?language=tr-TR&region=' . TMDB_BOLGE,
    ];
    if (TMDB_API_ANAHTARI === '' || !isset($yollar[$tur])) {
        return [];
    }
    $onbellek = $_SESSION['tmdb_kesfet5'][$tur] ?? null;
    if ($onbellek !== null && time() - $onbellek['zaman'] < TMDB_ONBELLEK_SN) {
        return $onbellek['liste'];
    }

    $hata = null;
    $veri = tmdbIstek($yollar[$tur], $hata);
    $liste = [];
    foreach ($veri['results'] ?? [] as $s) {
        $medya = $s['media_type'] ?? 'movie';
        // Talk show, haber ve realite programları (TMDB tür 10767, 10763, 10764) film rehberine girmez
        if (array_intersect($s['genre_ids'] ?? [], [10763, 10764, 10767])) {
            continue;
        }
        if (in_array($medya, ['movie', 'tv'], true)) {
            $liste[] = tmdbKartBilgisi($s, $medya);
        }
    }
    $liste = array_slice($liste, 0, 12);
    if ($veri !== null) {
        $_SESSION['tmdb_kesfet5'][$tur] = ['zaman' => time(), 'liste' => $liste];
    }
    return $liste;
}

/* Afiş kartı: keşfet, benzerler, filmografi ve listelerde ortak kullanılır.
   $rafta: kullanıcının rafında varsa köşede "Rafında" etiketi çıkar. */
function afisKartiOlustur(string $adres, string $baslik, ?string $poster, string $alt_yazi, bool $rafta = false): string
{
    $resim = $poster !== null
        ? '<img src="' . guvenli($poster) . '" alt="" loading="lazy">'
        : '<span class="tmdb-afis-yok">VHS</span>';
    return '<a class="tmdb-sonuc afis-karti" href="' . guvenli($adres) . '">'
         . $resim
         . ($rafta ? '<span class="afis-rafta">✓ Rafında</span>' : '')
         . '<strong>' . guvenli($baslik) . '</strong>'
         . '<small>' . guvenli($alt_yazi) . '</small>'
         . '</a>';
}

/* Puanı Türkçe biçimde yazar: 8.6667 → "8,7" */
function puanYaz(?float $puan): string
{
    return $puan === null ? '—' : number_format($puan, 1, ',', '');
}



/* ---------- 7e. ZEVK UYUMU VE TAKİP ---------- */

/* İki üyenin zevk uyumu. Yalnızca ikisinin de puan verdiği yapımlara bakılır.
   Her ortak yapım için: uyum = 1 - |puanA - puanB| / 9
     (aynı puan → 1, biri 1 biri 10 verdiyse → 0)
   Sonuç bu değerlerin ortalamasının yüzdesidir. En az ZEVK_EN_AZ_ORTAK ortak puan gerekir. */
function zevkUyumu(PDO $pdo, int $uyeA, int $uyeB): array
{
    $sorgu = $pdo->prepare('SELECT a.katalog_id, a.baslik, a.puan AS puan_a, b.puan AS puan_b
                            FROM kayitlar a
                            JOIN kayitlar b ON b.katalog_id = a.katalog_id
                            WHERE a.kullanici_id = ? AND b.kullanici_id = ?
                              AND a.puan IS NOT NULL AND b.puan IS NOT NULL');
    $sorgu->execute([$uyeA, $uyeB]);
    $ortaklar = $sorgu->fetchAll();

    $sonuc = ['yuzde' => null, 'ortak' => count($ortaklar), 'ikiniz_de_sevdi' => [], 'ayrilik' => null];
    if (count($ortaklar) < ZEVK_EN_AZ_ORTAK) {
        return $sonuc;   // yeterli ortak puan yok: yüzde hesaplanmaz
    }

    $toplam = 0;
    $en_buyuk_fark = -1;
    foreach ($ortaklar as $satir) {
        $fark = abs($satir['puan_a'] - $satir['puan_b']);
        $toplam += 1 - $fark / 9;

        if ($satir['puan_a'] >= 8 && $satir['puan_b'] >= 8) {
            $sonuc['ikiniz_de_sevdi'][] = $satir;
        }
        if ($fark > $en_buyuk_fark && $fark >= 3) {   // en az 3 puan fark varsa "ayrılık" sayılır
            $en_buyuk_fark = $fark;
            $sonuc['ayrilik'] = $satir;
        }
    }

    $sonuc['yuzde'] = (int) round($toplam / count($ortaklar) * 100);
    $sonuc['ikiniz_de_sevdi'] = array_slice($sonuc['ikiniz_de_sevdi'], 0, 6);
    return $sonuc;
}

/* Uyum yüzdesini kısa bir yoruma çevirir. */
function uyumYorumu(?int $yuzde): string
{
    if ($yuzde === null) return 'Henüz yeterli ortak puan yok';
    if ($yuzde >= 90)    return 'Ruh ikizi! Aynı kasetleri seviyorsunuz';
    if ($yuzde >= 75)    return 'Zevkleriniz çok uyuşuyor';
    if ($yuzde >= 60)    return 'Ortak noktalarınız var';
    return 'Zevkleriniz epey farklı, birbirinize film önerin';
}

function takipEdiyorMu(PDO $pdo, int $eden, int $edilen): bool
{
    $sorgu = $pdo->prepare('SELECT COUNT(*) FROM takipler WHERE takip_eden_id = ? AND takip_edilen_id = ?');
    $sorgu->execute([$eden, $edilen]);
    return (int) $sorgu->fetchColumn() > 0;
}

/* Takip et / takibi bırak. Kendini takip edemezsin. Yeni durumu döndürür (true = takip ediliyor). */
function takipDegistir(PDO $pdo, int $eden, int $edilen): bool
{
    if ($eden === $edilen) {
        return false;
    }
    if (takipEdiyorMu($pdo, $eden, $edilen)) {
        $sorgu = $pdo->prepare('DELETE FROM takipler WHERE takip_eden_id = ? AND takip_edilen_id = ?');
        $sorgu->execute([$eden, $edilen]);
        return false;
    }
    $sorgu = $pdo->prepare('INSERT INTO takipler (takip_eden_id, takip_edilen_id) VALUES (?, ?)');
    $sorgu->execute([$eden, $edilen]);
    bildirimGonder($pdo, $edilen, $eden, 'takip');
    return true;
}

/* Takipçi ve takip edilen sayıları. */
function takipSayilari(PDO $pdo, int $uyeId): array
{
    $sorgu = $pdo->prepare('SELECT
        (SELECT COUNT(*) FROM takipler WHERE takip_edilen_id = ?) AS takipci,
        (SELECT COUNT(*) FROM takipler WHERE takip_eden_id = ?)   AS takip');
    $sorgu->execute([$uyeId, $uyeId]);
    return array_map('intval', $sorgu->fetch());
}

/* Tüm üyeler: kaset, puan ve eleştiri sayılarıyla (Üyeler sayfası için). */
function uyeleriGetir(PDO $pdo): array
{
    return $pdo->query('SELECT u.id, u.ad, u.kullanici_adi, u.olusturma,
            (SELECT COUNT(*) FROM kayitlar k WHERE k.kullanici_id = u.id) AS kaset,
            (SELECT COUNT(*) FROM kayitlar k WHERE k.kullanici_id = u.id AND k.puan IS NOT NULL) AS puanli,
            (SELECT COUNT(*) FROM yorumlar y WHERE y.kullanici_id = u.id AND y.gizli = 0) AS yorum,
            (SELECT COUNT(*) FROM takipler t WHERE t.takip_edilen_id = u.id) AS takipci
        FROM kullanicilar u ORDER BY u.olusturma')->fetchAll();
}

/* Takip akışı: takip edilen üyelerin son hareketleri.
   Üç kaynaktan toplanır, tarihe göre birleştirilir:
     1. rafına eklediği ya da durumunu/puanını değiştirdiği kasetler
     2. yazdığı eleştiriler
     3. listelerine eklediği yapımlar
   Üyelik açılırken otomatik dizilen başlangıç kasetleri (guncelleme = NULL) akışa girmez. */
function akisGetir(PDO $pdo, int $kullaniciId, int $adet): array
{
    $akis = [];

    // guncelleme boşsa (başlangıç kaseti) akışa girmez
    $sorgu = $pdo->prepare('SELECT k.katalog_id, k.baslik, k.durum, k.puan, k.guncelleme AS tarih,
                                   u.ad, u.kullanici_adi
                            FROM kayitlar k
                            JOIN takipler t ON t.takip_edilen_id = k.kullanici_id
                            JOIN kullanicilar u ON u.id = k.kullanici_id
                            WHERE t.takip_eden_id = ? AND k.guncelleme IS NOT NULL
                            ORDER BY k.guncelleme DESC LIMIT 30');
    $sorgu->execute([$kullaniciId]);
    foreach ($sorgu->fetchAll() as $satir) {
        $akis[] = ['tur' => 'raf'] + $satir;
    }

    $sorgu = $pdo->prepare('SELECT y.katalog_id, y.baslik AS yorum_baslik, y.spoiler, y.olusturma AS tarih,
                                   u.ad, u.kullanici_adi, k.puan
                            FROM yorumlar y
                            JOIN takipler t ON t.takip_edilen_id = y.kullanici_id
                            JOIN kullanicilar u ON u.id = y.kullanici_id
                            LEFT JOIN kayitlar k ON k.kullanici_id = y.kullanici_id AND k.katalog_id = y.katalog_id
                            WHERE t.takip_eden_id = ? AND y.gizli = 0
                            ORDER BY y.olusturma DESC LIMIT 30');
    $sorgu->execute([$kullaniciId]);
    foreach ($sorgu->fetchAll() as $satir) {
        $akis[] = ['tur' => 'yorum'] + $satir;
    }

    $sorgu = $pdo->prepare('SELECT o.katalog_id, o.eklenme AS tarih, l.id AS liste_id, l.ad AS liste_ad,
                                   u.ad, u.kullanici_adi
                            FROM liste_ogeleri o
                            JOIN listeler l ON l.id = o.liste_id
                            JOIN takipler t ON t.takip_edilen_id = l.kullanici_id
                            JOIN kullanicilar u ON u.id = l.kullanici_id
                            WHERE t.takip_eden_id = ?
                            ORDER BY o.eklenme DESC LIMIT 30');
    $sorgu->execute([$kullaniciId]);
    foreach ($sorgu->fetchAll() as $satir) {
        $akis[] = ['tur' => 'liste'] + $satir;
    }

    // En yeni en üstte
    usort($akis, fn($a, $b) => strtotime($b['tarih']) <=> strtotime($a['tarih']));
    return array_slice($akis, 0, $adet);
}

/* "3 dakika önce", "2 gün önce" gibi göreli zaman. */
function neZamanOnce(string $tarih): string
{
    $fark = time() - strtotime($tarih);
    if ($fark < 60)        return 'az önce';
    if ($fark < 3600)      return floor($fark / 60) . ' dakika önce';
    if ($fark < 86400)     return floor($fark / 3600) . ' saat önce';
    if ($fark < 86400 * 7) return floor($fark / 86400) . ' gün önce';
    return date('d.m.Y', strtotime($tarih));
}



/* ---------- 7f. GENEL ARAMA ---------- */

/* TMDB'de tek aramayla hem yapımları hem kişileri bulur (oturumda 1 saat saklanır). */
function tmdbGenelAra(string $sorgu, array $katalog): array
{
    $sonuc = ['durum' => 'yok', 'yapimlar' => [], 'kisiler' => []];
    if (TMDB_API_ANAHTARI === '' || $sorgu === '') {
        return $sonuc;
    }
    $anahtar = kucukHarf($sorgu);
    $onbellek = $_SESSION['tmdb_genel_arama'][$anahtar] ?? null;
    if ($onbellek !== null && time() - $onbellek['zaman'] < 3600) {
        return $onbellek['sonuc'];
    }

    $hata = null;
    $veri = tmdbIstek('search/multi?language=tr-TR&include_adult=false&query=' . urlencode($sorgu), $hata);
    if ($veri === null) {
        return ['durum' => 'hata'] + $sonuc;
    }

    foreach ($veri['results'] ?? [] as $s) {
        $tur = $s['media_type'] ?? '';
        if ($tur === 'movie' || $tur === 'tv') {
            $kart = tmdbKartBilgisi($s, $tur);
            $kart['anahtar'] = katalogAnahtariBul($katalog, $tur, $kart['id']);
            $sonuc['yapimlar'][] = $kart;
        } elseif ($tur === 'person') {
            // Kişinin bilinen işlerinden ilk üçünün adı (ör. "Baba, Yaralı Yüz, Heat")
            $isler = [];
            foreach (array_slice($s['known_for'] ?? [], 0, 3) as $is) {
                $isler[] = $is['title'] ?? $is['name'] ?? '';
            }
            $sonuc['kisiler'][] = [
                'id'     => (int) $s['id'],
                'ad'     => $s['name'] ?? '?',
                'meslek' => ['Acting' => 'Oyuncu', 'Directing' => 'Yönetmen', 'Writing' => 'Senarist'][$s['known_for_department'] ?? ''] ?? 'Sinema emekçisi',
                'isler'  => implode(', ', array_filter($isler)),
            ];
        }
    }
    $sonuc['durum'] = 'tamam';
    $sonuc['yapimlar'] = array_slice($sonuc['yapimlar'], 0, 12);
    $sonuc['kisiler']  = array_slice($sonuc['kisiler'], 0, 8);
    $_SESSION['tmdb_genel_arama'][$anahtar] = ['zaman' => time(), 'sonuc' => $sonuc];
    return $sonuc;
}

/* Katalogda (hazır + TMDB'den eklenmiş) başlıkta ya da Türkçe adında arar. */
function katalogdaAra(array $katalog, string $sorgu): array
{
    $aranan = kucukHarf($sorgu);
    $bulunan = [];
    foreach ($katalog as $anahtar => $film) {
        $metin = kucukHarf($film['baslik'] . ' ' . ($film['yerel'] ?? ''));
        if (str_contains($metin, $aranan)) {
            $bulunan[$anahtar] = $film;
        }
    }
    return $bulunan;
}

/* Ad ya da kullanıcı adında arar (LIKE, hazırlanmış sorgu). */
function uyeAra(PDO $pdo, string $sorgu): array
{
    $sorgu_kalibi = '%' . $sorgu . '%';
    $sorgu = $pdo->prepare('SELECT id, ad, kullanici_adi FROM kullanicilar
                            WHERE ad LIKE ? OR kullanici_adi LIKE ? ORDER BY ad LIMIT 10');
    $sorgu->execute([$sorgu_kalibi, $sorgu_kalibi]);
    return $sorgu->fetchAll();
}

function listeAra(PDO $pdo, string $sorgu): array
{
    $sorgu_kalibi = '%' . $sorgu . '%';
    $sorgu = $pdo->prepare('SELECT l.id, l.ad, u.ad AS sahip_ad,
                                   (SELECT COUNT(*) FROM liste_ogeleri o WHERE o.liste_id = l.id) AS adet
                            FROM listeler l JOIN kullanicilar u ON u.id = l.kullanici_id
                            WHERE l.ad LIKE ? ORDER BY l.olusturma DESC LIMIT 10');
    $sorgu->execute([$sorgu_kalibi]);
    return $sorgu->fetchAll();
}

/* ---------- 7g. DİZİ BÖLÜM TAKİBİ ---------- */

/* Dizinin sezonları: [sezon no => ['ad', 'bolum_sayisi', 'yil']]. "Özel bölümler" (0. sezon)
   sayılmaz. TMDB'den gelir, oturumda 24 saat saklanır. */
function diziSezonlari(int $tmdbId): ?array
{
    if (TMDB_API_ANAHTARI === '' || $tmdbId <= 0) {
        return null;
    }
    $onbellek = $_SESSION['tmdb_sezonlar'][$tmdbId] ?? null;
    if ($onbellek !== null && time() - $onbellek['zaman'] < 24 * 3600) {
        return $onbellek['sezonlar'];
    }
    $hata = null;
    $veri = tmdbIstek('tv/' . $tmdbId . '?language=tr-TR', $hata);
    if ($veri === null) {
        return null;
    }
    $sezonlar = [];
    foreach ($veri['seasons'] ?? [] as $sezon) {
        $no = (int) $sezon['season_number'];
        if ($no < 1 || (int) $sezon['episode_count'] === 0) {
            continue;
        }
        $sezonlar[$no] = [
            'ad'           => $sezon['name'] ?? ($no . '. Sezon'),
            'bolum_sayisi' => (int) $sezon['episode_count'],
            'yil'          => !empty($sezon['air_date']) ? substr($sezon['air_date'], 0, 4) : '',
        ];
    }
    ksort($sezonlar);
    $_SESSION['tmdb_sezonlar'][$tmdbId] = ['zaman' => time(), 'sezonlar' => $sezonlar];
    return $sezonlar;
}

/* Bir sezonun bölümleri: [bölüm no => ['ad', 'tarih', 'sure']] (oturumda 24 saat). */
function sezonBolumleri(int $tmdbId, int $sezon): array
{
    $onbellek = $_SESSION['tmdb_bolumler'][$tmdbId][$sezon] ?? null;
    if ($onbellek !== null && time() - $onbellek['zaman'] < 24 * 3600) {
        return $onbellek['bolumler'];
    }
    $hata = null;
    $veri = tmdbIstek('tv/' . $tmdbId . '/season/' . $sezon . '?language=tr-TR', $hata);
    $bolumler = [];
    foreach ($veri['episodes'] ?? [] as $b) {
        $bolumler[(int) $b['episode_number']] = [
            'ad'    => trim($b['name'] ?? '') !== '' ? $b['name'] : ((int) $b['episode_number'] . '. Bölüm'),
            'tarih' => $b['air_date'] ?? null,
            'sure'  => $b['runtime'] ?? null,
        ];
    }
    if ($veri !== null) {
        $_SESSION['tmdb_bolumler'][$tmdbId][$sezon] = ['zaman' => time(), 'bolumler' => $bolumler];
    }
    return $bolumler;
}

/* Üyenin bu dizide izlediği bölümler: ["3-5" => true, ...] biçiminde (hızlı arama için). */
function izlenenBolumler(PDO $pdo, int $kullaniciId, string $katalogId): array
{
    $sorgu = $pdo->prepare('SELECT sezon, bolum FROM bolum_izleme WHERE kullanici_id = ? AND katalog_id = ?');
    $sorgu->execute([$kullaniciId, $katalogId]);
    $izlenen = [];
    foreach ($sorgu->fetchAll() as $satir) {
        $izlenen[$satir['sezon'] . '-' . $satir['bolum']] = true;
    }
    return $izlenen;
}

/* Bölümleri izlendi / izlenmedi yapar. $bolumler: [[sezon, bölüm], ...] */
function bolumleriIsaretle(PDO $pdo, int $kullaniciId, string $katalogId, array $bolumler, bool $izlendi): void
{
    $sil  = $pdo->prepare('DELETE FROM bolum_izleme WHERE kullanici_id = ? AND katalog_id = ? AND sezon = ? AND bolum = ?');
    $ekle = $pdo->prepare('INSERT INTO bolum_izleme (kullanici_id, katalog_id, sezon, bolum) VALUES (?, ?, ?, ?)');
    $pdo->beginTransaction();
    foreach ($bolumler as [$sezon, $bolum]) {
        $sil->execute([$kullaniciId, $katalogId, $sezon, $bolum]);   // önce sil: aynı bölüm iki kez yazılmasın
        if ($izlendi) {
            $ekle->execute([$kullaniciId, $katalogId, $sezon, $bolum]);
        }
    }
    $pdo->commit();
}

/* İlerleme: izlenen / toplam bölüm, yüzde ve sıradaki bölüm (ilk izlenmemiş). */
function bolumIlerlemesi(array $sezonlar, array $izlenen): array
{
    $toplam = 0;
    $izlenen_sayi = 0;
    $siradaki = null;
    foreach ($sezonlar as $no => $sezon) {
        for ($b = 1; $b <= $sezon['bolum_sayisi']; $b++) {
            $toplam++;
            if (isset($izlenen[$no . '-' . $b])) {
                $izlenen_sayi++;
            } elseif ($siradaki === null) {
                $siradaki = [$no, $b];
            }
        }
    }
    return [
        'toplam'   => $toplam,
        'izlenen'  => $izlenen_sayi,
        'yuzde'    => $toplam > 0 ? (int) round($izlenen_sayi / $toplam * 100) : 0,
        'siradaki' => $siradaki,
    ];
}

/* "S03B05" biçimi */
function bolumKodu(int $sezon, int $bolum): string
{
    return sprintf('S%02dB%02d', $sezon, $bolum);
}

/* ---------- 7h. BİLDİRİMLER ---------- */

/* Bildirim gönderir. Aynı kişiden aynı türde okunmamış bildirim varsa önce silinir
   (takip et / bırak / et yapınca bildirim kutusu dolmasın). Kendine bildirim gitmez. */
function bildirimGonder(PDO $pdo, int $aliciId, ?int $gonderenId, string $tur, ?string $katalogId = null): void
{
    if ($gonderenId !== null && $aliciId === $gonderenId) {
        return;
    }
    $sorgu = $pdo->prepare('DELETE FROM bildirimler WHERE alici_id = ? AND gonderen_id <=> ? AND tur = ?
                            AND katalog_id <=> ? AND okundu = 0');
    $sorgu->execute([$aliciId, $gonderenId, $tur, $katalogId]);
    $sorgu = $pdo->prepare('INSERT INTO bildirimler (alici_id, gonderen_id, tur, katalog_id, olusturma) VALUES (?, ?, ?, ?, ?)');
    $sorgu->execute([$aliciId, $gonderenId, $tur, $katalogId, date('Y-m-d H:i:s')]);
}

function okunmamisBildirimSayisi(PDO $pdo, int $kullaniciId): int
{
    $sorgu = $pdo->prepare('SELECT COUNT(*) FROM bildirimler WHERE alici_id = ? AND okundu = 0');
    $sorgu->execute([$kullaniciId]);
    return (int) $sorgu->fetchColumn();
}

function bildirimleriGetir(PDO $pdo, int $kullaniciId, int $adet): array
{
    $sorgu = $pdo->prepare('SELECT b.*, u.ad AS gonderen_ad, u.kullanici_adi AS gonderen_kadi
                            FROM bildirimler b LEFT JOIN kullanicilar u ON u.id = b.gonderen_id
                            WHERE b.alici_id = ? ORDER BY b.olusturma DESC, b.id DESC LIMIT ' . (int) $adet);
    $sorgu->execute([$kullaniciId]);
    return $sorgu->fetchAll();
}

function bildirimleriOkunduYap(PDO $pdo, int $kullaniciId): void
{
    $sorgu = $pdo->prepare('UPDATE bildirimler SET okundu = 1 WHERE alici_id = ? AND okundu = 0');
    $sorgu->execute([$kullaniciId]);
}

/* ---------- 7i. YÖNETİCİ ---------- */

/* Yönetici mi? Yöneticiler data.php'deki YONETICILER listesinde tanımlıdır. */
function yoneticiMi(?array $kullanici): bool
{
    return $kullanici !== null && in_array($kullanici['kullanici_adi'], YONETICILER, true);
}

/* Yalnızca yöneticilerin açabileceği sayfalarda çağrılır. */
function yoneticiGerekli(?array $kullanici): void
{
    if (!yoneticiMi($kullanici)) {
        bildirimAyarla('hata', 'Bu sayfa yalnızca yöneticilere açık.');
        yonlendir('index.php');
    }
}

/* Yönetim paneli için sayılar. */
function yonetimOzeti(PDO $pdo): array
{
    return $pdo->query('SELECT
        (SELECT COUNT(*) FROM kullanicilar) AS uye,
        (SELECT COUNT(*) FROM kayitlar)     AS kayit,
        (SELECT COUNT(*) FROM yorumlar)     AS yorum,
        (SELECT COUNT(*) FROM yorumlar WHERE gizli = 1) AS gizli_yorum,
        (SELECT COUNT(*) FROM listeler)     AS liste,
        (SELECT COUNT(*) FROM takipler)     AS takip')->fetch();
}

/* Tüm eleştiriler (gizliler dahil), en yeni en üstte. */
function tumYorumlar(PDO $pdo, int $adet): array
{
    return $pdo->query('SELECT y.*, u.ad, u.kullanici_adi,
            (SELECT COUNT(*) FROM yorum_oylari o WHERE o.yorum_id = y.id) AS faydali
        FROM yorumlar y JOIN kullanicilar u ON u.id = y.kullanici_id
        ORDER BY y.olusturma DESC LIMIT ' . (int) $adet)->fetchAll();
}

/* Eleştiriyi gizler ya da yeniden gösterir; gizlenince yazara bildirim gider. */
function yorumGizlilikDegistir(PDO $pdo, int $yorumId, bool $gizle): void
{
    $sorgu = $pdo->prepare('UPDATE yorumlar SET gizli = ? WHERE id = ?');
    $sorgu->execute([(int) $gizle, $yorumId]);

    if ($gizle) {
        $sorgu = $pdo->prepare('SELECT kullanici_id, katalog_id FROM yorumlar WHERE id = ?');
        $sorgu->execute([$yorumId]);
        $yorum = $sorgu->fetch();
        if ($yorum) {
            bildirimGonder($pdo, (int) $yorum['kullanici_id'], null, 'gizlendi', $yorum['katalog_id']);
        }
    }
}

/* Yönetici herhangi bir eleştiriyi silebilir (oylar ON DELETE CASCADE ile silinir). */
function yorumuYoneticiSilsin(PDO $pdo, int $yorumId): void
{
    $sorgu = $pdo->prepare('DELETE FROM yorumlar WHERE id = ?');
    $sorgu->execute([$yorumId]);
}

/* Üyeyi ve tüm verilerini siler (rafı, eleştirileri, listeleri... ON DELETE CASCADE). */
function uyeSil(PDO $pdo, int $uyeId): void
{
    $sorgu = $pdo->prepare('DELETE FROM kullanicilar WHERE id = ?');
    $sorgu->execute([$uyeId]);
}



/* ---------- 7j. GELİŞMİŞ ARAMA (IMDb "Advanced Search" benzeri) ---------- */

/* GET'ten gelen filtreleri doğrular; tanımsız ya da hatalı değerler varsayılana döner. */
function gelismisFiltreleriAl(array $get, array $turler, array $diller, array $siralamalar): array
{
    $yil_simdi = (int) date('Y');
    $sayi = function (string $ad, int $en_az, int $en_cok) use ($get): ?int {
        if (!isset($get[$ad]) || $get[$ad] === '' || !is_numeric($get[$ad])) {
            return null;
        }
        return max($en_az, min($en_cok, (int) $get[$ad]));
    };

    $f = [
        'tip'      => in_array($get['tip'] ?? '', ['movie', 'tv'], true) ? $get['tip'] : 'movie',
        'tur'      => isset($turler[(int) ($get['tur'] ?? 0)]) ? (int) $get['tur'] : 0,
        'yil_min'  => $sayi('yil_min', 1900, $yil_simdi + 2),
        'yil_max'  => $sayi('yil_max', 1900, $yil_simdi + 2),
        'puan_min' => $sayi('puan_min', 0, 10),
        'sure_max' => $sayi('sure_max', 30, 400),
        'dil'      => isset($diller[$get['dil'] ?? '']) ? $get['dil'] : '',
        'sirala'   => isset($siralamalar[$get['sirala'] ?? '']) ? $get['sirala'] : 'populer',
        'sayfa'    => $sayi('sayfa', 1, 20) ?? 1,
        'rafta_olmayan' => isset($get['rafta_olmayan']),
    ];
    // Yıllar ters girildiyse yer değiştir
    if ($f['yil_min'] !== null && $f['yil_max'] !== null && $f['yil_min'] > $f['yil_max']) {
        [$f['yil_min'], $f['yil_max']] = [$f['yil_max'], $f['yil_min']];
    }
    return $f;
}

/* Filtreleri TMDB "discover" isteğine çevirir ve sonuçları döndürür.
   ['durum', 'toplam', 'sayfa_sayisi', 'sonuclar', 'not'] */
function gelismisAra(array $f, array $dizi_tur_karsiligi, array $katalog): array
{
    $sonuc = ['durum' => 'yok', 'toplam' => 0, 'sayfa_sayisi' => 0, 'sonuclar' => [], 'not' => ''];
    if (TMDB_API_ANAHTARI === '') {
        return $sonuc;
    }
    $dizi = $f['tip'] === 'tv';
    $tarih_alani = $dizi ? 'first_air_date' : 'primary_release_date';
    $siralama = [
        'populer' => 'popularity.desc',
        'puan'    => 'vote_average.desc',
        'yeni'    => $tarih_alani . '.desc',
        'eski'    => $tarih_alani . '.asc',
    ][$f['sirala']];

    $parametreler = [
        'language'      => 'tr-TR',
        'include_adult' => 'false',
        'sort_by'       => $siralama,
        'page'          => $f['sayfa'],
        // Az oy almış yapımlar puan sıralamasını bozmasın (IMDb'deki en az oy şartı gibi)
        'vote_count.gte'=> $f['sirala'] === 'puan' ? 300 : 20,
    ];
    if ($f['tur'] > 0) {
        if ($dizi && !isset($dizi_tur_karsiligi[$f['tur']])) {
            $sonuc['not'] = 'Bu tür dizilerde ayrı bir kategori değil; tür filtresi dizilerde uygulanmadı.';
        } else {
            $parametreler['with_genres'] = $dizi ? $dizi_tur_karsiligi[$f['tur']] : $f['tur'];
        }
    }
    if ($f['yil_min'] !== null)  { $parametreler[$tarih_alani . '.gte'] = $f['yil_min'] . '-01-01'; }
    if ($f['yil_max'] !== null)  { $parametreler[$tarih_alani . '.lte'] = $f['yil_max'] . '-12-31'; }
    if ($f['puan_min'] !== null) { $parametreler['vote_average.gte'] = $f['puan_min']; }
    if ($f['sure_max'] !== null) { $parametreler['with_runtime.lte'] = $f['sure_max']; }
    if ($f['dil'] !== '')        { $parametreler['with_original_language'] = $f['dil']; }

    $yol = 'discover/' . ($dizi ? 'tv' : 'movie') . '?' . http_build_query($parametreler);

    // Aynı arama 1 saat oturumda saklanır
    $onbellek = $_SESSION['tmdb_gelismis'][$yol] ?? null;
    if ($onbellek !== null && time() - $onbellek['zaman'] < 3600) {
        $veri = $onbellek['veri'];
    } else {
        $hata = null;
        $veri = tmdbIstek($yol, $hata);
        if ($veri === null) {
            return ['durum' => 'hata'] + $sonuc;
        }
        $_SESSION['tmdb_gelismis'][$yol] = ['zaman' => time(), 'veri' => $veri];
    }

    foreach ($veri['results'] ?? [] as $s) {
        $kart = tmdbKartBilgisi($s, $dizi ? 'tv' : 'movie');
        $kart['anahtar'] = katalogAnahtariBul($katalog, $kart['tur'], $kart['id']);
        $sonuc['sonuclar'][] = $kart;
    }
    $sonuc['durum'] = 'tamam';
    $sonuc['toplam'] = (int) ($veri['total_results'] ?? 0);
    $sonuc['sayfa_sayisi'] = min(20, (int) ($veri['total_pages'] ?? 0));   // TMDB en fazla 500 sayfa; biz 20 ile sınırlarız
    return $sonuc;
}



/* ---------- 7k. ANA SAYFA ---------- */

/* "Kaldığın yerden devam et": üyenin "izleniyor" durumundaki kasetleri (en yeni 8).
   Dizilerde sıradaki bölüm de hesaplanır ve doğrudan bölüm listesine gidilir. */
function devamEdilecekler(PDO $pdo, int $kullaniciId, array $arsiv, array $katalog): array
{
    $izlenenler = array_filter($arsiv, fn($k) => $k['durum'] === 'izleniyor');
    usort($izlenenler, fn($a, $b) => $b['id'] <=> $a['id']);

    $liste = [];
    foreach (array_slice($izlenenler, 0, 8) as $kayit) {
        $film = $katalog[$kayit['katalog_id']] ?? [];
        $oge = [
            'baslik' => $kayit['baslik'],
            'poster' => kapakYolu($kayit['katalog_id']) ?? ($film['poster'] ?? null),
            'alt'    => $kayit['tip'] === 'Dizi' ? 'Dizi · izleniyor' : 'Film · izleniyor',
            'adres'  => 'index.php?film=' . $kayit['id'],
            'yuzde'  => null,
        ];
        if (($film['tmdb'][0] ?? '') === 'tv') {
            $sezonlar = diziSezonlari((int) $film['tmdb'][1]) ?? [];
            $ilerleme = bolumIlerlemesi($sezonlar, izlenenBolumler($pdo, $kullaniciId, $kayit['katalog_id']));
            if ($ilerleme['toplam'] > 0) {
                $oge['alt']   = $ilerleme['siradaki'] !== null ? 'Sıradaki: ' . bolumKodu(...$ilerleme['siradaki']) : 'Bütün bölümler izlendi';
                $oge['adres'] = 'film.php?k=' . urlencode($kayit['katalog_id'])
                              . ($ilerleme['siradaki'] !== null ? '&sezon=' . $ilerleme['siradaki'][0] : '') . '#bolumler';
                $oge['yuzde'] = $ilerleme['yuzde'];
            }
        }
        $liste[] = $oge;
    }
    return $liste;
}



/* ---------- 7l. SERİ KUTULARI VE HIZLI OY ---------- */

/* Bir serinin (TMDB "collection") filmleri, çıkış sırasına göre. 24 saat oturumda saklanır. */
function seriGetir(int $koleksiyonId, array $katalog): ?array
{
    $onbellek = $_SESSION['tmdb_seri'][$koleksiyonId] ?? null;
    if ($onbellek !== null && time() - $onbellek['zaman'] < 24 * 3600) {
        return $onbellek['seri'];
    }
    $hata = null;
    $veri = tmdbIstek('collection/' . $koleksiyonId . '?language=tr-TR', $hata);
    if ($veri === null) {
        return null;
    }
    $filmler = [];
    foreach ($veri['parts'] ?? [] as $parca) {
        if (empty($parca['release_date'])) {
            continue;   // henüz çıkış tarihi olmayan (duyurulmuş) filmler kutuya girmez
        }
        $kart = tmdbKartBilgisi($parca, 'movie');
        $kart['tarih'] = $parca['release_date'];
        $filmler[] = $kart;
    }
    usort($filmler, fn($a, $b) => strcmp($a['tarih'], $b['tarih']));

    $seri = ['ad' => $veri['name'] ?? 'Seri', 'filmler' => $filmler];
    $_SESSION['tmdb_seri'][$koleksiyonId] = ['zaman' => time(), 'seri' => $seri];
    return $seri;
}

/* Film sayfasından hızlı oy: yapım raftaysa puanı güncellenir (henüz "izlenecek"
   ise "tamamlandı" olur, çünkü oy veren izlemiştir); rafta değilse
   "tamamlandı" olarak puanıyla eklenir. $puan null ise oy geri alınır. */
function hizliOyVer(PDO $pdo, int $kullaniciId, string $katalogId, ?int $puan, array $katalog): string
{
    foreach (arsivGetir($pdo, $kullaniciId) as $kayit) {
        if ($kayit['katalog_id'] === $katalogId) {
            $durum = ($puan !== null && $kayit['durum'] === 'izlenecek') ? 'tamamlandi' : $kayit['durum'];
            kayitGuncelle($pdo, $kullaniciId, $kayit['id'], $durum, $puan, $kayit['not']);
            return $puan === null ? 'geri_alindi' : 'guncellendi';
        }
    }
    if ($puan === null) {
        return 'yok';
    }
    kayitEkle($pdo, $kullaniciId, $katalogId, 'tamamlandi', $puan, '', $katalog);
    return 'eklendi';
}


/* ---------- 8. ARAYÜZ YARDIMCILARI ---------- */

/* Puanı yıldızlı rozet olarak döndürür. */
function puanRozetiOlustur(?int $puan): string
{
    if ($puan === null) {
        return '<span class="puan puan--yok">Puansız</span>';
    }
    return '<span class="puan">★ ' . $puan . '<small>/10</small></span>';
}

/* Duruma göre renkli etiket döndürür (raftaki kasetlerde ve kapak penceresinde). */
function durumRozetiOlustur(string $durum, array $durumlar): string
{
    if (!isset($durumlar[$durum])) {
        return '';   // durumu olmayan kayıt (misafir vitrini): rozet basılmaz
    }
    $simgeler = ['izlenecek' => '◷', 'izleniyor' => '▶', 'tamamlandi' => '✓'];
    $simge = $simgeler[$durum] ?? '?';
    $ad = $durumlar[$durum] ?? 'Bilinmiyor';

    return '<span class="durum durum--' . guvenli($durum) . '" title="' . guvenli($ad) . '">'
         . '<span class="durum-simge" aria-hidden="true">' . $simge . '</span>'
         . '<span class="durum-yazi">' . guvenli($ad) . '</span>'
         . '</span>';
}

/* Kapak resmi assets/kapaklar klasöründe varsa yolunu döndürür, yoksa null. */
function kapakYolu(string $katalogId): ?string
{
    foreach (['jpg', 'jpeg', 'png', 'webp'] as $uzanti) {
        $yol = 'assets/kapaklar/' . $katalogId . '.' . $uzanti;
        if (file_exists(__DIR__ . '/' . $yol)) {
            return $yol;
        }
    }
    return null;
}

/* Kapak resmini (varsa) ya da CSS ile çizilmiş VHS kapağını döndürür.
   Kapak penceresinde ve öneri sayfasında kullanılır. */
function kapakOlustur(string $katalogId, array $film): string
{
    // Önce klasördeki yerel kapak, yoksa TMDB afişi, o da yoksa çizilmiş VHS kapağı
    $yol = kapakYolu($katalogId) ?? ($film['poster'] ?? null);
    if ($yol !== null) {
        return '<img class="kapak" src="' . guvenli($yol) . '" alt="' . guvenli($film['baslik']) . ' kapağı">';
    }

    return '<div class="kapak kapak-uretilen" style="--renk: ' . guvenli($film['renk'] ?? '#555') . '">'
         . '<span class="ku-ust"><b>VHS</b> HI-FI STEREO</span>'
         . '<span class="ku-baslik" lang="en">' . guvenli($film['baslik']) . '</span>'
         . '<span class="ku-alt">' . guvenli($film['yil']) . ' · ' . guvenli($film['kategori']) . '</span>'
         . '<span class="ku-serit"></span>'
         . '</div>';
}

/* Mevcut filtreleri (kategori, durum, arama, sıralama) koruyarak yeni bir adres üretir.
   $ek içinde değeri boş olan parametre adresten çıkarılır. */
function adresOlustur(string $sayfa, array $ek = []): string
{
    $parametreler = [];
    foreach (['kategori', 'durum', 'q', 'sirala', 'yon'] as $anahtar) {
        if (!empty($_GET[$anahtar]) && is_string($_GET[$anahtar])) {
            $parametreler[$anahtar] = $_GET[$anahtar];
        }
    }
    foreach ($ek as $anahtar => $deger) {
        if ($deger === null || $deger === '') {
            unset($parametreler[$anahtar]);
        } else {
            $parametreler[$anahtar] = $deger;
        }
    }

    $sorgu = http_build_query($parametreler);
    return $sayfa . ($sorgu !== '' ? '?' . $sorgu : '');
}


/* ---------- 9. BİLDİRİM (FLASH) VE YÖNLENDİRME ---------- */

/* Bir sonraki sayfada bir kez gösterilecek mesajı oturuma yazar. */
function bildirimAyarla(string $tur, string $mesaj): void
{
    $_SESSION['bildirim'] = ['tur' => $tur, 'mesaj' => $mesaj];
}

/* Bildirimi okur ve oturumdan siler (böylece yalnızca bir kez görünür). */
function bildirimAl(): ?array
{
    if (!isset($_SESSION['bildirim'])) {
        return null;
    }
    $bildirim = $_SESSION['bildirim'];
    unset($_SESSION['bildirim']);
    return $bildirim;
}

/* POST işleminden sonra başka sayfaya yönlendirir (Post/Redirect/Get).
   F5'e basıldığında formun tekrar gönderilmesini engeller. */
function yonlendir(string $adres): void
{
    header('Location: ' . $adres);
    exit;
}
