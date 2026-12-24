-- 01: Veritabanını oluşturur.
-- Türkçe karakterler için utf8mb4_turkish_ci kullanılır.

-- Türkçe karakterler hangi araçla yüklenirse yüklensin doğru kaydedilsin
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS film_rafi CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci;
USE film_rafi;
