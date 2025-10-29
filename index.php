<?php
session_start();
date_default_timezone_set('Asia/Jakarta');

// Data Produk
$produk = [
    ["kode" => "A001", "nama" => "Indomie Goreng", "harga" => 3500, "stok" => 100],
    ["kode" => "A002", "nama" => "Teh Botol Sosro", "harga" => 4000, "stok" => 50],
    ["kode" => "A003", "nama" => "Susu Ultra Milk", "harga" => 12000, "stok" => 30],
    ["kode" => "A004", "nama" => "Roti Tawar Sari Roti", "harga" => 15000, "stok" => 20],
    ["kode" => "A005", "nama" => "Minyak Goreng Bimoli 1L", "harga" => 18000, "stok" => 15]
];

// ================== Fungsi ==================

// Cari produk berdasarkan kode
function cariProduk($array_produk, $kode) {
    foreach ($array_produk as $p) {
        if ($p['kode'] == $kode) return $p;
    }
    return null;
}

// Hitung subtotal
function hitungSubtotal($harga, $jumlah) { 
    return $harga * $jumlah; 
}

// Hitung diskon
function hitungDiskon($total) {
    if ($total >= 100000) return $total * 0.10;
    elseif ($total >= 50000) return $total * 0.05;
    else return 0;
}

// Hitung pajak
function hitungPajak($total, $persen = 11) { 
    return $total * ($persen / 100); 
}

// Kurangi stok (pass by reference)
function kurangiStok(&$produk, $kode, $jumlah) {
    foreach ($produk as &$p) {
        if ($p['kode'] == $kode) {
            $p['stok'] -= $jumlah;
            if ($p['stok'] < 0) $p['stok'] = 0;
            break;
        }
    }
}

// Format angka ke Rupiah
function formatRupiah($angka) { 
    return "Rp " . number_format($angka, 0, ',', '.'); 
}

// Buat struk belanja
function buatStrukBelanja($transaksi, &$produk) {
    $output = ""; 
    $total = 0;

    foreach ($transaksi as $item) {
        $data = cariProduk($produk, $item['kode']);
        if ($data) {
            $subtotal = hitungSubtotal($data['harga'], $item['jumlah']);
            $total += $subtotal;

            // Kurangi stok
            kurangiStok($produk, $item['kode'], $item['jumlah']);

            $output .= "
            <div class='produk'>
                <b>{$data['nama']}</b><br>
                " . formatRupiah($data['harga']) . " x {$item['jumlah']} = <b>" . formatRupiah($subtotal) . "</b>
            </div>";
        }
    }

    $diskon = hitungDiskon($total);
    $setelahDiskon = $total - $diskon;
    $pajak = hitungPajak($setelahDiskon);
    $totalBayar = $setelahDiskon + $pajak;

    $output .= "
        <hr>
        <p>Subtotal: <b>" . formatRupiah($total) . "</b></p>
        <p>Diskon: <b>" . formatRupiah($diskon) . "</b></p>
        <p>Subtotal stl. diskon: <b>" . formatRupiah($setelahDiskon) . "</b></p>
        <p>PPN (11%): <b>" . formatRupiah($pajak) . "</b></p>
        <hr>
        <h3 style='color:green'>TOTAL BAYAR: " . formatRupiah($totalBayar) . "</h3>
        <hr>
        <h4>Status Stok Setelah Transaksi:</h4>";

    foreach ($produk as $p) {
        $output .= "<p>- {$p['nama']}: {$p['stok']} pcs</p>";
    }

    return $output;
}

// ================== Proses Transaksi ==================
if (!isset($_SESSION['transaksi'])) $_SESSION['transaksi'] = [];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['reset'])) {
        $_SESSION['transaksi'] = [];
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    } elseif (isset($_POST['kode'])) {
        $kode = $_POST['kode'];
        $jumlah = (int)$_POST['jumlah'];
        if ($jumlah > 0) {
            $found = false;
            foreach ($_SESSION['transaksi'] as &$item) {
                if ($item['kode'] == $kode) {
                    $item['jumlah'] += $jumlah;
                    $found = true;
                    break;
                }
            }
            if (!$found) $_SESSION['transaksi'][] = ["kode" => $kode, "jumlah" => $jumlah];
        }
    }
}

$transaksi = $_SESSION['transaksi'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kasir Minimarket Sejahtera</title>
    <style>
        body { font-family: 'Times New Roman', serif; background: linear-gradient(180deg, #eaf3ff, #f9fcff); margin:0; padding:0;}
        .container { background:white; max-width:750px; margin:30px auto; border-radius:15px; box-shadow:0 4px 15px rgba(0,0,0,0.1); padding:30px; }
        h2 { text-align:center; color:#1d4ed8; }
        select, input[type="number"], button { width:100%; padding:10px; margin:6px 0; border-radius:8px; border:1px solid #ccc; font-family:'Times New Roman', serif; }
        button { background-color:#1d4ed8; color:white; border:none; cursor:pointer; font-weight:bold; }
        button:hover { background-color:#2563eb; }
        .reset { background-color:#dc2626; }
        .reset:hover { background-color:#b91c1c; }
        hr { border:1px solid #2563eb; margin:15px 0; }
        .produk { background:#f1f5ff; border-left:5px solid #2563eb; padding:10px; margin-bottom:8px; border-radius:6px; }
        .struk { margin-top:25px; }
    </style>
</head>
<body>
<div class="container">
    <h2>🛒 Kasir Minimarket Sejahtera</h2>
    <hr>

    <form method="post">
        <label>Pilih Barang:</label>
        <select name="kode" required>
            <option value="">-- Pilih Barang --</option>
            <?php foreach ($produk as $p): ?>
                <option value="<?= $p['kode'] ?>"><?= $p['nama'] ?> (<?= formatRupiah($p['harga']) ?> | stok <?= $p['stok'] ?>)</option>
            <?php endforeach; ?>
        </select>
        <label>Jumlah:</label>
        <input type="number" name="jumlah" min="1" required>
        <button type="submit">Tambah ke Keranjang</button>
    </form>

    <form method="post" style="margin-top:10px;">
        <button type="submit" name="reset" class="reset">Reset Transaksi</button>
    </form>

    <?php if (!empty($transaksi)): ?>
        <div class="struk">
            <h3>MINIMARKET SEJAHTERA</h3>
            <p><b>Tanggal:</b> <?= date("d F Y, H:i") ?></p>
            <?= buatStrukBelanja($transaksi, $produk) ?>
            <hr>
            <p style="text-align:center;">Terima kasih atas kunjungan Anda 💙</p>
        </div>
    <?php endif; ?>
</div>
</body>
</html>
