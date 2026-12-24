-- ==========================================================
-- FİLM RAFI - VERİTABANI KURULUMU
-- phpMyAdmin → SQL sekmesine yapıştırıp "Git" ile çalıştırın.
-- Veritabanını, tabloları, iki test hesabını ve örnek kayıtları oluşturur.
-- Tekrar çalıştırmak güvenlidir: var olan tablo ve kayıtlara dokunmaz
-- (CREATE TABLE IF NOT EXISTS ve INSERT IGNORE).
-- Not: Site ilk açılışta eksik tabloları kendisi de oluşturur.
-- ==========================================================

-- Türkçe karakterler hangi araçla yüklenirse yüklensin doğru kaydedilsin
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS film_rafi CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci;
USE film_rafi;

CREATE TABLE IF NOT EXISTS kullanicilar (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kullanici_adi VARCHAR(30)  NOT NULL UNIQUE,
    ad            VARCHAR(60)  NOT NULL,
    parola_hash   VARCHAR(255) NOT NULL,
    olusturma     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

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

CREATE TABLE IF NOT EXISTS yorum_oylari (
    yorum_id     INT UNSIGNED NOT NULL,
    kullanici_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (yorum_id, kullanici_id),
    CONSTRAINT fk_oy_yorum FOREIGN KEY (yorum_id) REFERENCES yorumlar(id) ON DELETE CASCADE,
    CONSTRAINT fk_oy_kullanici FOREIGN KEY (kullanici_id) REFERENCES kullanicilar(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS listeler (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kullanici_id INT UNSIGNED NOT NULL,
    ad           VARCHAR(80)  NOT NULL,
    aciklama     VARCHAR(300) NOT NULL DEFAULT '',
    olusturma    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_liste_kullanici FOREIGN KEY (kullanici_id) REFERENCES kullanicilar(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS liste_ogeleri (
    liste_id   INT UNSIGNED NOT NULL,
    katalog_id VARCHAR(60)  NOT NULL,
    eklenme    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (liste_id, katalog_id),
    CONSTRAINT fk_oge_liste FOREIGN KEY (liste_id) REFERENCES listeler(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS takipler (
    takip_eden_id   INT UNSIGNED NOT NULL,
    takip_edilen_id INT UNSIGNED NOT NULL,
    olusturma       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (takip_eden_id, takip_edilen_id),
    CONSTRAINT fk_takip_eden FOREIGN KEY (takip_eden_id) REFERENCES kullanicilar(id) ON DELETE CASCADE,
    CONSTRAINT fk_takip_edilen FOREIGN KEY (takip_edilen_id) REFERENCES kullanicilar(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS bolum_izleme (
    kullanici_id INT UNSIGNED NOT NULL,
    katalog_id   VARCHAR(60)  NOT NULL,
    sezon        SMALLINT UNSIGNED NOT NULL,
    bolum        SMALLINT UNSIGNED NOT NULL,
    izlenme      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (kullanici_id, katalog_id, sezon, bolum),
    CONSTRAINT fk_bolum_kullanici FOREIGN KEY (kullanici_id) REFERENCES kullanicilar(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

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

CREATE TABLE IF NOT EXISTS tmdb_yapimlar (
    katalog_id VARCHAR(60) PRIMARY KEY,
    veri       TEXT        NOT NULL,
    eklenme    DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- ==========================================================
-- ÖRNEK VERİLER
-- ==========================================================

-- Test hesapları (yalnızca bu projede kullanılır, gerçek parola değildir).
-- Parolalar PHP'nin password_hash() fonksiyonuyla üretilmiş bcrypt özetleridir;
-- girişte password_verify() ile doğrulanır.
--   demo   / filmrafi123
--   deneme / deneme123
INSERT IGNORE INTO kullanicilar (kullanici_adi, ad, parola_hash) VALUES
    ('demo',   'Demo Üye',   '$2y$10$rt1fzE1sWU6j9yrAZzl5helhklUJUQbhDF4cjg/3S3hbYSOx/zZda'),
    ('deneme', 'Deneme Üye', '$2y$10$Y.Bb7lcWfH6rQehiTUu0aOyOLoZdCFC8AcBwqi75ao9Q4Zr8sQ6JK');

-- Örnek kayıtlar: her hesabın kendine ait, birbirinden farklı kayıtları var.
-- kullanici_id değeri kullanıcı adından bulunur; böylece id numaraları
-- farklı olsa bile kayıt doğru hesaba bağlanır.
INSERT IGNORE INTO kayitlar (kullanici_id, katalog_id, baslik, kategori, tip, yil, durum, puan, not_metni)
SELECT id, 'the-godfather', 'The Godfather', 'Suç', 'Film', 1972, 'tamamlandi', 9, 'Açılıştaki düğün sahnesi çok iyi kurulmuş.'
  FROM kullanicilar WHERE kullanici_adi = 'demo';
INSERT IGNORE INTO kayitlar (kullanici_id, katalog_id, baslik, kategori, tip, yil, durum, puan, not_metni)
SELECT id, 'interstellar', 'Interstellar', 'Bilim Kurgu', 'Film', 2014, 'tamamlandi', 10, 'Hans Zimmer müziğiyle sinemada izlenmeli.'
  FROM kullanicilar WHERE kullanici_adi = 'demo';
INSERT IGNORE INTO kayitlar (kullanici_id, katalog_id, baslik, kategori, tip, yil, durum, puan, not_metni)
SELECT id, 'fury', 'Fury', 'Savaş / Tarih', 'Film', 2014, 'izleniyor', NULL, 'Yarısında kaldım, hafta sonu bitireceğim.'
  FROM kullanicilar WHERE kullanici_adi = 'demo';
INSERT IGNORE INTO kayitlar (kullanici_id, katalog_id, baslik, kategori, tip, yil, durum, puan, not_metni)
SELECT id, 'inception', 'Inception', 'Bilim Kurgu', 'Film', 2010, 'izlenecek', NULL, 'Rüya katmanlarını anlamak için tekrar izlenecek.'
  FROM kullanicilar WHERE kullanici_adi = 'demo';
INSERT IGNORE INTO kayitlar (kullanici_id, katalog_id, baslik, kategori, tip, yil, durum, puan, not_metni)
SELECT id, 'breaking-bad', 'Breaking Bad', 'Suç', 'Dizi', 2008, 'tamamlandi', 10, 'Tüm sezonlar bitti.'
  FROM kullanicilar WHERE kullanici_adi = 'demo';

INSERT IGNORE INTO kayitlar (kullanici_id, katalog_id, baslik, kategori, tip, yil, durum, puan, not_metni)
SELECT id, 'scarface', 'Scarface', 'Suç', 'Film', 1983, 'tamamlandi', 8, 'Final sahnesi efsane.'
  FROM kullanicilar WHERE kullanici_adi = 'deneme';
INSERT IGNORE INTO kayitlar (kullanici_id, katalog_id, baslik, kategori, tip, yil, durum, puan, not_metni)
SELECT id, 'the-shining', 'The Shining', 'Korku / Gerilim', 'Film', 1980, 'izlenecek', NULL, 'Cadılar Bayramı gecesine saklıyorum.'
  FROM kullanicilar WHERE kullanici_adi = 'deneme';
INSERT IGNORE INTO kayitlar (kullanici_id, katalog_id, baslik, kategori, tip, yil, durum, puan, not_metni)
SELECT id, 'forrest-gump', 'Forrest Gump', 'Dram', 'Film', 1994, 'izleniyor', NULL, 'Ailece izliyoruz.'
  FROM kullanicilar WHERE kullanici_adi = 'deneme';

-- ==========================================================
-- KONTROL SORGULARI (1. hafta ders sonu kontrolü)
-- ==========================================================

-- Tüm kayıtlar
SELECT id, kullanici_id, baslik, kategori, durum, puan FROM kayitlar ORDER BY id;

-- Belirli bir id değerine sahip kayıt (temiz kurulumda 1 = The Godfather)
SELECT * FROM kayitlar WHERE id = 1;
