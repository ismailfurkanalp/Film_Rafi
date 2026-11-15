/* ==========================================================
   FİLM RAFI - KÜÇÜK ARAYÜZ YARDIMCILARI
   Site JavaScript olmadan da çalışır. Bu dosya yalnızca
   kullanım kolaylığı ekler; hiçbir arka plan isteği atmaz.
========================================================== */

// 1. Silme onayı: data-onay özelliği olan formlar gönderilmeden önce sorulur
document.querySelectorAll('form[data-onay]').forEach(function (form) {
    form.addEventListener('submit', function (olay) {
        if (!confirm(form.dataset.onay)) {
            olay.preventDefault();
        }
    });
});

// 2. Kapak penceresi açıkken ESC tuşu pencereyi kapatır
var kapatBaglantisi = document.querySelector('[data-kapat]');
if (kapatBaglantisi) {
    document.addEventListener('keydown', function (olay) {
        if (olay.key === 'Escape') {
            window.location.href = kapatBaglantisi.getAttribute('href');
        }
    });
}

// 3. Menü açıkken dışarı tıklanınca kapansın
var menu = document.querySelector('details.menu');
if (menu) {
    document.addEventListener('click', function (olay) {
        if (menu.open && !menu.contains(olay.target)) {
            menu.open = false;
        }
    });
}
