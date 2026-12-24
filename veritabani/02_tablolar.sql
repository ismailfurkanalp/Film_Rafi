-- 02: Bütün tabloları oluşturur (CREATE TABLE).
-- Sıra önemlidir: kayitlar, kullanicilar tablosuna bağlıdır (yabancı anahtar).

USE film_rafi;

-- 1. kullanicilar: Üye hesapları (parolalar password_hash ile)
CREATE TABLE IF NOT EXISTS kullanicilar (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kullanici_adi VARCHAR(30)  NOT NULL UNIQUE,
    ad            VARCHAR(60)  NOT NULL,
    parola_hash   VARCHAR(255) NOT NULL,
    olusturma     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- 2. kayitlar: ANA KAYIT TABLOSU: üyelerin film/dizi kayıtları
CREATE TABLE IF NOT EXISTS kayitlar (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- 3. yorumlar: Eleştiriler
CREATE TABLE IF NOT EXISTS yorumlar (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- 4. yorum_oylari: Eleştirilere verilen "faydalı" oyları
CREATE TABLE IF NOT EXISTS yorum_oylari (
    yorum_id     INT UNSIGNED NOT NULL,
    kullanici_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (yorum_id, kullanici_id),
    CONSTRAINT fk_oy_yorum FOREIGN KEY (yorum_id) REFERENCES yorumlar(id) ON DELETE CASCADE,
    CONSTRAINT fk_oy_kullanici FOREIGN KEY (kullanici_id) REFERENCES kullanicilar(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- 5. listeler: Üyelerin listeleri
CREATE TABLE IF NOT EXISTS listeler (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kullanici_id INT UNSIGNED NOT NULL,
    ad           VARCHAR(80)  NOT NULL,
    aciklama     VARCHAR(300) NOT NULL DEFAULT '',
    olusturma    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_liste_kullanici FOREIGN KEY (kullanici_id) REFERENCES kullanicilar(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- 6. liste_ogeleri: Listelerdeki yapımlar
CREATE TABLE IF NOT EXISTS liste_ogeleri (
    liste_id   INT UNSIGNED NOT NULL,
    katalog_id VARCHAR(60)  NOT NULL,
    eklenme    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (liste_id, katalog_id),
    CONSTRAINT fk_oge_liste FOREIGN KEY (liste_id) REFERENCES listeler(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- 7. takipler: Üyelerin birbirini takip etmesi
CREATE TABLE IF NOT EXISTS takipler (
    takip_eden_id   INT UNSIGNED NOT NULL,
    takip_edilen_id INT UNSIGNED NOT NULL,
    olusturma       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (takip_eden_id, takip_edilen_id),
    CONSTRAINT fk_takip_eden FOREIGN KEY (takip_eden_id) REFERENCES kullanicilar(id) ON DELETE CASCADE,
    CONSTRAINT fk_takip_edilen FOREIGN KEY (takip_edilen_id) REFERENCES kullanicilar(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- 8. bolum_izleme: Dizilerde izlenen bölümler
CREATE TABLE IF NOT EXISTS bolum_izleme (
    kullanici_id INT UNSIGNED NOT NULL,
    katalog_id   VARCHAR(60)  NOT NULL,
    sezon        SMALLINT UNSIGNED NOT NULL,
    bolum        SMALLINT UNSIGNED NOT NULL,
    izlenme      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (kullanici_id, katalog_id, sezon, bolum),
    CONSTRAINT fk_bolum_kullanici FOREIGN KEY (kullanici_id) REFERENCES kullanicilar(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- 9. bildirimler: Bildirimler
CREATE TABLE IF NOT EXISTS bildirimler (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    alici_id     INT UNSIGNED NOT NULL,
    gonderen_id  INT UNSIGNED NULL,
    tur          VARCHAR(20)  NOT NULL,
    katalog_id   VARCHAR(60)  NULL,
    okundu       TINYINT(1)   NOT NULL DEFAULT 0,
    olusturma    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_bildirim_alici FOREIGN KEY (alici_id) REFERENCES kullanicilar(id) ON DELETE CASCADE,
    CONSTRAINT fk_bildirim_gonderen FOREIGN KEY (gonderen_id) REFERENCES kullanicilar(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- 10. tmdb_yapimlar: TMDB'den eklenen yapımların önbelleği
CREATE TABLE IF NOT EXISTS tmdb_yapimlar (
    katalog_id VARCHAR(60) PRIMARY KEY,
    veri       TEXT        NOT NULL,
    eklenme    DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

