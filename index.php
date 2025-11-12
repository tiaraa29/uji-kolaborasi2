<?php
session_start();
include 'config.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Handle Delete for transaksi
if (isset($_GET['delete'])) {
    $no = intval($_GET['delete']);
    $conn->query("DELETE FROM transaksi WHERE no = $no");

    // Recalculate all balances after deletion
    recalculateBalances($conn);

    header("Location: index.php");
    exit;
}

// Handle Delete for total
if (isset($_GET['delete_total'])) {
    $id = intval($_GET['delete_total']);
    $conn->query("DELETE FROM total WHERE id = $id");
    header("Location: index.php?tab=total");
    exit;
}

// Handle Delete for rekap
if (isset($_GET['delete_rekap'])) {
    $id = intval($_GET['delete_rekap']);
    $conn->query("DELETE FROM rekap WHERE id = $id");
    header("Location: index.php?tab=rekap");
    exit;
}

// Function to recalculate all balances
function recalculateBalances($conn) {
    $result = $conn->query("SELECT no, pemasukan, pengeluaran FROM transaksi ORDER BY no ASC");
    $current_balance = 0;

    while ($row = $result->fetch_assoc()) {
        $current_balance += $row['pemasukan'] - $row['pengeluaran'];
        $conn->query("UPDATE transaksi SET saldo = $current_balance WHERE no = {$row['no']}");
    }
}

// Handle Add/Edit for transaksi
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['table_type']) && $_POST['table_type'] == 'transaksi') {
    $keterangan = $conn->real_escape_string($_POST['keterangan']);
    $pemasukan = floatval($_POST['pemasukan']);
    $pengeluaran = floatval($_POST['pengeluaran']);

    if (isset($_POST['no']) && !empty($_POST['no'])) {
        // Update
        $no = intval($_POST['no']);
        $sql = "UPDATE transaksi SET keterangan = '$keterangan', pemasukan = $pemasukan, pengeluaran = $pengeluaran WHERE no = $no";
    } else {
        // Insert
        $sql = "INSERT INTO transaksi (keterangan, pemasukan, pengeluaran, saldo) VALUES ('$keterangan', $pemasukan, $pengeluaran, 0)";
    }

    $conn->query($sql);

    // Recalculate all balances after any change
    recalculateBalances($conn);

    header("Location: index.php");
    exit;
}

// Handle Add/Edit for total
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['table_type']) && $_POST['table_type'] == 'total') {
    $nama = $conn->real_escape_string($_POST['nama']);
    $absen = $conn->real_escape_string($_POST['absen']);
    $tunggakan = floatval($_POST['tunggakan']);
    $keterangan = $conn->real_escape_string($_POST['keterangan']);

    if (isset($_POST['id']) && !empty($_POST['id'])) {
        // Update
        $id = intval($_POST['id']);
        $sql = "UPDATE total SET nama = '$nama', absen = '$absen', tunggakan = $tunggakan, keterangan = '$keterangan' WHERE id = $id";
    } else {
        // Insert
        $sql = "INSERT INTO total (nama, absen, tunggakan, keterangan) VALUES ('$nama', '$absen', $tunggakan, '$keterangan')";
    }

    $conn->query($sql);
    header("Location: index.php?tab=total");
    exit;
}

// Handle Add/Edit for rekap
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['table_type']) && $_POST['table_type'] == 'rekap') {
    $bulan = $conn->real_escape_string($_POST['bulan']);
    $total_pemasukan = floatval($_POST['total_pemasukan']);
    $total_pengeluaran = floatval($_POST['total_pengeluaran']);
    $saldo = $total_pemasukan - $total_pengeluaran;

    if (isset($_POST['id']) && !empty($_POST['id'])) {
        // Update
        $id = intval($_POST['id']);
        $sql = "UPDATE rekap SET bulan = '$bulan', total_pemasukan = $total_pemasukan, total_pengeluaran = $total_pengeluaran, saldo = $saldo WHERE id = $id";
    } else {
        // Insert
        $sql = "INSERT INTO rekap (bulan, total_pemasukan, total_pengeluaran, saldo) VALUES ('$bulan', $total_pemasukan, $total_pengeluaran, $saldo)";
    }

    $conn->query($sql);
    header("Location: index.php?tab=rekap");
    exit;
}

// Get current tab
$current_tab = isset($_GET['tab']) ? $_GET['tab'] : 'transaksi';

// Get data for edit transaksi
$edit_data = null;
if (isset($_GET['edit'])) {
    $no = intval($_GET['edit']);
    $result = $conn->query("SELECT * FROM transaksi WHERE no = $no");
    $edit_data = $result->fetch_assoc();
}

// Get data for edit total
$edit_total_data = null;
if (isset($_GET['edit_total'])) {
    $id = intval($_GET['edit_total']);
    $result = $conn->query("SELECT * FROM total WHERE id = $id");
    $edit_total_data = $result->fetch_assoc();
}

// Get data for edit rekap
$edit_rekap_data = null;
if (isset($_GET['edit_rekap'])) {
    $id = intval($_GET['edit_rekap']);
    $result = $conn->query("SELECT * FROM rekap WHERE id = $id");
    $edit_rekap_data = $result->fetch_assoc();
}

// Get all transactions
$sql = "SELECT * FROM transaksi ORDER BY no ASC";
$result = $conn->query($sql);

// Get all total data
$sql_total = "SELECT * FROM total ORDER BY id ASC";
$result_total = $conn->query($sql_total);

// Get all rekap data
$sql_rekap = "SELECT * FROM rekap ORDER BY id ASC";
$result_rekap = $conn->query($sql_rekap);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KasKita - Aplikasi Manajemen Kas</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <!-- User Info and Logout -->
        <div class="user-header">
            <div class="user-info">
                <span>Selamat datang, <strong><?php echo htmlspecialchars($_SESSION['nama_lengkap']); ?></strong></span>
                <span class="user-role">(<?php echo $_SESSION['role'] == 'admin' ? 'Administrator' : 'User'; ?>)</span>
            </div>
            <a href="logout.php" class="btn-logout" onclick="return confirm('Yakin ingin logout?')">🚪 Logout</a>
        </div>

        <h1>💰 KasKita - Manajemen Kas</h1>

        <!-- Navigation Tabs -->
        <div class="tabs">
            <a href="?tab=transaksi" class="tab <?php echo $current_tab == 'transaksi' ? 'active' : ''; ?>">📊 Transaksi Kas</a>
            <a href="?tab=total" class="tab <?php echo $current_tab == 'total' ? 'active' : ''; ?>">👥 Data Siswa/Kelas</a>
            <a href="?tab=rekap" class="tab <?php echo $current_tab == 'rekap' ? 'active' : ''; ?>">📈 Rekap Bulanan</a>
        </div>

        <?php if ($current_tab == 'transaksi'): ?>
            <!-- Form Input Transaksi -->
            <div class="form-container">
                <h2><?php echo $edit_data ? 'Edit Transaksi' : 'Tambah Transaksi Baru'; ?></h2>
                <form method="POST" action="">
                    <input type="hidden" name="table_type" value="transaksi">
                    <?php if ($edit_data): ?>
                        <input type="hidden" name="no" value="<?php echo $edit_data['no']; ?>">
                    <?php endif; ?>

                    <div class="form-group">
                        <label>Keterangan:</label>
                        <input type="text" name="keterangan" value="<?php echo $edit_data ? htmlspecialchars($edit_data['keterangan']) : ''; ?>" required>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Pemasukan (Rp):</label>
                            <input type="number" name="pemasukan" value="<?php echo $edit_data ? $edit_data['pemasukan'] : '0'; ?>" step="0.01" min="0">
                        </div>

                        <div class="form-group">
                            <label>Pengeluaran (Rp):</label>
                            <input type="number" name="pengeluaran" value="<?php echo $edit_data ? $edit_data['pengeluaran'] : '0'; ?>" step="0.01" min="0">
                        </div>
                    </div>



                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <?php echo $edit_data ? 'Update' : 'Simpan'; ?>
                        </button>
                        <?php if ($edit_data): ?>
                            <a href="index.php" class="btn btn-secondary">Batal</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- Tabel Data Transaksi -->
            <div class="table-container">
                <h2>Daftar Transaksi</h2>

                <?php
                // Hitung total
                $total_pemasukan = 0;
                $total_pengeluaran = 0;
                $saldo_akhir = 0;

                $result_sum = $conn->query("SELECT SUM(pemasukan) as total_pemasukan, SUM(pengeluaran) as total_pengeluaran FROM transaksi");
                if ($result_sum) {
                    $row_sum = $result_sum->fetch_assoc();
                    $total_pemasukan = $row_sum['total_pemasukan'];
                    $total_pengeluaran = $row_sum['total_pengeluaran'];
                    $saldo_akhir = $total_pemasukan - $total_pengeluaran;
                }
                ?>

                <div class="summary">
                    <div class="summary-item">
                        <span class="label">Total Pemasukan:</span>
                        <span class="value income">Rp <?php echo number_format($total_pemasukan, 0, ',', '.'); ?></span>
                    </div>
                    <div class="summary-item">
                        <span class="label">Total Pengeluaran:</span>
                        <span class="value expense">Rp <?php echo number_format($total_pengeluaran, 0, ',', '.'); ?></span>
                    </div>
                    <div class="summary-item">
                        <span class="label">Saldo Akhir:</span>
                        <span class="value balance">Rp <?php echo number_format($saldo_akhir, 0, ',', '.'); ?></span>
                    </div>
                </div>

                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Keterangan</th>
                            <th>Pemasukan</th>
                            <th>Pengeluaran</th>
                            <th>Saldo</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result && $result->num_rows > 0): ?>
                            <?php $counter = 1; ?>
                            <?php while($row = $result->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo $counter++; ?></td>
                                    <td><?php echo htmlspecialchars($row['keterangan']); ?></td>
                                    <td class="income">Rp <?php echo number_format($row['pemasukan'], 0, ',', '.'); ?></td>
                                    <td class="expense">Rp <?php echo number_format($row['pengeluaran'], 0, ',', '.'); ?></td>
                                    <td class="balance">Rp <?php echo number_format($row['saldo'], 0, ',', '.'); ?></td>
                                    <td class="actions">
                                        <a href="?tab=transaksi&edit=<?php echo $row['no']; ?>" class="btn-edit">Edit</a>
                                        <a href="?delete=<?php echo $row['no']; ?>" class="btn-delete" onclick="return confirm('Yakin ingin menghapus transaksi ini?')">Hapus</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" style="text-align: center;">Belum ada data transaksi</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        <?php elseif ($current_tab == 'total'): ?>
            <!-- Form Input Total -->
            <div class="form-container">
                <h2><?php echo $edit_total_data ? 'Edit Data Siswa' : 'Tambah Data Siswa Baru'; ?></h2>
                <form method="POST" action="">
                    <input type="hidden" name="table_type" value="total">
                    <?php if ($edit_total_data): ?>
                        <input type="hidden" name="id" value="<?php echo $edit_total_data['id']; ?>">
                    <?php endif; ?>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Nama:</label>
                            <input type="text" name="nama" value="<?php echo $edit_total_data ? htmlspecialchars($edit_total_data['nama']) : ''; ?>" required>
                        </div>

                        <div class="form-group">
                            <label>Absen:</label>
                            <input type="text" name="absen" value="<?php echo $edit_total_data ? htmlspecialchars($edit_total_data['absen']) : ''; ?>" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Tunggakan (Rp):</label>
                        <input type="number" name="tunggakan" value="<?php echo $edit_total_data ? $edit_total_data['tunggakan'] : '0'; ?>" step="0.01" min="0" required>
                    </div>

                    <div class="form-group">
                        <label>Keterangan:</label>
                        <textarea name="keterangan" rows="3"><?php echo $edit_total_data ? htmlspecialchars($edit_total_data['keterangan']) : ''; ?></textarea>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <?php echo $edit_total_data ? 'Update' : 'Simpan'; ?>
                        </button>
                        <?php if ($edit_total_data): ?>
                            <a href="index.php?tab=total" class="btn btn-secondary">Batal</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- Tabel Data Total -->
            <div class="table-container">
                <h2>Daftar Tunggakan Siswa</h2>

                <?php
                // Hitung total tunggakan
                $total_tunggakan = 0;
                $result_sum_total = $conn->query("SELECT SUM(tunggakan) as total_tunggakan FROM total");
                if ($result_sum_total) {
                    $row_sum_total = $result_sum_total->fetch_assoc();
                    $total_tunggakan = $row_sum_total['total_tunggakan'];
                }
                ?>

                <div class="summary">
                    <div class="summary-item">
                        <span class="label">Total Tunggakan:</span>
                        <span class="value expense">Rp <?php echo number_format($total_tunggakan, 0, ',', '.'); ?></span>
                    </div>
                    <div class="summary-item">
                        <span class="label">Jumlah Siswa:</span>
                        <span class="value"><?php echo $result_total ? $result_total->num_rows : 0; ?> orang</span>
                    </div>
                </div>

                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama</th>
                            <th>Absen</th>
                            <th>Tunggakan</th>
                            <th>Keterangan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result_total && $result_total->num_rows > 0): ?>
                            <?php $counter_total = 1; ?>
                            <?php while($row = $result_total->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo $counter_total++; ?></td>
                                    <td><?php echo htmlspecialchars($row['nama']); ?></td>
                                    <td><?php echo htmlspecialchars($row['absen']); ?></td>
                                    <td class="expense">Rp <?php echo number_format($row['tunggakan'], 0, ',', '.'); ?></td>
                                    <td><?php echo htmlspecialchars($row['keterangan']); ?></td>
                                    <td class="actions">
                                        <a href="?tab=total&edit_total=<?php echo $row['id']; ?>" class="btn-edit">Edit</a>
                                        <a href="?delete_total=<?php echo $row['id']; ?>" class="btn-delete" onclick="return confirm('Yakin ingin menghapus data siswa ini?')">Hapus</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" style="text-align: center;">Belum ada data siswa</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        <?php elseif ($current_tab == 'rekap'): ?>
            <!-- Form Input Rekap -->
            <div class="form-container">
                <h2><?php echo $edit_rekap_data ? 'Edit Rekap Bulanan' : 'Tambah Rekap Bulanan Baru'; ?></h2>
                <form method="POST" action="">
                    <input type="hidden" name="table_type" value="rekap">
                    <?php if ($edit_rekap_data): ?>
                        <input type="hidden" name="id" value="<?php echo $edit_rekap_data['id']; ?>">
                    <?php endif; ?>

                    <div class="form-group">
                        <label>Bulan:</label>
                        <input type="text" name="bulan" value="<?php echo $edit_rekap_data ? htmlspecialchars($edit_rekap_data['bulan']) : ''; ?>" placeholder="Contoh: Januari 2025" required>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Total Pemasukan (Rp):</label>
                            <input type="number" name="total_pemasukan" value="<?php echo $edit_rekap_data ? $edit_rekap_data['total_pemasukan'] : '0'; ?>" step="0.01" min="0" required>
                        </div>

                        <div class="form-group">
                            <label>Total Pengeluaran (Rp):</label>
                            <input type="number" name="total_pengeluaran" value="<?php echo $edit_rekap_data ? $edit_rekap_data['total_pengeluaran'] : '0'; ?>" step="0.01" min="0" required>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <?php echo $edit_rekap_data ? 'Update' : 'Simpan'; ?>
                        </button>
                        <?php if ($edit_rekap_data): ?>
                            <a href="index.php?tab=rekap" class="btn btn-secondary">Batal</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- Tabel Data Rekap -->
            <div class="table-container">
                <h2>Rekap Bulanan</h2>

                <?php
                // Hitung total keseluruhan
                $grand_total_pemasukan = 0;
                $grand_total_pengeluaran = 0;
                $grand_total_saldo = 0;

                $result_sum_rekap = $conn->query("SELECT SUM(total_pemasukan) as grand_pemasukan, SUM(total_pengeluaran) as grand_pengeluaran, SUM(saldo) as grand_saldo FROM rekap");
                if ($result_sum_rekap) {
                    $row_sum_rekap = $result_sum_rekap->fetch_assoc();
                    $grand_total_pemasukan = $row_sum_rekap['grand_pemasukan'];
                    $grand_total_pengeluaran = $row_sum_rekap['grand_pengeluaran'];
                    $grand_total_saldo = $row_sum_rekap['grand_saldo'];
                }
                ?>

                <div class="summary">
                    <div class="summary-item">
                        <span class="label">Total Pemasukan:</span>
                        <span class="value income">Rp <?php echo number_format($grand_total_pemasukan, 0, ',', '.'); ?></span>
                    </div>
                    <div class="summary-item">
                        <span class="label">Total Pengeluaran:</span>
                        <span class="value expense">Rp <?php echo number_format($grand_total_pengeluaran, 0, ',', '.'); ?></span>
                    </div>
                    <div class="summary-item">
                        <span class="label">Total Saldo:</span>
                        <span class="value balance">Rp <?php echo number_format($grand_total_saldo, 0, ',', '.'); ?></span>
                    </div>
                </div>

                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Bulan</th>
                            <th>Total Pemasukan</th>
                            <th>Total Pengeluaran</th>
                            <th>Saldo</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result_rekap && $result_rekap->num_rows > 0): ?>
                            <?php $counter_rekap = 1; ?>
                            <?php while($row = $result_rekap->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo $counter_rekap++; ?></td>
                                    <td><?php echo htmlspecialchars($row['bulan']); ?></td>
                                    <td class="income">Rp <?php echo number_format($row['total_pemasukan'], 0, ',', '.'); ?></td>
                                    <td class="expense">Rp <?php echo number_format($row['total_pengeluaran'], 0, ',', '.'); ?></td>
                                    <td class="balance">Rp <?php echo number_format($row['saldo'], 0, ',', '.'); ?></td>
                                    <td class="actions">
                                        <a href="?tab=rekap&edit_rekap=<?php echo $row['id']; ?>" class="btn-edit">Edit</a>
                                        <a href="?delete_rekap=<?php echo $row['id']; ?>" class="btn-delete" onclick="return confirm('Yakin ingin menghapus rekap ini?')">Hapus</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" style="text-align: center;">Belum ada data rekap</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
