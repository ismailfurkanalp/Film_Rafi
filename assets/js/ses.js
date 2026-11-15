/* ==========================================================
   FİLM RAFI - SES EFEKTLERİ
   Sesler dosyadan çalınmaz; tarayıcının Web Audio API'si ile
   anında üretilir (gürültü + ton). Bu yüzden ses dosyası yoktur.
   - Varsayılan olarak KAPALI; üst bardaki "Ses" düğmesiyle açılır.
   - Tercih tarayıcıda (localStorage) saklanır.
   - data-ses="tik|kaset|kanal" özelliği olan bağlantılara tıklanınca
     ses çalar, ardından sayfa normal şekilde açılır (senkron).
========================================================== */
(function () {
    var ANAHTAR = 'filmRafiSes';
    var acik = false;
    try { acik = localStorage.getItem(ANAHTAR) === '1'; } catch (e) { /* gizli mod vb. */ }

    var baglam = null;
    function sesBaglami() {
        if (!baglam) {
            var AC = window.AudioContext || window.webkitAudioContext;
            if (!AC) { return null; }
            baglam = new AC();
        }
        if (baglam.state === 'suspended') { baglam.resume(); }
        return baglam;
    }

    /* Beyaz gürültü: süre (sn), ses seviyesi, filtre türü ve frekansı */
    function gurultu(c, baslangic, sure, seviye, filtreTuru, frekans) {
        var ornek = Math.floor(c.sampleRate * sure);
        var tampon = c.createBuffer(1, ornek, c.sampleRate);
        var veri = tampon.getChannelData(0);
        for (var i = 0; i < ornek; i++) { veri[i] = Math.random() * 2 - 1; }

        var kaynak = c.createBufferSource();
        kaynak.buffer = tampon;
        var filtre = c.createBiquadFilter();
        filtre.type = filtreTuru;
        filtre.frequency.value = frekans;
        var kazanc = c.createGain();
        kazanc.gain.setValueAtTime(seviye, c.currentTime + baslangic);
        kazanc.gain.exponentialRampToValueAtTime(0.0001, c.currentTime + baslangic + sure);

        kaynak.connect(filtre).connect(kazanc).connect(c.destination);
        kaynak.start(c.currentTime + baslangic);
    }

    /* Tek bir ton: frekans (Hz), dalga türü, süre ve isteğe bağlı bitiş frekansı */
    function ton(c, baslangic, sure, seviye, dalga, frekans, bitisFrekansi) {
        var osilator = c.createOscillator();
        osilator.type = dalga;
        osilator.frequency.setValueAtTime(frekans, c.currentTime + baslangic);
        if (bitisFrekansi) {
            osilator.frequency.linearRampToValueAtTime(bitisFrekansi, c.currentTime + baslangic + sure);
        }
        var kazanc = c.createGain();
        kazanc.gain.setValueAtTime(seviye, c.currentTime + baslangic);
        kazanc.gain.exponentialRampToValueAtTime(0.0001, c.currentTime + baslangic + sure);
        osilator.connect(kazanc).connect(c.destination);
        osilator.start(c.currentTime + baslangic);
        osilator.stop(c.currentTime + baslangic + sure);
    }

    var sesler = {
        /* Raftan kaset çekme: kısa plastik tık */
        tik: function (c) {
            gurultu(c, 0, 0.04, 0.5, 'highpass', 2500);
            ton(c, 0, 0.06, 0.25, 'triangle', 220, 140);
        },
        /* Kaseti video oynatıcıya takma: "klak", motor vınlaması, TV'nin açılışı */
        kaset: function (c) {
            gurultu(c, 0, 0.05, 0.7, 'bandpass', 1200);
            gurultu(c, 0.12, 0.06, 0.6, 'bandpass', 700);
            ton(c, 0.2, 0.55, 0.08, 'sawtooth', 70, 95);
            ton(c, 0.75, 0.25, 0.25, 'sine', 55, 40);
            gurultu(c, 0.8, 0.5, 0.18, 'highpass', 3000);
        },
        /* TV kanal düğmesi: mekanik çıt ve kısa parazit */
        kanal: function (c) {
            gurultu(c, 0, 0.03, 0.6, 'highpass', 3000);
            ton(c, 0, 0.05, 0.2, 'square', 900, 600);
            gurultu(c, 0.06, 0.28, 0.22, 'bandpass', 3500);
        }
    };
    var gecikmeler = { tik: 120, kaset: 1100, kanal: 330 };

    function cal(ad) {
        if (!acik || !sesler[ad]) { return false; }
        var c = sesBaglami();
        if (!c) { return false; }
        sesler[ad](c);
        return true;
    }

    /* Ses düğmelerinin görünümünü güncelle */
    var dugmeler = document.querySelectorAll('[data-ses-dugme]');
    function dugmeleriGuncelle() {
        dugmeler.forEach(function (d) {
            // Yalnızca simge değişir; "Ses" yazısı mobilde CSS ile gizlenebilsin
            var simge = d.querySelector('.ses-simge');
            if (simge) { simge.textContent = acik ? '🔊' : '🔇'; } else { d.textContent = acik ? '🔊 Ses' : '🔇 Ses'; }
            d.setAttribute('aria-pressed', acik ? 'true' : 'false');
            d.title = acik ? 'Ses efektlerini kapat' : 'Ses efektlerini aç';
        });
    }
    dugmeler.forEach(function (d) {
        d.addEventListener('click', function () {
            acik = !acik;
            try { localStorage.setItem(ANAHTAR, acik ? '1' : '0'); } catch (e) { }
            dugmeleriGuncelle();
            cal('tik');
        });
    });
    dugmeleriGuncelle();

    /* data-ses bağlantıları: önce ses, sonra kısa bir gecikmeyle sayfa geçişi */
    document.querySelectorAll('a[data-ses]').forEach(function (baglanti) {
        baglanti.addEventListener('click', function (olay) {
            // yeni sekme / orta tık vb. durumlarda karışma
            if (olay.button !== 0 || olay.ctrlKey || olay.metaKey || olay.shiftKey || olay.altKey) { return; }
            var ad = baglanti.getAttribute('data-ses');
            if (cal(ad)) {
                olay.preventDefault();
                setTimeout(function () { window.location.href = baglanti.href; }, gecikmeler[ad] || 150);
            }
        });
    });
})();
