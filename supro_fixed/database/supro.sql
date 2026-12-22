SET NAMES utf8mb4;
CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, no_matrik VARCHAR(30) NOT NULL UNIQUE, name VARCHAR(150) NOT NULL, email VARCHAR(150) NOT NULL UNIQUE, password VARCHAR(255) NOT NULL
);
CREATE TABLE admins (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(150) NOT NULL UNIQUE, password VARCHAR(255) NOT NULL
);
CREATE TABLE profile_acc_info (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NOT NULL, nama_peserta VARCHAR(150), no_telefon VARCHAR(30), fakulti VARCHAR(150), course_code VARCHAR(20), semester VARCHAR(20), jantina VARCHAR(20), FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
CREATE TABLE acara_sukan (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, nama_acara VARCHAR(100) NOT NULL, kategori VARCHAR(20) NOT NULL, status VARCHAR(10) NOT NULL DEFAULT 'Buka', kuota_peserta INT NOT NULL DEFAULT 0
);
CREATE TABLE pilih_sukan (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NOT NULL, acara_sukan_id INT UNSIGNED NOT NULL, status_penyertaan VARCHAR(20) DEFAULT 'Berdaftar', tarikh_daftar TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE, FOREIGN KEY (acara_sukan_id) REFERENCES acara_sukan(id) ON DELETE CASCADE
);
CREATE TABLE pengumuman (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, admin_id INT UNSIGNED, tajuk VARCHAR(255) NOT NULL, kandungan TEXT NOT NULL, tarikh_siar TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE SET NULL
);
CREATE TABLE jadual_perlawanan (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, acara_sukan_id INT UNSIGNED, pasukan_a VARCHAR(100), pasukan_b VARCHAR(100), tarikh DATE, masa TIME, lokasi VARCHAR(150), peringkat VARCHAR(50), FOREIGN KEY (acara_sukan_id) REFERENCES acara_sukan(id) ON DELETE SET NULL
);
CREATE TABLE keputusan_perlawanan (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, jadual_perlawanan_id INT UNSIGNED, skor_a INT, skor_b INT, pemenang VARCHAR(100), catatan TEXT, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
CREATE TABLE admin_sukan_setup (
  sport_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, sport_name VARCHAR(100), category VARCHAR(20), player_limit INT, registration_open TINYINT DEFAULT 1
);
CREATE TABLE admin_program_setup (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, program_code VARCHAR(20), program_name VARCHAR(150), contingent_manager VARCHAR(150), is_active TINYINT DEFAULT 1
);
INSERT INTO acara_sukan (nama_acara,kategori,kuota_peserta) VALUES ('Badminton Perseorangan','Lelaki',1),('Badminton Perseorangan','Perempuan',1),('MLBB','Terbuka',5),('PUBG','Terbuka',4),('Bola Baling','Lelaki',7),('Bola Baling','Perempuan',7),('Futsal','Lelaki',5),('Futsal','Perempuan',5);
INSERT INTO admins (name,password) VALUES ('admin','$2y$10$IG2dmneBdLAwQf3Xdp7bnenWrSUAR2GFYIfZW4gqbhkqnnA4DaZFC');
