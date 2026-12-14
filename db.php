<?php
// d:\wamp\www\Illatlabor\db.php

$host = 'localhost';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

try {
    $pdo = new PDO("mysql:host=$host;charset=$charset", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    $pdo->exec("CREATE DATABASE IF NOT EXISTS parfum_db CHARACTER SET utf8mb4 COLLATE utf8mb4_hungarian_ci;");
    $pdo->exec("USE parfum_db;");

    // 1. Felhasználók tábla
    $pdo->exec("CREATE TABLE IF NOT EXISTS felhasznalok (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nev VARCHAR(100) NOT NULL,
        felhasznalonev VARCHAR(50) NOT NULL UNIQUE,
        jelszo VARCHAR(255) NOT NULL,
        szerepkor ENUM('admin', 'user') DEFAULT 'user',
        regisztracio_datuma TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;");

    // 2. Kategóriák tábla
    $pdo->exec("CREATE TABLE IF NOT EXISTS kategoriak (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nev VARCHAR(100) NOT NULL UNIQUE
    ) ENGINE=InnoDB;");

    // 3. Alapanyagok tábla
    $pdo->exec("CREATE TABLE IF NOT EXISTS alapanyagok (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nev VARCHAR(100) NOT NULL,
        kategoria_id INT NOT NULL,
        ar_ml DECIMAL(10, 2) NOT NULL DEFAULT 50.00,
        leiras TEXT,
        CONSTRAINT fk_alapanyag_kategoria 
            FOREIGN KEY (kategoria_id) 
            REFERENCES kategoriak(id) 
            ON DELETE RESTRICT
    ) ENGINE=InnoDB;");

    // 4. Parfümök tábla (minden mezővel, amit a szerkesztő és nézőke használ)
    $pdo->exec("CREATE TABLE IF NOT EXISTS parfumok (
        id INT AUTO_INCREMENT PRIMARY KEY,
        felhasznalo_id INT NOT NULL,
        nev VARCHAR(150) NOT NULL,
        csalad VARCHAR(100) DEFAULT '',
        fejjegy VARCHAR(100) DEFAULT '',
        szivjegy VARCHAR(100) DEFAULT '',
        alapjegy VARCHAR(100) DEFAULT '',
        hozzavalok TEXT,
        kiszereles VARCHAR(20) DEFAULT '50',
        uveg_tipus VARCHAR(100) DEFAULT 'Standardhenger',
        szorofej_tipus VARCHAR(100) DEFAULT 'Finom porlasztó (Spray)',
        uveg_szin VARCHAR(20) DEFAULT '#1abc9c',
        koncentracio VARCHAR(100) DEFAULT 'Eau de Parfum - EdP (18%)',
        eresi_ido VARCHAR(100) DEFAULT '1 hónap',
        higito VARCHAR(150) DEFAULT 'Denaturált alkohol (Ethanol / Perfumer Alcohol)',
        celcsoport VARCHAR(100) DEFAULT 'Unisex (Mindenki)',
        alkalom VARCHAR(100) DEFAULT 'Minden napos / Hétköznapi',
        parolgasi_fej VARCHAR(20) DEFAULT '30',
        parolgasi_sziv VARCHAR(20) DEFAULT '4',
        parolgasi_alap VARCHAR(20) DEFAULT '12',
        allergének TEXT,
        megjegyzes TEXT,
        kep VARCHAR(255) DEFAULT '',
        kedvenc TINYINT(1) NOT NULL DEFAULT 0,
        letrehozas_datuma TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT fk_parfum_felhasznalo 
            FOREIGN KEY (felhasznalo_id) 
            REFERENCES felhasznalok(id) 
            ON DELETE CASCADE
    ) ENGINE=InnoDB;");

    // Kezdeti felhasználók beszúrása, ha még üres a tábla (jelszó: titok123)
    $userCheck = $pdo->query("SELECT COUNT(*) FROM felhasznalok")->fetchColumn();
    if ($userCheck == 0) {
        $defaultHash = password_hash('titok123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO felhasznalok (nev, felhasznalonev, jelszo, szerepkor) VALUES (?, ?, ?, ?)");
        $stmt->execute(['Főadminisztrátor', 'admin', $defaultHash, 'admin']);
        $stmt->execute(['Labor Felhasználó', 'user', $defaultHash, 'user']);
    }

    // Kezdeti kategóriák és alapanyagok beszúrása, ha még üresek
    $katCheck = $pdo->query("SELECT COUNT(*) FROM kategoriak")->fetchColumn();
    if ($katCheck == 0) {
        $pdo->exec("INSERT INTO kategoriak (id, nev) VALUES 
            (1, 'Citrusos jegyek'),
            (2, 'Virágos jegyek'),
            (3, 'Fás jegyek'),
            (4, 'Fűszeres jegyek'),
            (5, 'Gourmand / Édes jegyek'),
            (6, 'Pézsma és Fixálók');");

        $pdo->exec("INSERT INTO alapanyagok (nev, kategoria_id, ar_ml, leiras) VALUES 
            ('Bergamott illóolaj', 1, 45, 'Friss, citrusos, élénkítő fejjegy.'),
            ('Citromlé kivonat', 1, 35, 'Üde, tiszta citrusos frissesség.'),
            ('Grapefruit esszencia', 1, 40, 'Fanyar, energikus gyümölcsös jegy.'),
            ('Mandarin olaj', 1, 38, 'Édesebb, lágy citrusos karakter.'),
            ('Jázmin abszolút', 2, 120, 'Édeskés, egzotikus és gazdag virágillat.'),
            ('Damaszkuszi rózsa olaj', 2, 150, 'Intenzív, elegáns virágos szívjegy.'),
            ('Levendula kivonat', 2, 30, 'Klasszikus, aromás és tiszta illat.'),
            ('Narancsvirág hidrolátus', 2, 65, 'Lágy, mézes-virágos elegancia.'),
            ('Szantálfa olaj', 3, 95, 'Meleg, krémes és tartós fás alapjegy.'),
            ('Cédrusfa kivonat', 3, 55, 'Száraz, nemes fás karakter.'),
            ('Pacsuli esszencia', 3, 70, 'Földes, mély, keleties alapjegy.'),
            ('Tömjén gyanta', 3, 85, 'Balzsamos, misztikus füstös jegy.'),
            ('Ceyloni fahéj olaj', 4, 50, 'Meleg, édes-fűszeres karakter.'),
            ('Szegfűszeg esszencia', 4, 45, 'Erőteljes, fűszeres melegség.'),
            ('Fekete bors kivonat', 4, 60, 'Csípős, élénkítő fűszerjegy.'),
            ('Kardamom olaj', 4, 90, 'Friss, aromás, enyhén citrusos fűszer.'),
            ('Természetes vanília kivonat', 5, 110, 'Krémes, édes, megnyugtató alapjegy.'),
            ('Karamell aroma', 5, 40, 'Édes, pörkölt cukros gourmand jegy.'),
            ('Tonkabab kivonat', 5, 105, 'Vaníliás, mandulás, meleg tónus.'),
            ('Növényi pézsma', 6, 80, 'Érzéki, hosszan tartó rögzítő alapanyag.'),
            ('Ámbra kivonat', 6, 130, 'Meleg, sós-édes, mély fixáló.'),
            ('Benzoin gyanta', 6, 65, 'Vaníliás-balzsamos rögzítő gyanta.');");
    }

} catch (PDOException $e) {
    die("<h2 style='color: red;'>Adatbázis kapcsolódási hiba:</h2> " . htmlspecialchars($e->getMessage()));
}