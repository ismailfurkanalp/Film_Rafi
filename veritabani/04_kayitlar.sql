-- 04: Örnek kayıtlar (INSERT). Önce 03_kullanicilar.sql çalışmalıdır.

USE film_rafi;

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
