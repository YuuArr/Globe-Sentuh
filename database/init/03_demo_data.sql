-- Fictional demo data. No real students, teachers or card IDs.
-- Admin login: admin / demo123   (teacher login: guru / demo123)

INSERT INTO `tb_guru` (`id_guru`, `nama_guru`, `username`, `password`, `role`) VALUES
(1, 'Admin Demo', 'admin', '$2y$10$0Ywwxl.4bvCUAEbYRPUz8.J9Qb/66ow7VZQ3NUBOfG5tR9oDpsmry', 'admin'),
(2, 'Guru Demo', 'guru', '$2y$10$hOQ0IrZ3qmQtccI53T163.BflJt8yQuqeov7Q5gHeXjhN68fXuQeC', 'user');

INSERT INTO `tb_kelas` (`nama_kelas`) VALUES ('6A'), ('6B');

INSERT INTO `tb_siswa` (`rfid_tag`, `nis`, `nama_siswa`, `kelas`) VALUES
('100000000001', 'D0001', 'Siswa Demo Satu', '6A'),
('100000000002', 'D0002', 'Siswa Demo Dua', '6A'),
('100000000003', 'D0003', 'Siswa Demo Tiga', '6A'),
('100000000004', 'D0004', 'Siswa Demo Empat', '6B'),
('100000000005', 'D0005', 'Siswa Demo Lima', '6B'),
('100000000006', 'D0006', 'Siswa Demo Enam', '6B');

INSERT INTO `tb_scan_rfid` (`id`, `rfid_tag`, `status`) VALUES (1, '', 'idle');

INSERT INTO `tb_log_belajar` (`rfid_tag`, `id_benua`, `waktu_akses`) VALUES
('100000000001', 1, NOW() - INTERVAL 3 DAY),
('100000000001', 2, NOW() - INTERVAL 3 DAY),
('100000000002', 4, NOW() - INTERVAL 2 DAY),
('100000000004', 3, NOW() - INTERVAL 1 DAY);

INSERT INTO `tb_riwayat_soal` (`id_riwayat`, `rfid_tag`, `skor_total`, `waktu_selesai`) VALUES
(1, '100000000001', 80, NOW() - INTERVAL 3 DAY),
(2, '100000000002', 60, NOW() - INTERVAL 2 DAY),
(3, '100000000004', 90, NOW() - INTERVAL 1 DAY);

INSERT INTO `tb_detail_soal` (`id_riwayat`, `id_soal`, `jumlah_salah`, `status_akhir`, `poin_didapat`)
SELECT r.id_riwayat, s.id_soal,
       IF(MOD(s.id_soal + r.id_riwayat, 4) = 0, 3, MOD(s.id_soal, 2)),
       IF(MOD(s.id_soal + r.id_riwayat, 4) = 0, 'salah_3_kali', 'benar'),
       IF(MOD(s.id_soal + r.id_riwayat, 4) = 0, 0, 10)
FROM tb_riwayat_soal r
JOIN (SELECT id_soal FROM tb_soal ORDER BY id_soal LIMIT 10) s;
