CREATE DATABASE IF NOT EXISTS evoting_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE evoting_db;

CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL,
    password VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS candidates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nomor_urut INT NOT NULL,
    nama VARCHAR(100) NOT NULL,
    kelas VARCHAR(30) NOT NULL,
    foto VARCHAR(255) NOT NULL DEFAULT '',
    visi TEXT NOT NULL,
    misi TEXT NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS voters (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    kelas VARCHAR(30) NOT NULL,
    token VARCHAR(50) NOT NULL UNIQUE,
    rfid_uid VARCHAR(100) UNIQUE NULL,
    status_memilih TINYINT NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS votes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    voter_id INT NOT NULL UNIQUE,
    candidate_id INT NOT NULL,
    created_at DATETIME NOT NULL,
    CONSTRAINT fk_votes_voter
        FOREIGN KEY (voter_id) REFERENCES voters (id),
    CONSTRAINT fk_votes_candidate
        FOREIGN KEY (candidate_id) REFERENCES candidates (id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    status_pemilihan ENUM('dibuka', 'ditutup') NOT NULL DEFAULT 'dibuka'
) ENGINE=InnoDB;

-- Hash dibuat dengan password_hash('admin123', PASSWORD_DEFAULT) di PHP.
INSERT INTO admins (username, password)
SELECT 'admin', '$2y$10$2RPi9uvfJKXIgzdWQBMheu12p3y1OlcOtEkW9o5J5TPYU13NS10LS'
WHERE NOT EXISTS (
    SELECT 1 FROM admins WHERE username = 'admin'
);

INSERT INTO candidates (id, nomor_urut, nama, kelas, foto, visi, misi)
VALUES
    (1, 1, 'Alya Putri', 'XI-A', '', 'Mewujudkan organisasi siswa yang aktif dan inklusif.', 'Mendengar aspirasi siswa; mengadakan kegiatan kreatif; meningkatkan kepedulian lingkungan.'),
    (2, 2, 'Bima Pratama', 'XI-B', '', 'Membangun lingkungan sekolah yang disiplin, ramah, dan berprestasi.', 'Mendorong kegiatan akademik dan olahraga; memperkuat kedisiplinan; membuka ruang aspirasi.'),
    (3, 3, 'Citra Lestari', 'XI-C', '', 'Menjadikan organisasi siswa sebagai wadah kolaborasi dan kreativitas.', 'Mengadakan program seni dan budaya; mendukung kolaborasi antarkelas; menjalankan kegiatan sosial.')
ON DUPLICATE KEY UPDATE
    nomor_urut = VALUES(nomor_urut),
    nama = VALUES(nama),
    kelas = VALUES(kelas),
    foto = VALUES(foto),
    visi = VALUES(visi),
    misi = VALUES(misi);

INSERT INTO voters (id, nama, kelas, token, rfid_uid, status_memilih)
VALUES
    (1, 'Pemilih Satu', 'XI-A', 'EV001A', 'A1B2C3D4', 0),
    (2, 'Pemilih Dua', 'XI-B', 'EV002B', 'B2C3D4E5', 0),
    (3, 'Pemilih Tiga', 'XI-C', 'EV003C', 'C3D4E5F6', 0)
ON DUPLICATE KEY UPDATE
    nama = VALUES(nama),
    kelas = VALUES(kelas),
    token = VALUES(token),
    rfid_uid = VALUES(rfid_uid),
    status_memilih = VALUES(status_memilih);

INSERT INTO settings (id, status_pemilihan)
VALUES (1, 'dibuka')
ON DUPLICATE KEY UPDATE
    status_pemilihan = VALUES(status_pemilihan);
