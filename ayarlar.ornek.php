<?php
/* ==========================================================
   FİLM RAFI - GİZLİ AYARLAR (ÖRNEK)
   1. Bu dosyayı "ayarlar.php" adıyla kopyalayın.
   2. themoviedb.org → Ayarlar → API sayfasındaki anahtarı aşağıya yapıştırın.
   ayarlar.php, .gitignore sayesinde GitHub'a gönderilmez.
========================================================== */

const TMDB_API_ANAHTARI = '';

/* MySQL bağlantısı. XAMPP'ın varsayılanlarıyla çalışıyorsanız bu satırlara
   dokunmanız gerekmez; farklıysa başlarındaki // işaretini kaldırıp düzenleyin. */
// const VT_SUNUCU    = 'localhost';
// const VT_ADI       = 'film_rafi';
// const VT_KULLANICI = 'root';
// const VT_PAROLA    = '';
// const VT_PORT      = 3306;

/* Yöneticiler: kendi kullanıcı adınızı yazın (ör. ['furkan']).
   Demo hesabını yönetici yapmayın; parolası giriş sayfasında herkese açık. */
// const YONETICILER = ['kullanici_adiniz'];
// Temiz kurulumda yönetici hesabı yoksa bu parola ve adla kendiliğinden açılır:
// const YONETICI_ILK_PAROLA = 'en-az-8-karakter';
// const YONETICI_AD = 'Adınız Soyadınız';
