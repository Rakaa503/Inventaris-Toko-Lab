INSERT INTO categories (name, description)
SELECT 'Alat ukur', 'Alat untuk mengukur besaran dan parameter praktikum.'
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE name = 'Alat ukur');

INSERT INTO categories (name, description)
SELECT 'Alat gelas', 'Gelas laboratorium untuk menakar, mencampur, dan menyimpan sampel.'
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE name = 'Alat gelas');

INSERT INTO categories (name, description)
SELECT 'Alat optik', 'Mikroskop, kaca pembesar, dan perangkat pengamatan optik.'
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE name = 'Alat optik');

INSERT INTO categories (name, description)
SELECT 'Alat listrik dan elektronik', 'Perangkat listrik dan elektronik untuk praktikum laboratorium.'
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE name = 'Alat listrik dan elektronik');

INSERT INTO categories (name, description)
SELECT 'Bahan kimia dan reagen', 'Bahan kimia, larutan, dan reagen untuk kegiatan laboratorium.'
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE name = 'Bahan kimia dan reagen');

INSERT INTO categories (name, description)
SELECT 'Bahan habis pakai', 'Barang sekali pakai seperti pipet, tip, kertas saring, dan sarung tangan.'
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE name = 'Bahan habis pakai');

INSERT INTO categories (name, description)
SELECT 'Keselamatan laboratorium', 'Perlengkapan keselamatan dan penanganan keadaan darurat laboratorium.'
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE name = 'Keselamatan laboratorium');

INSERT INTO categories (name, description)
SELECT 'Peralatan preparasi', 'Peralatan untuk menyiapkan, memproses, dan menangani sampel.'
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE name = 'Peralatan preparasi');
