<?php
session_start();
$koneksi = mysqli_connect("localhost", "root", "", "perpustakaan");

// --- LOGIKA SISWA ---
if (isset($_POST['simpan_siswa'])) {
    mysqli_query($koneksi, "INSERT INTO anggota (nama_anggota, kelas) VALUES ('" . $_POST['nama_anggota'] . "', '" . $_POST['kelas'] . "')");
    header("Location: index.php");
}
if (isset($_POST['update_siswa'])) {
    mysqli_query($koneksi, "UPDATE anggota SET nama_anggota='" . $_POST['nama_anggota'] . "', kelas='" . $_POST['kelas'] . "' WHERE id_anggota='" . $_POST['id_anggota'] . "'");
    header("Location: index.php");
}
if (isset($_GET['hapus_siswa'])) {
    mysqli_query($koneksi, "DELETE FROM anggota WHERE id_anggota = '" . $_GET['hapus_siswa'] . "'");
    header("Location: index.php");
}

// --- LOGIKA BUKU ---
if (isset($_POST['simpan_buku'])) {
    mysqli_query($koneksi, "INSERT INTO buku (judul_buku, penulis, stok) VALUES ('" . $_POST['judul_buku'] . "', '" . $_POST['penulis'] . "', '" . $_POST['stok'] . "')");
    header("Location: index.php");
}
if (isset($_POST['update_buku'])) {
    mysqli_query($koneksi, "UPDATE buku SET judul_buku='" . $_POST['judul_buku'] . "', penulis='" . $_POST['penulis'] . "', stok='" . $_POST['stok'] . "' WHERE id_buku='" . $_POST['id_buku'] . "'");
    header("Location: index.php");
}
if (isset($_GET['hapus_buku'])) {
    $id_buku = $_GET['hapus_buku'];
    // Cek apakah buku masih dipinjam
    $cek_pinjam = mysqli_query($koneksi, "SELECT id_pinjam FROM peminjaman WHERE id_buku = '$id_buku' AND status = 'Dipinjam'");
    if (mysqli_num_rows($cek_pinjam) > 0) {
        $_SESSION['error'] = "Buku tidak bisa dihapus! Masih ada peminjaman aktif untuk buku ini.";
    } else {
        mysqli_query($koneksi, "DELETE FROM buku WHERE id_buku = '$id_buku'");
        $_SESSION['success'] = "Buku berhasil dihapus!";
    }
    header("Location: index.php");
}

// --- LOGIKA PEMINJAMAN ---
if (isset($_POST['pinjam'])) {
    $id_agt = $_POST['id_anggota'];
    $id_bku = $_POST['id_buku'];
    if (!empty($id_agt) && !empty($id_bku)) {
        mysqli_query($koneksi, "INSERT INTO peminjaman (id_anggota, id_buku, tgl_pinjam, status) VALUES ('$id_agt', '$id_bku', CURDATE(), 'Dipinjam')");
        mysqli_query($koneksi, "UPDATE buku SET stok = stok - 1 WHERE id_buku = '$id_bku'");
    }
    header("Location: index.php");
}
if (isset($_GET['kembali'])) {
    $id_p = $_GET['kembali'];
    $data_p = mysqli_fetch_array(mysqli_query($koneksi, "SELECT id_buku FROM peminjaman WHERE id_pinjam = '$id_p'"));
    mysqli_query($koneksi, "UPDATE peminjaman SET status = 'Dikembalikan', tgl_kembali = CURDATE() WHERE id_pinjam = '$id_p'");
    mysqli_query($koneksi, "UPDATE buku SET stok = stok + 1 WHERE id_buku = '" . $data_p['id_buku'] . "'");
    header("Location: index.php");
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>SIP PERPUSTAKAAN</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

    <div class="dashboard-container">
        <header>
            <h1>SIP PERPUSTAKAAN</h1>
            <p>Manajemen Digital Terpadu</p>
        </header>

        <div class="menu-grid">
            <div class="card bg-cyan" onclick="bukaModal('modalSiswa')">
                <h3>+ Siswa</h3>
                <p>Registrasi</p>
            </div>
            <div class="card bg-green" onclick="bukaModal('modalBuku')">
                <h3>+ Buku</h3>
                <p>Koleksi Baru</p>
            </div>
            <div class="card bg-blue" onclick="bukaModal('modalPinjam')">
                <h3>+ Pinjam</h3>
                <p>Transaksi</p>
            </div>
        </div>

        <h2 class="section-title">Koleksi Buku</h2>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th class="col-main">Judul Buku</th>
                        <th>Penulis</th>
                        <th>Stok</th>
                        <th class="col-action">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $bku = mysqli_query($koneksi, "SELECT * FROM buku");
                    while ($b = mysqli_fetch_array($bku)): ?>
                        <tr>
                            <td><strong><?= $b['judul_buku'] ?></strong></td>
                            <td><?= $b['penulis'] ?></td>
                            <td><span class="badge-stok"><?= $b['stok'] ?></span></td>
                            <td class="col-action"><button class="btn-mini bg-orange" onclick="bukaEditBuku('<?= $b['id_buku'] ?>', '<?= $b['judul_buku'] ?>', '<?= $b['penulis'] ?>', '<?= $b['stok'] ?>')">Edit</button> <a href="?hapus_buku=<?= $b['id_buku'] ?>" class="btn-mini-link bg-red">Hapus</a></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <h2 class="section-title">Riwayat Peminjaman</h2>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th class="col-main">Siswa & Buku</th>
                        <th class="col-date">Pinjam</th>
                        <th class="col-date">Kembali</th>
                        <th class="col-status">Status</th>
                        <th class="col-action">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $sql = "SELECT peminjaman.*, anggota.nama_anggota, buku.judul_buku FROM peminjaman 
                        JOIN anggota ON peminjaman.id_anggota = anggota.id_anggota 
                        JOIN buku ON peminjaman.id_buku = buku.id_buku ORDER BY id_pinjam DESC";
                    $trans = mysqli_query($koneksi, $sql);
                    while ($t = mysqli_fetch_array($trans)): ?>
                        <tr>
                            <td><strong><?= $t['nama_anggota'] ?></strong><br><small><?= $t['judul_buku'] ?></small></td>
                            <td><?= date('d/m/Y', strtotime($t['tgl_pinjam'])) ?></td>
                            <td><?= ($t['tgl_kembali'] && $t['tgl_kembali'] != '0000-00-00') ? date('d/m/Y', strtotime($t['tgl_kembali'])) : '-' ?></td>
                            <td><span class="status-badge <?= strtolower($t['status']) ?>"><?= $t['status'] ?></span></td>
                            <td class="col-action"><?php if ($t['status'] == 'Dipinjam'): ?><a href="?kembali=<?= $t['id_pinjam'] ?>" class="btn-mini-link bg-blue-btn">Kembali</a><?php else: ?><small>Selesai</small><?php endif; ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <h2 class="section-title">Data Siswa / Anggota</h2>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th class="col-main">Nama Siswa</th>
                        <th>Kelas</th>
                        <th>Jabatan</th>
                        <th class="col-action">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $agt = mysqli_query($koneksi, "SELECT * FROM anggota");
                    while ($al = mysqli_fetch_array($agt)): ?>
                        <tr>
                            <td><strong><?= $al['nama_anggota'] ?></strong></td>
                            <td><?= $al['kelas'] ?></td>
                            <td>Siswa</td>
                            <td class="col-action"><button class="btn-mini bg-orange" onclick="bukaEditSiswa('<?= $al['id_anggota'] ?>', '<?= $al['nama_anggota'] ?>', '<?= $al['kelas'] ?>')">Edit</button> <a href="?hapus_siswa=<?= $al['id_anggota'] ?>" class="btn-mini-link bg-red">Hapus</a></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <div id="modalBuku" class="modal">
            <div class="modal-content-premium animate-pop">
                <span class="close" onclick="tutupModal('modalBuku')">&times;</span>
                <div class="modal-inner">
                    <div style="font-size:30px;">📚</div>
                    <h2>Tambah Koleksi</h2>
                    <form action="" method="POST">
                        <input type="text" name="judul_buku" placeholder="Judul Buku" required>
                        <input type="text" name="penulis" placeholder="Penulis" required>
                        <input type="number" name="stok" placeholder="Stok" required>
                        <button type="submit" name="simpan_buku" class="btn-full bg-green">TAMBAH BUKU</button>
                    </form>
                </div>
            </div>
        </div>

        <div id="modalPinjam" class="modal">
            <div class="modal-content-premium animate-pop">
                <span class="close" onclick="tutupModal('modalPinjam')">&times;</span>
                <div class="modal-inner">
                    <div style="font-size:30px;">📖</div>
                    <h2>Proses Pinjam</h2>
                    <form action="" method="POST">
                        <select name="id_anggota" required>
                            <option value="">Pilih Siswa</option>
                            <?php $s = mysqli_query($koneksi, "SELECT * FROM anggota");
                            while ($sw = mysqli_fetch_array($s)) echo "<option value='$sw[id_anggota]'>$sw[nama_anggota]</option>"; ?>
                        </select>
                        <select name="id_buku" required>
                            <option value="">Pilih Buku</option>
                            <?php $b = mysqli_query($koneksi, "SELECT * FROM buku WHERE stok > 0");
                            while ($bk = mysqli_fetch_array($b)) echo "<option value='$bk[id_buku]'>$bk[judul_buku]</option>"; ?>
                        </select>
                        <button type="submit" name="pinjam" class="btn-full bg-blue">KONFIRMASI PINJAM</button>
                    </form>
                </div>
            </div>
        </div>

        <div id="modalEditBuku" class="modal">
            <div class="modal-content-premium animate-pop">
                <span class="close" onclick="tutupModal('modalEditBuku')">&times;</span>
                <div class="modal-inner">
                    <h2>Edit Data Buku</h2>
                    <form action="" method="POST">
                        <input type="hidden" id="edit-id-buku" name="id_buku">
                        <input type="text" id="edit-judul-buku" name="judul_buku" required>
                        <input type="text" id="edit-penulis-buku" name="penulis" required>
                        <input type="number" id="edit-stok-buku" name="stok" required>
                        <button type="submit" name="update_buku" class="btn-full bg-orange">SIMPAN PERUBAHAN</button>
                    </form>
                </div>
            </div>
        </div>

        <div id="modalEditSiswa" class="modal">
            <div class="modal-content-premium animate-pop">
                <span class="close" onclick="tutupModal('modalEditSiswa')">&times;</span>
                <div class="modal-inner">
                    <h2>Edit Data Siswa</h2>
                    <form action="" method="POST">
                        <input type="hidden" id="edit-id-siswa" name="id_anggota">
                        <input type="text" id="edit-nama-siswa" name="nama_anggota" required>
                        <input type="text" id="edit-kelas-siswa" name="kelas" required>
                        <button type="submit" name="update_siswa" class="btn-full bg-orange">SIMPAN PERUBAHAN</button>
                    </form>
                </div>
            </div>
        </div>

        <div id="modalSiswa" class="modal">
            <div class="modal-content-premium animate-pop">
                <span class="close" onclick="tutupModal('modalSiswa')">&times;</span>
                <div class="modal-inner">
                    <div style="font-size:30px;">👤</div>
                    <h2>Siswa Baru</h2>
                    <form action="" method="POST">
                        <input type="text" name="nama_anggota" placeholder="Nama" required>
                        <input type="text" name="kelas" placeholder="Kelas" required>
                        <button type="submit" name="simpan_siswa" class="btn-full bg-cyan">DAFTARKAN</button>
                    </form>
                </div>
            </div>
        </div>
    </div>



    <script>
        function bukaModal(id) {
            var m = document.getElementById(id);
            if (m) m.style.display = "block";
        }

        function tutupModal(id) {
            document.getElementById(id).style.display = "none";
        }

        function bukaEditBuku(id, judul, penulis, stok) {
            bukaModal('modalEditBuku');
            document.getElementById('edit-id-buku').value = id;
            document.getElementById('edit-judul-buku').value = judul;
            document.getElementById('edit-penulis-buku').value = penulis;
            document.getElementById('edit-stok-buku').value = stok;
        }

        function bukaEditSiswa(id, nama, kelas) {
            bukaModal('modalEditSiswa');
            document.getElementById('edit-id-siswa').value = id;
            document.getElementById('edit-nama-siswa').value = nama;
            document.getElementById('edit-kelas-siswa').value = kelas;
        }

        <?php if (isset($_SESSION['error'])): ?>
            alert('⚠️ Error: <?= addslashes($_SESSION['error']) ?>');
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['success'])): ?>
            alert('✓ Sukses: <?= addslashes($_SESSION['success']) ?>');
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        window.onclick = function(e) {
            if (e.target.className === 'modal') e.target.style.display = "none";
        }
    </script>
</body>

</html>