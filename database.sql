CREATE DATABASE IF NOT EXISTS parfum_db CHARACTER SET utf8mb4 COLLATE utf8mb4_hungarian_ci;
USE parfum_db;

CREATE TABLE IF NOT EXISTS felhasznalok (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nev VARCHAR(100) NOT NULL,
    felhasznalonev VARCHAR(50) NOT NULL UNIQUE,
    jelszo VARCHAR(255) NOT NULL,
    szerepkor ENUM('admin', 'user') DEFAULT 'user',
    regisztracio_datuma TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS kategoriak (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nev VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS alapanyagok (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nev VARCHAR(100) NOT NULL,
    kategoria_id INT NOT NULL,
    ar_ml DECIMAL(10, 2) NOT NULL DEFAULT 50.00,
    leiras TEXT,
    CONSTRAINT fk_alapanyag_kategoria 
        FOREIGN KEY (kategoria_id) 
        REFERENCES kategoriak(id) 
        ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS parfumok (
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
) ENGINE=InnoDB;

-- Alapértelmezett fiókok (Jelszó mindkettőnél: titok123)
INSERT IGNORE INTO felhasznalok (nev, felhasznalonev, jelszo, szerepkor) VALUES 
('Főadminisztrátor', 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('Labor Felhasználó', 'user', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user');

INSERT IGNORE INTO kategoriak (id, nev) VALUES 
(1, 'Citrusos jegyek'),
(2, 'Virágos jegyek'),
(3, 'Fás jegyek'),
(4, 'Fűszeres jegyek'),
(5, 'Gourmand / Édes jegyek'),
(6, 'Pézsma és Fixálók');