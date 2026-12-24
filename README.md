# Film Rafı

> **İnternet Programcılığı I** — 3 Haftalık Bireysel PHP Proje Ödevi (teslim sürümü)
> **Öğrenci:** İsmail Furkan ALP · **Öğrenci No:** 254309042 · **Son teslim tarihi:** 15 Kasım 2026
> **Geliştirme ortamı:** XAMPP (Apache + PHP 8 + MySQL), saf PHP (framework kullanılmamıştır), HTML5, CSS3

| Bilgi | |
|---|---|
| Öğrenci | İsmail Furkan ALP / 254309042 |
| Proje konusu | IMDb tarzı, 80'lerin VHS estetiğinde film ve dizi rehberi |
| Teknolojiler | PHP 8, MySQL (PDO), HTML5, CSS3; JavaScript zorunlu değil (yalnızca ses efekti düğmesi) |
| Veri kaynağı | [TMDB API](https://www.themoviedb.org/) (afiş, oyuncu, fragman bilgisi; ücretsiz anahtar gerekir) |
| Tanıtım videosu | Google Drive klasöründe (`Film_Rafi_tanitim.mp4`), bağlantısı teslim mesajında |
| Teslim dosyası | `254309042_Ismail_Furkan_ALP_PHP_Proje.zip` |

**Film Rafı**, PHP ile geliştirilmiş kişisel bir film ve dizi arşiv (kayıt ve takip) sistemidir.
IMDb tarzı bir film ve dizi sitesi; 80'lerin VHS estetiğinden esinlenen arayüzde her tür ayrı bir raftır, her kayıt bir VHS kasetidir.
Kasete tıklayınca kapağı açılır, "Fragmana Git" ile fragman eski bir tüplü televizyonda oynatılır.

İnternet Programcılığı I dersi 3 haftalık proje ödevi (MVP) kapsamında hazırlanmıştır.
Her üyenin rafı **MySQL** veritabanında (PDO, hazırlanmış sorgular) saklanır. Sabit katalog ve ayarlar PHP dizileridir.

---

## Vize sonrası beş haftalık geliştirme

| Hafta | Görev | Durum |
|---|---|---|
| 1 | Veritabanını kurma ve tabloyu tasarlama | ✅ Tamamlandı |
| 2 | PDO ile bağlantı, listeleme ve kayıt ekleme | ✅ Tamamlandı |
| 3 | Kayıt güncelleme ve silme | ✅ Tamamlandı |
| 4 | Arama, filtreleme ve sıralama | ✅ Tamamlandı |
| 5 | Kullanıcı girişi, kayıt sahipliği ve son testler | ⏳ |

### 1. hafta: Veritabanı ve kayıt tablosu

- **Veritabanı:** `film_rafi` (karakter seti `utf8mb4_turkish_ci`, Türkçe karakterler ve sıralama doğru çalışır).
- **Kayıt tablosu `kayitlar`:** vize sürümündeki kayıt alanlarından türetildi.

| Sütun | Veri türü | Neden |
|---|---|---|
| `id` | `INT UNSIGNED AUTO_INCREMENT PRIMARY KEY` | Her kaydın benzersiz numarası; güncelleme ve silmede kayıt bununla bulunur |
| `kullanici_id` | `INT UNSIGNED`, `kullanicilar.id`'ye yabancı anahtar | Kaydın sahibi (5. hafta) |
| `katalog_id` | `VARCHAR(60)` | Yapımın katalogdaki anahtarı (ör. `the-godfather`) |
| `baslik` | `VARCHAR(200)` | Film/dizi adı |
| `kategori` | `VARCHAR(40)` | Tür rafı (Suç, Bilim Kurgu…) |
| `tip` | `VARCHAR(10)` | Film / Dizi |
| `yil` | `SMALLINT UNSIGNED` | Yapım yılı |
| `durum` | `VARCHAR(15)` | izlenecek / izleniyor / tamamlandi |
| `puan` | `TINYINT UNSIGNED NULL` | 1-10; puan verilmediyse boş |
| `not_metni` | `VARCHAR(200)` | Kullanıcının notu |
| `eklenme` | `DATETIME`, varsayılan `CURRENT_TIMESTAMP` | Eklenme zamanı |
| `guncelleme` | `DATETIME NULL` | Son değişiklik zamanı |

  Aynı yapım aynı kullanıcının rafına iki kez eklenemez (`UNIQUE KEY (kullanici_id, katalog_id)`); kullanıcı silinince kayıtları da silinir (`ON DELETE CASCADE`).
- **Örnek kayıtlar:** `kurulum.sql` iki test hesabı (`demo`, `deneme`) ve onlara ait 8 örnek kaydı `INSERT` ile ekler.
- **Kontrol sorguları:** dosyanın sonunda tüm kayıtları listeleyen `SELECT … FROM kayitlar` ve tek kaydı getiren `SELECT * FROM kayitlar WHERE id = 1` sorguları vardır.

### 2. hafta: PDO bağlantısı, listeleme ve kayıt ekleme

- **Tek dosyada bağlantı:** MySQL bağlantısı yalnızca `baglanti.php` içinde kurulur. Bağlantı bilgileri (`VT_SUNUCU`, `VT_ADI`, `VT_KULLANICI`, `VT_PAROLA`, `VT_PORT`) ve `veritabani()` fonksiyonu bu dosyadadır; `baslat.php` dosyayı her sayfanın başında yükler. Bağlantı istek başına bir kez açılır (`static`), hata modu `PDO::ERRMODE_EXCEPTION`, karakter seti `utf8mb4`. Bağlanamazsa `baslat.php` hatayı yakalayıp anlaşılır bir uyarı sayfası gösterir.
- **Listeleme:** Raflar `arsivGetir()` ile `kayitlar` tablosundan okunur (`SELECT * FROM kayitlar WHERE kullanici_id = ? ORDER BY id`).
- **Ekleme formu:** `ekle.php` formu POST ile gönderilir; veriler `trim()` ile temizlenir, `formuDogrula()` ile zorunlu alanlar (yapım, durum), puan aralığı, not uzunluğu ve mükerrer kayıt kontrol edilir. Hata yoksa `kayitEkle()` hazırlanmış sorguyla (`INSERT … VALUES (?, ?, …)`) kaydı yazar; hata varsa kayıt yazılmaz ve form seçilen değerleri korur.
- **Güvenli çıktı:** Veritabanından gelen tüm metinler `guvenli()` (`htmlspecialchars(…, ENT_QUOTES, 'UTF-8')`) ile basılır.
- Testler: `TESTLER.md` → 2. hafta.

### 3. hafta: Kayıt güncelleme ve silme

- **Düzenleme sayfası:** `guncelle.php?id=5` kaydı veritabanından id ile getirir (`kayitGetir()`: `SELECT * FROM kayitlar WHERE id = ? AND kullanici_id = ?`) ve formu mevcut durum, puan ve notla dolu açar. Kapak penceresindeki "✎ Düzenleme sayfasında aç" bağlantısı bu sayfaya gider; pencerenin içindeki kısa güncelleme formu da çalışmaya devam eder.
- **Güncelleme:** Form POST ile gönderilir; CSRF jetonu ve alanlar (`durumPuanNotDogrula()`) kontrol edilir, ardından `kayitGuncelle()` hazırlanmış `UPDATE kayitlar SET … WHERE id = ? AND kullanici_id = ?` sorgusunu çalıştırır. Hata varsa kayıt değişmez ve form girilen değerlerle yeniden gösterilir.
- **Silme:** `sil.php` yalnızca POST kabul eder (adres çubuğundan açılınca silmez), CSRF jetonunu kontrol eder ve `kayitSil()` ile hazırlanmış `DELETE FROM kayitlar WHERE id = ? AND kullanici_id = ?` sorgusunu çalıştırır. Silmeden önce tarayıcıda onay sorulur.
- **Geçersiz id:** `idAl()` yalnızca pozitif tam sayıyı kabul eder. `guncelle.php?id=abc`, `?id=-3`, `?id=99999`, başka üyenin kaydı ya da silinmiş kayıt için sayfa 404 durum koduyla açık bir mesaj gösterir; `sil.php` ve `index.php?film=…` de aynı durumlarda bildirim çıkarır.
- Testler: `TESTLER.md` → 3. hafta.

### 4. hafta: Arama, filtreleme ve sıralama

- **Form:** Rafların üstündeki filtre çubuğu GET ile çalışır: arama kutusu (`q`), tür (`kategori`), durum (`durum`), sıralama ölçütü (`sirala`) ve yön (`yon`). Hepsi birlikte kullanılabilir; "Uygula"dan sonra seçilen değerler formda korunur ve adres paylaşılabilir (ör. `index.php?q=the&durum=tamamlandi&sirala=yil&yon=azalan`).
- **Veritabanında arama:** Üyenin kayıtları `kayitlariAra()` ile tek bir hazırlanmış sorguda aranır, süzülür ve sıralanır: `SELECT * FROM kayitlar WHERE kullanici_id = ? AND (baslik LIKE ? …) AND kategori = ? AND durum = ? ORDER BY … `. Kelime başlıkta, türde ve notta aranır; büyük/küçük harfe ve Türkçe harflere duyarsızdır (hem "inter" → Interstellar hem "CADILAR" → "Cadılar Bayramı" bulunur). `%` ve `_` düz karakter olarak aranır.
- **Sıralama:** Ölçütler (eklenme tarihi, kaset no/id, ad, yapım yılı, puan) ve yönler (artan, azalan) `data.php` içinde önceden tanımlıdır (`$siralamalar`, `$siralama_yonleri`, `$siralama_sutunlari`). `ORDER BY`'a yalnızca bu listedeki sütun adları yazılır; listede olmayan değer gelirse varsayılan kullanılır. Puanı olmayanlar her iki yönde de en sonda yer alır.
- **Sonuç yok:** Arama ya da filtre sonucu boşsa "Sonuç bulunamadı: "…" aramasına uyan kaset yok." biçiminde açık bir mesaj ve "Tüm rafları göster" bağlantısı çıkar.
- "Tüm katalog" seçiliyken rafta olmayan katalog kasetleri (veritabanında değil, `data.php`'de) aynı arama ve tür filtresiyle süzülüp kendi kasetlerinden sonra gösterilir. Misafir vitrini de aynı formla aranıp sıralanabilir.
- `kurulum.sql` başına `SET NAMES utf8mb4;` eklendi: dosya phpMyAdmin dışında (ör. komut satırından) yüklense de Türkçe harfler doğru kaydedilir.
- Testler: `TESTLER.md` → 4. hafta.

## Özellikler

| Zorunlu özellik | Projede karşılığı | Dosya |
|---|---|---|
| Ana sayfa (ad + açıklama + gezinme) | Tabela bölümü, üst bar, Menü | `index.php`, `parcalar/ust.php` |
| Kayıt listeleme (en az 4 alan, döngü) | Raflar `foreach` ile çizilir. Alanlar: başlık, kategori, durum, puan, not, eklenme tarihi | `index.php` |
| Yeni kayıt ekleme (POST) | "Rafa Kaset Ekle" formu | `ekle.php` |
| Veri doğrulama (PHP tarafında) | Zorunlu alan, geçersiz değer, mükerrer kayıt, puan aralığı, not uzunluğu kontrolleri | `functions.php → formuDogrula()` |
| Kayıt düzenleme (GET + POST) | `guncelle.php?id=…` düzenleme sayfası ve kapak penceresindeki güncelleme formu | `guncelle.php` |
| Kayıt silme (POST) | Kapak penceresindeki ve düzenleme sayfasındaki "Raftan Kaldır" düğmesi | `sil.php` |
| Arama, filtreleme ve sıralama (GET) | Arama kutusu, tür ve durum filtresi, Watchlist (`?durum=izlenecek`), 5 ölçütte artan/azalan sıralama | `index.php`, `functions.php → kayitlariAra(), kayitlariSirala()` |
| Özet bilgiler | Toplam kaset, her durum için sayaç, tamamlanma yüzdesi | `functions.php → istatistikHesapla()` |
| Güvenli çıktı | Kullanıcıdan gelen tüm metinler `htmlspecialchars()` ile basılır | `functions.php → guvenli()` |

### Sonraki aşama özellikleri (eklenenler)

| Özellik | Açıklama | Dosya |
|---|---|---|
| Kayıt güncelleme | Kapak penceresindeki "Durumu, puanı veya notu güncelle" formu (POST). Ekleme formuyla aynı doğrulama fonksiyonunu kullanır. | `guncelle.php` |
| Sıralama | Ada, puana, yıla veya eklenme sırasına göre (`?sirala=puan`, GET + `usort()`) | `index.php`, `functions.php → kayitlariSirala()` |
| "Bu akşam ne izlesem?" | Kullanıcı tür, film/dizi, dönem ve kaynak seçer (GET formu). Site, tercihlere uyan yapımları kullanıcının o türe verdiği ortalama puana göre sıralayıp gerekçesiyle önerir. Rafta olmayan yapımlar için "Rafa ekle" düğmesi çıkar. "Şansıma bırak" düğmesi uyanlar arasından `array_rand()` ile seçer. | `oneri.php`, `functions.php → oneriBul()` |
| Haftalık TV rehberi | İzlenecek ve yarıda kalan kasetlerden eski gazete sayfası görünümünde haftalık yayın akışı. Her gün 21.00 akşam kuşağı, cuma-cumartesi gece kuşağı, pazar matinesi. Hafta numarasına göre her hafta değişir, yazdırılabilir. Odadaki duvar saatine tıklayınca da açılır. | `rehber.php`, `functions.php → haftalikRehberOlustur()` |
| Sınırsız katalog (TMDB) | "Rafa Kaset Ekle" sayfasında herhangi bir film ya da dizi TMDB'de aranır (GET). Seçilen yapımın Türkçe adı, konusu, afişi, türü ve resmi fragmanı TMDB'den otomatik gelir; tür, bizim raflarımızdan birine eşlenir. Hazır katalogdaki yapımlar aynı yapımla eşleştirilir, böylece rafa iki kez eklenemez. Hazır katalogdaki 24 fragman da TMDB'nin resmi fragmanlarıyla doğrulandı. | `ekle.php`, `functions.php → tmdbAra(), tmdbYapimGetir(), tmdbRafBul(), katalogAnahtariBul(), katalogBirlestir()` |
| Nerede izlenir? (TMDB) | Kapak penceresi açılınca PHP, TMDB API'sinden yapımın **Türkiye'de** hangi platformlarda olduğunu canlı olarak sorar (cURL + `json_decode()`). Sonuç "Abonelikle izle / Ücretsiz / Kirala / Satın al" başlıklarıyla ve son kontrol zamanıyla gösterilir. Türkiye'de yoksa "hiçbir platformda yok, üyelik almana gerek yok" yazar. Cevap 6 saat oturumda saklanır. Bağlantı yoksa site bozulmaz, JustWatch bağlantısı gösterilir. | `functions.php → tmdbIstek(), izlemeSecenekleriGetir(), nereDeIzlenirOlustur()` |
| Ses efektleri | Kaset seçme, kaseti video oynatıcıya takma ve kanal değiştirme sesleri. Ses dosyası yoktur; sesler tarayıcının Web Audio API'si ile üretilir. Varsayılan kapalıdır, üst bardaki "Ses" düğmesiyle açılır. | `assets/js/ses.js` |
| Üyelik (isteğe bağlı) | Giriş zorunlu değildir: misafir tüm kataloğu gezer, fragman izler, öneri ve rehberi kullanır. Kaset eklemek, puan/not vermek ve kişisel raf için giriş gerekir; girişten sonra kullanıcı kaldığı sayfaya döner. Her üye kendi rafını görür. Parolalar `password_hash()` ile saklanır, `password_verify()` ile kontrol edilir. Girişte oturum kimliği yenilenir. 5 hatalı denemeden sonra 60 saniye bekletilir. Yeni üyenin rafı boş başlar; rafa yalnızca kendi eklediği kasetler girer. Ana sayfa katalogdaki tüm kasetleri gösterir, üyenin kendi kasetleri durum ve puan etiketiyle işaretlenir. İlk kurulumda `demo` / `filmrafi123` deneme hesabı otomatik açılır. | `giris.php`, `kayit.php`, `cikis.php`, `functions.php → kullaniciOlustur(), oturumAc(), girisGerekli()` |
| MySQL veritabanı | 10 tablo: `kullanicilar`, `kayitlar`, `yorumlar`, `yorum_oylari`, `listeler`, `liste_ogeleri`, `takipler`, `bolum_izleme`, `bildirimler`, `tmdb_yapimlar`. Eski kurulumlarda eksik sütunlar (`kayitlar.guncelleme`, `yorumlar.gizli`) `sutunEkle()` ile otomatik eklenir. Veritabanı ve tablolar ilk açılışta otomatik oluşturulur (`kurulum.sql` elle kurulum için). Her sorgu kullanıcı kimliğiyle sınırlıdır: bir üye başkasının kaydını göremez, değiştiremez, silemez. | `baslat.php`, `functions.php → veritabani(), arsivGetir(), kayitEkle(), kayitGuncelle(), kayitSil()` |
| CSRF koruması | Tüm POST formlarında (ekle, güncelle, sil, giriş, kayıt, çıkış) oturuma özel gizli jeton vardır; başka sitelerden gönderilen sahte formlar reddedilir. | `functions.php → csrfAlani(), csrfDogrula()` |
| Gece / gündüz modu | Fragman odasındaki lambaya tıklayınca oda kararır, ışık yalnızca TV'den gelir. Yalnızca CSS (`:checked`) ile yapılır, JavaScript yoktur. | `izle.php`, `style.css → 10e` |
| Oyuncu ve yönetmen | Kapak penceresinde yönetmen (dizilerde yaratıcı), süre/sezon sayısı ve ilk 6 oyuncu TMDB'den gelir; 24 saat önbelleğe alınır. | `functions.php → tmdbEkipGetir()` |
| Film sayfası (IMDb tarzı) | Her yapımın herkese açık sayfası (`film.php?k=scarface`): afiş, künye, oyuncular, Film Rafı puanı, TMDB puanı, kullanıcının kendi puanı, nerede izlenir, benzer yapımlar ve eleştiriler. Katalogda olmayan yapımlar da (`k=tmdb-movie-603`) TMDB'den açılır. | `film.php`, `functions.php → yapimBul()` |
| Topluluk puanı ve dağılım | Yalnızca gerçek üyelerin oyları sayılır (demo hesabının örnek puanları hariç). Film sayfasındaki 10 yıldızdan biri tıklanınca oy anında kaydedilir (her yıldız ayrı bir POST düğmesi, JavaScript yok); yapım rafta değilse "Tamamlandı" olarak eklenir, oy geri alınabilir. Üyelerin puanları `AVG`, `COUNT`, `GROUP BY` ile hesaplanır; 10'dan 1'e her puanı kaç üyenin verdiği çubuklarla gösterilir. | `functions.php → toplulukPuani()` |
| En İyi 50 | IMDb Top 250'nin ağırlıklı puan formülü: `WR = (v/(v+m))·R + (m/(v+m))·C`. Az oy alan yapım genel ortalamaya çekilir. | `enler.php`, `functions.php → agirlikliPuan(), enIyilerListesi()` |
| Eleştiriler | Üyeler başlıklı eleştiri yazar (POST, doğrulama, `htmlspecialchars` + `nl2br`). Sürpriz bozan eleştiriler kapalı gelir (`<details>`). "Faydalı buldum" oyu verilir, en faydalı en üstte; kendi eleştirine oy verilemez. | `yorum.php`, `functions.php → yorumKaydet(), yorumOyuDegistir()` |
| Kişi sayfası | Oyuncu ve yönetmen adları tıklanabilir: biyografi, en bilinen işleri, yönettikleri ve oynadıkları; rafındaki yapımlar işaretlenir. | `kisi.php`, `functions.php → kisiGetir()` |
| Keşfet | TMDB'den haftanın popülerleri, Türkiye'de vizyondakiler ve yakında gelecekler. | `kesfet.php`, `functions.php → kesfetListesi()` |
| Üye profili | `uye.php?u=demo`: rafın özeti, ortalama puan, favori tür, en yüksek puan verdikleri, eleştiriler ve listeler. Notlar gizli kalır. | `uye.php` |
| Kişisel listeler | "Cadılar Bayramı gecesi" gibi listeler; film sayfasından eklenir, herkes görebilir, yalnızca sahibi değiştirebilir. | `listeler.php`, `liste.php`, `liste_islem.php` |
| Zevk uyumu | Başka bir üyenin profilinde "%82 zevk uyumu": ikisinin de puan verdiği yapımlar için `1 - |puanA - puanB| / 9` ortalaması (en az 3 ortak puan). "İkiniz de bayıldınız" ve "En büyük ayrılığınız" da gösterilir. Uyum, kadranda yalnızca CSS (`conic-gradient`) ile çizilir. | `uye.php`, `functions.php → zevkUyumu(), uyumYorumu()` |
| Takip ve akış | Üyeler takip edilir (POST). Takip Akışı'nda takip edilenlerin izledikleri, verdikleri puanlar, eleştirileri ve liste eklemeleri tarih sırasıyla görünür; ana sayfada son 4 hareket. Üyeler sayfası, üyeleri zevk uyumuna göre sıralar. | `takip.php`, `akis.php`, `uyeler.php`, `functions.php → takipDegistir(), akisGetir()` |
| Genel arama | Üstteki arama kutusu tek sayfada arar: rafındakiler, katalog, TMDB'deki tüm film ve diziler, oyuncu ve yönetmenler, üyeler ve listeler. GET ile çalışır, sonuç adresi paylaşılabilir. Üyeler ve listeler `LIKE` ile hazırlanmış sorguda aranır. | `arama.php`, `functions.php → tmdbGenelAra(), katalogdaAra(), uyeAra(), listeAra()` |
| Dizi bölüm takibi | Dizilerin film sayfasında sezon sekmeleri ve bölüm listesi (TMDB). Bölüm tek tek, "buraya kadar" ya da sezonca işaretlenir; ilerleme çubuğu ve sıradaki bölüm (S02B04) gösterilir. İlk bölümde dizi rafa "İzleniyor" olarak eklenir, bütün bölümler bitince durum kendiliğinden "Tamamlandı" olur. | `bolum.php`, `film.php`, `functions.php → diziSezonlari(), bolumleriIsaretle(), bolumIlerlemesi()` |
| Bildirimler | "Seni takip etti", "Eleştirini faydalı buldu", "Eleştirin gizlendi". Üst çubukta zil ve okunmamış sayısı; "Tümünü okundu say" POST ile. Takip et/bırak tekrarlanınca bildirim çoğalmaz. | `bildirimler.php`, `functions.php → bildirimGonder()` |
| Yönetim | Kendi yazdığımız moderasyon sayfası (hazır panel değil): site özeti, eleştiri gizle/göster/sil, üye sil. Yöneticiler `ayarlar.php` içindeki `YONETICILER` listesinde tanımlıdır; demo hesabı ve yöneticiler silinemez. | `yonetim.php`, `yonetim_islem.php`, `functions.php → yoneticiMi(), yoneticiGerekli()` |
| Gelişmiş arama | IMDb'nin "Advanced Search"ü gibi: film/dizi, tür, yıl aralığı, en düşük puan, en uzun süre, orijinal dil, sıralama ve "rafımda olanları gösterme". Tüm filtreler GET ile doğrulanır (beyaz liste, sayı aralıkları); sonuçlar TMDB "discover" aramasından gelir, filtreler korunarak sayfalara bölünür. Hazır aramalar tek tıkla doldurulur. | `gelismis.php`, `functions.php → gelismisFiltreleriAl(), gelismisAra()` |
| Ana sayfa vitrini | IMDb ana sayfası gibi: en üstte haftanın öne çıkanları (geniş sahne görselli, yana kaydırılan slaytlar; yalnızca CSS `scroll-snap`), altında "Kaldığın yerden devam et" (dizilerde sıradaki bölümle), "Şu an vizyonda" ve "Film Rafı En İyi 10" şeritleri; raflar en altta. Filtre seçilince vitrin gizlenir. | `parcalar/vitrin.php`, `functions.php → devamEdilecekler()` |
| Seri kutuları | Film bir serinin parçasıysa (Baba üçlemesi, Yüzüklerin Efendisi...) film sayfasında karton kılıflı VHS kutu seti çıkar: serinin filmleri çıkış sırasıyla, rafındakiler durum ve puanıyla işaretli, "Rafında 2/3"; hepsi raftaysa "Seti tamamladın" damgası. Veriler TMDB koleksiyonlarından gelir. | `film.php`, `functions.php → seriGetir()` |
| Raporlama ve istatistik | Film/dizi sayısı, ortalama puan, raflara göre durum dağılımı grafiği + tablo, en yüksek puanlı 3 kaset | `istatistik.php` |

Ek özellikler:

- **Katalogdan seçim:** Film yazılmaz, katalogdan seçilir; böylece yazım hatası olmaz ve kapak/fragman otomatik gelir.
- **Kapak penceresi:** `index.php?film=ID` adresiyle PHP tarafından açılır (JavaScript gerekmez).
- **Fragman sayfası:** `izle.php?id=ID`; fragman CSS ile çizilmiş antenli tüplü TV'de oynar.
- **Post/Redirect/Get:** Ekleme ve silmeden sonra yönlendirme yapılır; F5 formu tekrar göndermez. Bildirim mesajı oturum üzerinden bir kez gösterilir.
- **Türkçe uyumlu arama:** `kucukHarf()` fonksiyonu İ/ı harflerini doğru çevirir.
- **Mobil uyumlu** tasarım.

---

## Ekran görüntüleri

| | |
|---|---|
| **1. Ana sayfa** (öne çıkanlar, tüplü TV vitrini) | **2. Kayıt listeleme** (raflar `foreach` ile, üstte toplam ve durum sayaçları) |
| ![Ana sayfa](ekran_goruntuleri/1_ana_sayfa.jpg) | ![Kayıt listeleme](ekran_goruntuleri/2_kayit_listeleme.jpg) |
| **3. Yeni kayıt ekleme formu** (POST) | **4. Hatalı giriş** (boş form gönderildi; PHP doğrulama mesajları) |
| ![Yeni kayıt formu](ekran_goruntuleri/3_yeni_kayit_formu.jpg) | ![Hatalı giriş](ekran_goruntuleri/4_hatali_giris_dogrulama.jpg) |
| **5. Filtreleme** (GET: `?kategori=Suç&durum=tamamlandi` → 7 kaset) | **6. Kapak penceresi ve silme** ("Raftan Kaldır", POST) |
| ![Filtreleme](ekran_goruntuleri/5_filtreleme.jpg) | ![Silme](ekran_goruntuleri/6_kapak_penceresi_silme.jpg) |

---

## Klasör yapısı

```
Film_Rafı/
├── kontrol.php        Kurulum kontrolü (PHP, MySQL, TMDB, yönetici)
├── baslat.php         Her sayfanın başında: oturum, MySQL, giriş kontrolü
├── baglanti.php       PDO ile MySQL bağlantısı (tek dosya)
├── giris.php          Üye girişi (POST)
├── kayit.php          Üye olma (POST)
├── cikis.php          Çıkış (POST + CSRF)
├── kurulum.sql        Veritabanı, tablolar, test hesapları ve örnek kayıtlar (tek dosya)
├── veritabani/        kurulum.sql'in bölümlere ayrılmış hâli (sırayla çalıştırılır)
│   ├── 01_veritabani.sql   Veritabanını oluşturur
│   ├── 02_tablolar.sql     10 tablonun yapısı (CREATE TABLE)
│   ├── 03_kullanicilar.sql İki test hesabı (INSERT)
│   ├── 04_kayitlar.sql     Örnek kayıtlar (INSERT)
│   └── 05_sorgular.sql     Kontrol sorguları (SELECT)
├── film.php           Film sayfası (puanlar, eleştiriler, benzerler)
├── enler.php          En İyi 50 (ağırlıklı puan)
├── kisi.php           Oyuncu / yönetmen sayfası
├── kesfet.php         Popüler, vizyonda, yakında (TMDB)
├── uye.php            Herkese açık üye profili
├── listeler.php       Üyenin listeleri ve yeni liste formu
├── liste.php          Tek bir listenin sayfası
├── liste_islem.php    Liste oluştur / sil / ekle / çıkar (POST)
├── yorum.php          Eleştiri yaz / sil / faydalı oyu (POST)
├── uyeler.php         Üyeler (zevk uyumuna göre sıralı)
├── akis.php           Takip akışı
├── takip.php          Takip et / bırak (POST)
├── arama.php          Genel arama
├── gelismis.php       Gelişmiş arama (TMDB discover)
├── bolum.php          Dizi bölüm işaretleme (POST)
├── puan.php           Film sayfasından hızlı oy (POST)
├── bildirimler.php    Bildirimler
├── yonetim.php        Yönetim (yalnızca yöneticiler)
├── yonetim_islem.php  Eleştiri gizle/sil, üye sil (POST)
├── index.php          Ana sayfa: raflar, filtre, sayaçlar, kapak penceresi
├── ekle.php           Yeni kayıt formu ve POST işleme
├── sil.php            POST ile kayıt silme
├── guncelle.php       POST ile durum / puan / not güncelleme
├── istatistik.php     Arşiv Defteri: özet sayılar ve dağılım grafiği
├── oneri.php          "Bu akşam ne izlesem?": tercihe göre öneri
├── rehber.php         Haftalık TV rehberi (gazete sayfası)
├── izle.php           Fragmanı tüplü TV'de oynatan sayfa
├── functions.php      Kullanıcı tanımlı PHP fonksiyonları
├── data.php           Durumlar, kategoriler, katalog ve başlangıç kayıtları
├── ayarlar.ornek.php  Gizli ayarlar için örnek (ayarlar.php olarak kopyalanır)
├── ayarlar.php        TMDB API anahtarı — GitHub'a GÖNDERİLMEZ
├── .gitignore         Git'in göndermeyeceği dosyalar (anahtar, kapaklar)
├── parcalar/
│   ├── ust.php        Ortak üst bölüm (head, üst bar, profil menüsü, bildirim)
│   ├── tmdb_uyari.php TMDB anahtarı yokken gösterilen bilgi notu
│   ├── vitrin.php     Ana sayfa vitrini (öne çıkanlar ve şeritler)
│   ├── ekip.php       Yönetmen ve oyuncular bölümü (kapak penceresi + film sayfası)
│   ├── takip_dugmesi.php / akis_ogesi.php  Takip düğmesi ve akış satırı
│   ├── kapi_ust.php / kapi_alt.php  Giriş ve kayıt sayfalarının ortak kısmı
│   ├── ortam_hatasi.php  PHP eski ya da MySQL eklentisi kapalıysa gösterilen sayfa
│   ├── vt_hatasi.php  MySQL kapalıysa gösterilen yönlendirme sayfası
│   └── alt.php        Ortak alt bölüm (footer, script)
├── assets/
│   ├── css/style.css  Tüm tasarım (raf, VHS, TV, dolap)
│   ├── js/app.js      Silme onayı (confirm), ESC ile kapatma
│   ├── js/ses.js      Ses efektleri (Web Audio, dosyasız)
│   └── kapaklar/      Kapak resimleri (ör. scarface.jpg)
├── eski_surum/        Gemini ile hazırlanan ilk sürüm (CineVault) yedeği
├── ekran_goruntuleri/ Teslim için ekran görüntüleri (6 adet)
└── README.md
```

### Kullanıcı tanımlı fonksiyonlar (functions.php)

| Fonksiyon | Görevi |
|---|---|
| `guvenli()` | `htmlspecialchars()` ile güvenli çıktı |
| `kucukHarf()` | Türkçe uyumlu küçük harfe çevirme |
| `veritabani()` | PDO ile MySQL'e bağlanır, veritabanı ve tablolar yoksa oluşturur |
| `arsivGetir()` | Üyenin rafındaki kayıtları getirir |
| `kayitEkle()` / `kayitGuncelle()` / `kayitSil()` | Hazırlanmış sorgularla ekleme, güncelleme, silme (yalnızca üyenin kendi kaydı) |
| `baslangicRafiniKur()` | Yeni üyenin rafını örnek kasetlerle doldurur (transaction) |
| `tmdbYapimKaydet()` | TMDB'den eklenen yapımı herkesin kataloğuna kaydeder |
| `kullaniciOlustur()` / `kullaniciBul()` | Üye kaydı (`password_hash()`) ve arama |
| `kayitFormunuDogrula()` | Üyelik formu doğrulaması (ad, kullanıcı adı biçimi ve benzersizliği, parola) |
| `oturumAc()` / `girisGerekli()` / `donusAdresi()` | Girişte oturum açar; yalnızca üyelere açık işlemlerde misafiri giriş sayfasına yollar ve girişten sonra kaldığı sayfaya döndürür |
| `vitrinArsivi()` | Misafirin gördüğü örnek rafı (veritabanına yazmadan) hazırlar |
| `girisBeklemeSuresi()` / `hataliGirisKaydet()` | 5 hatalı denemeden sonra 60 saniye bekletme |
| `csrfAlani()` / `csrfDogrula()` | Formlara gizli jeton ekler ve doğrular |
| `basHarfler()` | Profil rozeti için adın baş harfleri |
| `tmdbEkipGetir()` | Yönetmen, oyuncular, süre, sezon, TMDB puanı ve benzer yapımlar |
| `yapimBul()` | Anahtara göre yapımı katalogdan ya da TMDB'den bulur |
| `toplulukPuani()` | Üye puanlarının ortalaması, oy sayısı ve 1-10 dağılımı |
| `agirlikliPuan()` / `enIyilerListesi()` | IMDb ağırlıklı puan formülü ve En İyi 50 listesi |
| `yorumlariGetir()` / `yorumDogrula()` / `yorumKaydet()` / `yorumSil()` / `yorumOyuDegistir()` | Eleştiriler ve "faydalı" oyları |
| `listeleriGetir()` / `listeOlustur()` / `listeyeEkle()` / `listedenCikar()` / `listeSahibiMi()` | Kişisel listeler (sahiplik kontrollü) |
| `zevkUyumu()` / `uyumYorumu()` | İki üyenin ortak puanlarından uyum yüzdesi ve yorumu |
| `takipEdiyorMu()` / `takipDegistir()` / `takipSayilari()` | Takip sistemi (kendini takip edemezsin) |
| `akisGetir()` / `neZamanOnce()` | Üç kaynaktan (raf, eleştiri, liste) birleştirilen akış; "3 saat önce" biçimi |
| `uyeleriGetir()` | Üyeler ve sayıları (alt sorgularla) |
| `kisiGetir()` | Oyuncu/yönetmen bilgisi ve filmografisi (TMDB) |
| `kesfetListesi()` | Popüler / vizyonda / yakında listeleri (TMDB) |
| `favoriTur()` | Üyenin en çok kaseti olan rafı |
| `afisKartiOlustur()` / `puanYaz()` | Ortak afiş kartı ve Türkçe puan biçimi |
| `kayitBul()` | id'ye göre kayıt bulur |
| `rafaEklenmisMi()` | Mükerrer kayıt kontrolü |
| `kayitlariAra()` | Üyenin kayıtlarında SQL ile arama, filtre ve sıralama (hazırlanmış sorgu) |
| `kayitlariFiltrele()` / `kayitlariSirala()` | Misafir vitrini ve katalog kasetlerinde arama, filtre ve iki yönlü sıralama |
| `istatistikHesapla()` | Sayaçlar ve tamamlanma yüzdesi |
| `durumPuanNotDogrula()` | Ekleme ve güncellemede ortak alanların doğrulanması |
| `formuDogrula()` | Ekleme formunun doğrulanması (yapım seçimi + ortak alanlar) |
| `kayitlariSirala()` | `usort()` ile ada / puana / yıla göre sıralama |
| `oneriBul()` | Tercihlere uyan yapımları bulur, zevke göre puanlar ve sıralar |
| `donemeUygunMu()` | Yapımın yılı seçilen döneme uyuyor mu? |
| `haftalikRehberOlustur()` | Haftanın yayın akışını gün gün oluşturur (`date()`, `strtotime()`) |
| `tmdbAra()` | TMDB'de film/dizi arar, sonuçları kart bilgisine çevirir |
| `tmdbYapimGetir()` | Seçilen yapımın ayrıntılarını, afişini ve en uygun fragmanını alır |
| `tmdbRafBul()` | TMDB türlerini bizim raflarımıza eşler |
| `katalogAnahtariBul()` | Aynı yapımın hazır katalogda olup olmadığını bulur (mükerrer kayıt önlemi) |
| `katalogBirlestir()` | Sabit katalog ile TMDB'den eklenen yapımları birleştirir |
| `tmdbIstek()` | TMDB API'sine sunucu tarafında istek atar, JSON'u diziye çevirir |
| `izlemeSecenekleriGetir()` | Yapımın Türkiye'deki platformlarını bulur, oturumda önbelleğe alır |
| `nereDeIzlenirOlustur()` | Doğrulanmış platformları (abonelik/kiralık/satın al) HTML olarak üretir |
| `kapakOlustur()` | Kapak resmini ya da CSS ile çizilmiş VHS kapağını döndürür |
| `ortalamaPuan()` | Puanlı kayıtların ortalaması |
| `turIstatistikleri()` | Her raf için durum sayıları ve ortalama puan |
| `enYuksekPuanlilar()` | En yüksek puanlı kayıtlar |
| `puanRozetiOlustur()` | Puanı yıldızlı rozet olarak döndürür |
| `durumRozetiOlustur()` | Duruma göre renkli etiket döndürür |
| `kapakYolu()` | Kapak dosyası varsa yolunu döndürür |
| `adresOlustur()` | Filtreleri koruyarak bağlantı üretir |
| `bildirimAyarla()` / `bildirimAl()` | Bir kez gösterilen bildirim mesajı |
| `yonlendir()` | `header('Location: ...')` ile yönlendirme |

---

## XAMPP üzerinde çalıştırma

**Gerekenler:** XAMPP (PHP **8.0 veya üstü**, MySQL/MariaDB) ve internet bağlantısı (afişler, fragmanlar, TMDB verileri ve yazı tipleri internetten gelir).

1. Proje klasörünü `C:\xampp\htdocs\Film_Rafi` olarak kopyalayın (klasör adında Türkçe karakter olmasın).
2. XAMPP Control Panel'den **Apache** ve **MySQL**'i başlatın (ikisi de yeşil olmalı).
3. Tarayıcıda **`http://localhost/Film_Rafi/kontrol.php`** adresini açın. Bu sayfa PHP sürümünü, MySQL bağlantısını, TMDB anahtarını ve yönetici ayarını tek tek dener; her satır ✓ olmalı.
4. **Veritabanı:** `http://localhost/phpmyadmin` → üstteki **SQL** sekmesi → `kurulum.sql` dosyasının içeriğini yapıştırıp **Git**. Bu dosya `film_rafi` veritabanını, tabloları, iki test hesabını ve örnek kayıtları oluşturur. (Bu adımı atlarsanız site ilk açılışta tabloları kendisi oluşturur.)
5. **`http://localhost/Film_Rafi/`** adresine geçin.
6. Site giriş yapmadan gezilebilir. Üye özelliklerini denemek için sağ üstten **Giriş yap**. Test hesapları (yalnızca bu projede kullanılır):
   - **demo / filmrafi123**: 5 örnek kayıt (yönetici değildir)
   - **deneme / deneme123**: 3 farklı örnek kayıt (iki hesap arasındaki erişim denemeleri için)
   - Yönetici hesabı: teslim dosyasındaki `HOCAYA_NOT.txt` içinde (bu bilgi GitHub'a konmaz)
   - Ya da "Üye ol" ile yeni hesap açın.

**Sık karşılaşılan sorunlar**

| Belirti | Çözüm |
|---|---|
| "Veritabanına ulaşılamıyor" sayfası | MySQL'i başlatın. MySQL parolası ya da portu farklıysa `ayarlar.php` içine `VT_PAROLA` / `VT_PORT` ekleyin. |
| "PHP sürümü eski" sayfası | XAMPP'ın PHP 8.x içeren sürümünü kurun. |
| "MySQL eklentisi kapalı" sayfası | `php.ini` içinde `extension=pdo_mysql` satırını açın, Apache'yi yeniden başlatın. |
| Oyuncular, arama sonuçları, "Nerede izlenir?" görünmüyor | `ayarlar.php` yok ya da TMDB anahtarı boş; aşağıdaki adımlara bakın. Site anahtar olmadan da çalışır, yalnızca bu bölümler gizlenir. |
| Her şeyi sıfırlamak | phpMyAdmin'de `film_rafi` veritabanını silin; sonraki açılışta yeniden kurulur. |

**Yönetici:** `ayarlar.php` içindeki `YONETICILER` listesindeki kullanıcı adları yöneticidir; bu adlar kayıt formunda alınamaz. `YONETICI_ILK_PAROLA` tanımlıysa, temiz bir kurulumda yönetici hesabı bu parolayla kendiliğinden açılır. Demo hesabını yönetici yapmayın; parolası giriş sayfasında herkese açık.

### TMDB API anahtarı ("Nerede izlenir?" için)
1. https://www.themoviedb.org adresinde ücretsiz hesap açın ve e-postanızı doğrulayın.
2. Profil → **Ayarlar → API** sayfasından bir API anahtarı isteyin (kullanım türü: kişisel/eğitim).
3. Verilen **API Key** (kısa) ya da **API Read Access Token** (uzun) değerini kopyalayın.
4. Proje klasöründeki `ayarlar.ornek.php` dosyasını **`ayarlar.php`** adıyla kopyalayın.
5. `ayarlar.php` içinde `const TMDB_API_ANAHTARI = '';` satırında tırnakların arasına anahtarı yapıştırın.
6. `ayarlar.php` yoksa ya da anahtar boşsa site yine çalışır; TMDB'ye bağlı bölümlerin yerinde kısa bir bilgi notu çıkar.

> `ayarlar.php` gizli anahtar içerir ve `.gitignore` sayesinde GitHub'a gönderilmez. Bu dosyayı kimseyle paylaşmayın.

> Bu ürün TMDB API'sini kullanır ancak TMDB tarafından onaylanmamış veya desteklenmemiştir. İzleme platformu verileri JustWatch'tan gelir.

### GitHub'dan indirenler için
- **TMDB anahtarı depoda yoktur** (gizli tutulması gerekir). Kendi ücretsiz anahtarınızı alıp `ayarlar.php` dosyasına ekleyin (yukarıdaki adımlar). Anahtar olmadan şunlar çalışır: raflar ve 63 film, afişler, fragmanlar, üyelik, puanlar, eleştiriler, listeler, takip. Şunlar görünmez: oyuncular, "Nerede izlenir?", TMDB araması, Keşfet, gelişmiş arama, bölüm takibi, seri kutuları, ana sayfadaki TV vitrini. Bu bölümlerin yerinde ne yapılacağını anlatan kısa bir not çıkar; `kontrol.php` de durumu gösterir.
- **Hosting'e yüklerken** `ayarlar.php` yerine sunucunun ortam değişkenleri de kullanılabilir: `TMDB_API_ANAHTARI`, `VT_SUNUCU`, `VT_ADI`, `VT_KULLANICI`, `VT_PAROLA`, `VT_PORT`. Böylece anahtar hiçbir zaman koda yazılmaz. (GitHub Pages PHP çalıştırmaz; canlı demo için PHP + MySQL destekleyen bir sunucu gerekir.)
- Kapak resimleri depoda yoktur (film afişleri telif hakkına tabidir); afişler TMDB'nin resim sunucusundan gelir. Dilerseniz `assets/kapaklar/` klasörüne kendi resimlerinizi ekleyebilirsiniz.

### Kapak resmi ekleme
`assets/kapaklar/` klasörüne katalog anahtarıyla aynı adda bir resim koyun
(ör. `scarface.jpg`, `the-godfather.png`). Dosya adları **küçük harf** olmalı ve boşluk yerine tire kullanılmalıdır. Resim yoksa CSS ile çizilmiş bir VHS kapağı gösterilir.

### Yeni film / kategori ekleme
`data.php` içindeki `$katalog` dizisine yeni bir satır, `$kategoriler` dizisine yeni bir tür eklemek yeterlidir.

---

## Bilinen eksikler

- Bazı YouTube videoları başka sitelere gömülmeye izin vermez; bu durumda sayfadaki "YouTube'da ara" bağlantısı kullanılabilir.
- Hatalı giriş sınırı oturuma bağlıdır; çerezleri silen biri sayacı sıfırlayabilir (gerçek bir sitede IP veya veritabanı tabanlı sınır gerekir).
- Demo hesabının parolası giriş sayfasında yazılıdır; site internete açılacaksa bu hesap silinmelidir.
- TMDB'den gelen veriler (oyuncular, sezonlar, arama) oturumda önbelleğe alınır; çok yeni değişiklikler birkaç saat gecikmeyle görünebilir.

### JavaScript hakkında
Site **senkron** çalışır: her işlem bir form gönderimi ya da bağlantıyla sayfa yükler; AJAX/`fetch` kullanılmaz.
`assets/js/` altındaki iki küçük dosya yalnızca isteğe bağlı kolaylıklar içindir ve JavaScript kapalıyken site tamamen çalışır:
- `app.js` (34 satır): silmeden önce "emin misiniz?" sorusu, ESC ile kapak penceresini kapatma, menü
- `ses.js` (126 satır): varsayılan olarak kapalı ses efektleri (Web Audio API ile, dosyasız)

---

## Yapay zekâ kullanımı

Bu projede yapay zekâ araçları yoğun olarak kullanıldı. Kodun büyük bölümü yapay zekâ tarafından yazıldı;
proje konusu, tasarım yönü, özelliklerin seçimi, kabul/ret kararları ve testler bana aittir.

| Araç | Ne için kullanıldı |
|---|---|
| Google Gemini | İlk sürüm (CineVault): dashboard arayüzü, `$_SESSION` tabanlı kayıt yapısı, rozet fonksiyonları (`eski_surum/` klasöründe saklanıyor) |
| Claude (Anthropic) | İlk sürümün hocanın kurallarına göre denetlenmesi (GET ile silme, eksik filtre vb.) ve dosyalara bölünmesi; VHS raf, kapak penceresi, tüplü TV ve fragman odası tasarımlarının HTML/CSS ile kodlanması; TMDB entegrasyonu (kapaklar, fragmanlar, oyuncular, "Nerede izlenir?"); `$_SESSION`'dan MySQL/PDO'ya geçiş; üyelik, CSRF koruması ve giriş denemesi sınırı; film sayfası, eleştiriler, listeler, takip ve zevk uyumu, bildirimler, yönetim sayfası; genel ve gelişmiş arama; dizi bölüm takibi; ana sayfa vitrini, seri kutuları; kurulum kontrolü; her aşamada test senaryolarının yazılıp çalıştırılması; bu README |

**Nasıl çalıştık:** Ben ne istediğimi Türkçe anlattım (çoğu zaman referans fotoğraflarla), Claude kodu yazıp bir test kopyasında denedi ve bilgisayarımdaki XAMPP klasörüne aktardı; ben tarayıcıda deneyip geri bildirim verdim ve sonraki adıma karar verdim.

**Örnek istemler:**
> "Hocanın kuralları bu, senkron bir site istiyor, asenkron olmayacak. Tasarımda bir VHS rafı düşünüyorum; kasete tıklayınca kapak ortaya gelsin, 'Fragmana git' deyince yeni sayfada antenli tüplü bir TV'nin içinde fragman oynasın."

> "Kullanıcı sanki koltukta oturuyor da TV'ye bakıyormuş gibi olsun; masada pizza kutusunda son 1-2 dilim kalmış olsun."

> "Unutma, bu IMDb tarzı bir film sitesi; DVD/VHS kiralama sitesi değil."

**Kendi katkılarım:**
- Proje konusunun, site adının (Film Rafı) ve 80'ler VHS konseptinin belirlenmesi; referans tasarım fotoğraflarının seçilip paylaşılması
- Raf, kapak penceresi, tüplü TV ve dağınık oda (koltuk, kumanda, pizza, kirli akvaryum) gibi tasarım fikirleri
- Hangi özelliklerin ekleneceğine karar verilmesi; önerilerin değerlendirilip bir kısmının reddedilmesi (ör. rozet ve oyun önerileri), tasarımın konseptten çıktığı yerlerin fark edilip düzeltilmesinin istenmesi
- Ürün kararları: girişin zorunlu olmaması, misafirin izleme bilgisi görmemesi, yeni üyenin rafının boş başlaması, Film Rafı puanının yalnızca gerçek üye oylarından oluşması
- Kapak resimlerinin indirilip `assets/kapaklar/` klasörüne yerleştirilmesi
- TMDB hesabının açılması ve API anahtarının alınması; XAMPP/MySQL kurulumu
- Sitenin tarayıcıda denenmesi ve hataların bildirilmesi (ör. yeni hesapta raftaki film sayısının azalması, kaydetmediğim filmlerin "izlenecek" görünmesi)

---
