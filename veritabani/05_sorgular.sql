-- 05: Kontrol sorguları (SELECT).

USE film_rafi;

-- Tüm kayıtlar
SELECT id, kullanici_id, baslik, kategori, durum, puan FROM kayitlar ORDER BY id;

-- Belirli bir id değerine sahip kayıt (temiz kurulumda 1 = The Godfather)
SELECT * FROM kayitlar WHERE id = 1;
