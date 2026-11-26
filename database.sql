CREATE DATABASE IF NOT EXISTS AzureSpace
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE AzureSpace;

-- ------------------------------------------------------------
-- Tabel users: akun staf
-- ------------------------------------------------------------
CREATE TABLE users (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name        VARCHAR(100) NOT NULL,
  username    VARCHAR(50)  NOT NULL,
  password    VARCHAR(255) NOT NULL,
  role        ENUM('resepsionis','manager') NOT NULL,
  status      TINYINT(1)   NOT NULL DEFAULT 1,
  created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Tabel rooms: data ruangan dan tarif
-- ------------------------------------------------------------
CREATE TABLE rooms (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  room_name      VARCHAR(100) NOT NULL,
  capacity       INT UNSIGNED NOT NULL,
  rate_per_hour  DECIMAL(12,2) NOT NULL,
  status         TINYINT(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_rooms_name (room_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE reservations (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  room_id          INT UNSIGNED NOT NULL,
  user_id          INT UNSIGNED NOT NULL,
  customer_name    VARCHAR(100) NOT NULL,
  phone_number     VARCHAR(20)  NOT NULL,
  institution      VARCHAR(100) NULL,
  reservation_date DATE         NOT NULL,
  start_time       TIME         NOT NULL,
  end_time         TIME         NOT NULL,
  total            DECIMAL(12,2) NOT NULL,
  payment_status   ENUM('unpaid','paid') NOT NULL DEFAULT 'unpaid',
  status           ENUM('confirmed','completed','cancelled') NOT NULL DEFAULT 'confirmed',
  paid_at          DATETIME     NULL,
  paid_by          INT UNSIGNED NULL,
  created_at       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

  PRIMARY KEY (id),

  -- Indeks untuk mempercepat cek jadwal bentrok dan pencarian pemesan
  KEY idx_cek_bentrok   (room_id, reservation_date),
  KEY idx_cari_pemesan  (customer_name, phone_number),

  -- Relasi. RESTRICT = data induk tidak boleh dihapus selama masih dipakai reservasi
  CONSTRAINT fk_res_room    FOREIGN KEY (room_id)  REFERENCES rooms (id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_res_user    FOREIGN KEY (user_id)  REFERENCES users (id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_res_paid_by FOREIGN KEY (paid_by)  REFERENCES users (id) ON DELETE RESTRICT ON UPDATE CASCADE,

  CONSTRAINT chk_jam CHECK (end_time > start_time)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
