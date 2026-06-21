<?php
include '../config/database.php';

$data = null;
$status = "";

if (isset($_POST['check'])) {

    $invoice_number = trim($_POST['invoice_number']);
    $email = trim($_POST['email']);

    $stmt = mysqli_prepare(
        $conn,
        "SELECT * FROM orders
         WHERE invoice_number=? AND email=?"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "ss",
        $invoice_number,
        $email
    );

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) > 0) {

        $data = mysqli_fetch_assoc($result);
        $status = strtolower(trim($data['status']));

    } else {

        echo "
        <script>
            alert('Nomor pesanan atau email tidak ditemukan');
        </script>
        ";

    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Cek Tiket</title>

<link rel="stylesheet" href="../assets/css/check_ticket.css">

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

</head>
<body>
<?php include '../includes/navbar.php'; ?>

<div class="container">

<?php if($data == null){ ?>

<div class="card">

    <div class="icon">
        <i class="fa-solid fa-ticket"></i>
    </div>

    <h1>Cek Status Tiket</h1>

    <p class="subtitle">
        Masukkan detail pesanan Anda untuk melihat status tiket elektronik.
    </p>

    <form method="POST">

        <label>Nomor Pesanan</label>

        <input
        type="text"
        name="invoice_number"
        placeholder="Contoh : TK-2025-001"
        required>

        <label>Alamat Email</label>

        <input
        type="email"
        name="email"
        placeholder="email@contoh.com"
        required>

        <button type="submit" name="check">
            Cari Tiket
        </button>

    </form>

</div>

<?php } else { ?>

<!-- PENDING -->
<?php if($status=="pending"){ ?>

<div class="card waiting">

    <div class="icon">
        <i class="fa-solid fa-wallet"></i>
    </div>

    <h1>Menunggu Pembayaran</h1>

    <p class="subtitle">
        Anda belum mengirim bukti pembayaran.
    </p>

    <div class="info">

        <div class="row">

            <div>
                <div class="title">ID PESANAN</div>
                <h2><?= $data['invoice_number']; ?></h2>
            </div>

            <div>
                <div class="title">STATUS</div>
                <h2>Pending</h2>
            </div>

        </div>

    </div>

    <div class="btn-group">

        <button
        class="download"
        onclick="window.location.href='confirm.php'">

            Konfirmasi Pembayaran

        </button>

    </div>

</div>

<?php } elseif($status=="waiting_approval" || $status=="waiting for approval"){ ?>

<!-- WAITING APPROVAL -->

<div class="card waiting">

    <div class="icon">
        <i class="fa-solid fa-clock"></i>
    </div>

    <h1>Pembayaran Sedang Diverifikasi</h1>

    <p class="subtitle">
        Kami sedang memverifikasi pembayaran Anda.
    </p>

    <div class="info">

        <div class="row">

            <div>
                <div class="title">ID PESANAN</div>
                <h2><?= $data['invoice_number']; ?></h2>
            </div>

            <div>
                <div class="title">METODE</div>
                <h2><?= $data['payment_method']; ?></h2>
            </div>

        </div>

        <div class="row">

            <div>
                <div class="title">TOTAL</div>
                <h2>Rp <?= number_format($data['grand_total']); ?></h2>
            </div>

            <div>
                <div class="title">STATUS</div>
                <h2>Menunggu Persetujuan</h2>
            </div>

        </div>

    </div>

    <div class="btn-group">

        <button class="download">
            Sedang Diproses...
        </button>

    </div>

</div>

<?php } elseif($status=="approved" || $status=="paid"){ ?>

<!-- APPROVED -->

<div class="card success">

    <div class="icon success-icon">
        <i class="fa-solid fa-circle-check"></i>
    </div>

    <h1>Pembayaran Berhasil</h1>

    <p class="subtitle">
        Selamat! Tiket Anda telah resmi dikonfirmasi.<br>
        Sampai jumpa di venue!
    </p>

    <div class="info">

        <div class="row">

            <div>

                <div class="title">
                    ID PESANAN
                </div>

                <div class="value">
                    <?= $data['invoice_number']; ?>
                </div>

            </div>

            <div>

                <div class="title">
                    STATUS
                </div>

                <h2 class="paid-text">
                    Approved
                </h2>

            </div>

        </div>

        <div class="row">

            <div>

                <div class="title">
                    METODE PEMBAYARAN
                </div>

                <h2>
                    <?= $data['payment_method']; ?>
                </h2>

            </div>

            <div>

                <div class="title">
                    TOTAL
                </div>

                <h2>
                    Rp <?= number_format($data['grand_total']); ?>
                </h2>

            </div>

        </div>

    </div>

    <div class="btn-group">

        <button class="download">

            <i class="fa-solid fa-download"></i>
            Unduh E-Tiket

        </button>

        <button class="detail">

            <i class="fa-solid fa-file-lines"></i>
            Lihat Detail Pesanan

        </button>

    </div>

</div>

<?php } elseif($status=="reject" || $status=="rejected"){ ?>

<!-- REJECTED -->

<div class="card rejected">

    <div class="icon reject-icon">
        <i class="fa-solid fa-circle-xmark"></i>
    </div>

    <h1>Pembayaran Ditolak</h1>

    <p class="subtitle">
        Bukti pembayaran Anda ditolak oleh admin.<br>
        Silakan lakukan konfirmasi ulang.
    </p>

    <div class="info">

        <div class="row">

            <div>

                <div class="title">
                    ID PESANAN
                </div>

                <div class="value">
                    <?= $data['invoice_number']; ?>
                </div>

            </div>

            <div>

                <div class="title">
                    STATUS
                </div>

                <h2 class="reject-text">
                    Rejected
                </h2>

            </div>

        </div>

    </div>

    <div class="btn-group">

        <button
        class="download"
        onclick="window.location.href='confirm.php'">

            Konfirmasi Ulang

        </button>

    </div>

</div>

<?php } elseif($status=="expired"){ ?>

<!-- EXPIRED -->

<div class="card rejected">

    <div class="icon reject-icon">
        <i class="fa-solid fa-clock"></i>
    </div>

    <h1>Pesanan Kedaluwarsa</h1>

    <p class="subtitle">
        Batas waktu pembayaran telah habis.
    </p>

    <div class="info">

        <div class="row">

            <div>
                <div class="title">ID PESANAN</div>
                <div class="value">
                    <?= $data['invoice_number']; ?>
                </div>
            </div>

            <div>
                <div class="title">STATUS</div>
                <h2 class="reject-text">
                    Expired
                </h2>
            </div>

        </div>

    </div>

</div>

<?php } else { ?>

<!-- STATUS TIDAK DIKENALI -->

<div class="card">

    <div class="icon">
        <i class="fa-solid fa-circle-info"></i>
    </div>

    <h1>Status Tidak Dikenali</h1>

    <p class="subtitle">
        Status pada database adalah :
        <b><?= $data['status']; ?></b>
    </p>

</div>

<?php } ?>

<?php } ?>

</div>
<?php include '../includes/footer.php'; ?>
</body>
</html>