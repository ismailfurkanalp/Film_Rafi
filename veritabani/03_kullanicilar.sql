-- 03: İki test hesabı (INSERT).

USE film_rafi;

-- Test hesapları (yalnızca bu projede kullanılır, gerçek parola değildir).
-- Parolalar PHP'nin password_hash() fonksiyonuyla üretilmiş bcrypt özetleridir;
-- girişte password_verify() ile doğrulanır.
--   demo   / filmrafi123
--   deneme / deneme123
INSERT IGNORE INTO kullanicilar (kullanici_adi, ad, parola_hash) VALUES
    ('demo',   'Demo Üye',   '$2y$10$rt1fzE1sWU6j9yrAZzl5helhklUJUQbhDF4cjg/3S3hbYSOx/zZda'),
    ('deneme', 'Deneme Üye', '$2y$10$Y.Bb7lcWfH6rQehiTUu0aOyOLoZdCFC8AcBwqi75ao9Q4Zr8sQ6JK');
