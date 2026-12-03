-- Columns/tables the PHP admin and the device already use but that were
-- missing from the thesis SQL export.
ALTER TABLE `tb_guru`
  ADD COLUMN `role` ENUM('admin','user') NOT NULL DEFAULT 'user';

ALTER TABLE `tb_soal`
  ADD COLUMN `status_led` ENUM('on','off') NOT NULL DEFAULT 'on';

CREATE TABLE `tb_kelas` (
  `id_kelas` int(11) NOT NULL AUTO_INCREMENT,
  `nama_kelas` varchar(20) NOT NULL,
  PRIMARY KEY (`id_kelas`),
  UNIQUE KEY `uq_nama_kelas` (`nama_kelas`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
