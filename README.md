# 🧪 Illatlabor – Parfümkeverő és Laboratóriumi Nyilvántartó Rendszer

**Szoftverfejlesztő és tesztelő vizsgaremek**

Az **Illatlabor** egy komplex, webes parfümkészítő és laboratóriumi receptúra-nyilvántartó alkalmazás, amely egyesíti a precíz laboratóriumi mérések logikáját a parfümkészítés művészetével. A rendszer segítségével tervezhetők az egyedi illatkompozíciók, pontosan számíthatók az összetevők arányai, térfogatai és alapanyagköltségei, valamint vizuális grafikonokon is elemezhetők az elkészült illatok.

---

## 👥 Készítők

* **Cseh - Molnár Adrienn** – UI/UX & Tesztelés
* **Cseh József** – Fejlesztés & Rendszerarchitektúra

---

## ✨ Főbb funkciók

* **Parfümkeverő és receptszerkesztő (`parfum_szerkeszto.php`):**
  * Új illatkompozíciók létrehozása és meglévők módosítása.
  * Szigorú **100%-os arányellenőrzés** kliens- és szerveroldalon egyaránt.
  * Automatikus ml- és alapanyagköltség-kalkuláció a választott kiszerelés (10–250 ml) és koncentráció (EdC, EdT, EdP, Parfum) alapján.
  * Illatpiramis (fej-, szív-, alapjegy), párolgási profil, IFRA EU allergének, üvegtípus és saját kép vagy automatikus SVG színminta rögzítése.
* **Vizuális elemzések és nézőke (`parfum_nezoke.php`):**
  * Dinamikus **5-tengelyes illatradar (pókdiagram)** az illat karakterének ábrázolására.
  * Palack makró összetétel (olaj vs. alkohol vs. adalék), illatpiramis idővonal, oszlopdiagram és jegymegoszlási gyűrűdiagram.
  * Nyomtatható és PDF-be menthető laboratóriumi adatlap.
* **Parfümök kezelése és archívum (`parfumok.php`):**
  * ABC-sorrendű lista, **AJAX élő névkereső**, véletlenszerű parfüm ajánló, kedvencek kezelése és több szempontú részletes szűrő.
* **Alapanyag-nyilvántartás (`alapanyagok.php`):**
  * Illatcsoportokba rendezett alapanyagok teljes körű CRUD kezelése egységárakkal (`Ft/ml`) és leírásokkal.
* **Felhasználó- és jogosultságkezelés (`login.php`, `profil.php`, `felhasznalok.php`):**
  * Szerepkör-alapú hozzáférés (`admin` és `user`), jelszó-erősség validáció, saját profil kezelése és adminisztrátori felhasználókezelő felület.
* **Testreszabható megjelenés (`beallitasok.php`):**
  * Előre definiált témák (pl. *Levendula Alkímia*, *Éjjeli Sötét Labor*, *Botanikus Kert*), betűtípus, kurzor, fényerő és Web Audio API hangeffektek.

---

## 🛠️ Felhasznált technológiák

* **Backend:** PHP 8+ (PDO adatbázis-kezeléssel, prepared statementekkel)
* **Adatbázis:** MySQL / MariaDB (`utf8mb4_hungarian_ci`)
* **Frontend:** HTML5, CSS3 (Grid, Flexbox, animációk), Vanilla JavaScript (Fetch API / AJAX, dinamikus SVG, Web Audio API)

---

## 🚀 Telepítés és futtatás helyi környezetben

1. **Környezet előkészítése:**
   Telepíts egy helyi webszerver csomagot (pl. **WAMP**, **XAMPP** vagy **Laragon**), és indítsd el az **Apache** és **MySQL** szolgáltatásokat.
2. **Fájlok elhelyezése:**
   Másold a projekt mappáját a webszerver gyökérkönyvtárába:
   * WAMP esetén: `C:\wamp64\www\Illatlabor` (vagy `D:\wamp\www\Illatlabor`)
   * XAMPP esetén: `C:\xampp\htdocs\Illatlabor`
3. **Adatbázis beállítása:**
   * A `db.php` fájl alapértelmezetten `localhost`, `root` felhasználó és üres jelszó (`''`) beállításokkal csatlakozik, és első indításkor **automatikusan létrehozza** a `parfum_db` adatbázist, a táblákat, valamint az alapértelmezett felhasználókat és alapanyagokat.
   * Igény esetén a mellékelt `.sql` fájl (`database.sql` / `SQL adatbázis létrehozása.sql`) phpMyAdmin felületen manuálisan is importálható.
4. **Alkalmazás megnyitása:**
   Nyisd meg a böngészőben a `http://localhost/Illatlabor/` címet.

---

## 🔑 Teszt belépési adatok

| Szerepkör | Felhasználónév | Jelszó |
| :--- | :--- | :--- |
| **Adminisztrátor** | `admin` | `titok123` |
| **Felhasználó** | `user` | `titok123` |

---

## 📁 Projektstruktúra

```text
Illatlabor/
├── Kepek/                         # Feltöltött parfümképek és generált SVG színminták
├── database.sql                   # Adatbázis séma és kezdő adatok
├── db.php                         # Adatbázis-kapcsolat és automatikus inicializálás
├── header.php                     # Közös fejléc, navigációs sáv, munkamenet-ellenőrzés
├── footer.php                     # Közös lábléc
├── index.php                      # Főoldal és gyorsindító menü
├── login.php                      # Bejelentkezési felület
├── logout.php                     # Kijelentkezés
├── parfumok.php                   # Parfümök listája, élő kereső, kedvencek, szűrő
├── parfum_szerkeszto.php          # Parfüm receptúra készítése és szerkesztése
├── parfum_nezoke.php              # Részletes adatlap, diagramok és nyomtatás
├── alapanyagok.php                # Laboratóriumi alapanyagok kezelése
├── felhasznalok.php               # Adminisztrátori felhasználókezelés
├── profil.php                     # Saját profil és jelszómódosítás
├── beallitasok.php                # Megjelenítési témák és hangbeállítások
└── nevjegy.php                    # Vizsgaremek és készítők adatai
