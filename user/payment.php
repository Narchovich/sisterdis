<?php
include '../config/database.php';

if (!isset($_GET['id'])) {
    die("Order tidak ditemukan");
}

$id = (int)$_GET['id'];

$query = mysqli_query(
    $conn,
    "SELECT o.*, e.event_name, e.banner, e.event_date, e.location
     FROM orders o
     JOIN events e ON o.event_id = e.id
     WHERE o.id = $id"
);

$order = mysqli_fetch_assoc($query);

if (!$order) {
    die("Data pesanan tidak ditemukan");
}

/*
|--------------------------------------------------------------------------
| CEK EXPIRED
|--------------------------------------------------------------------------
*/

if (
    $order['status'] == 'Pending'
    && strtotime($order['expired_at']) < time()
) {

    mysqli_query(
        $conn,
        "UPDATE orders
         SET status='Expired'
         WHERE id=".$order['id']
    );

    $order['status'] = 'Expired';
}

$expiredTimestamp =
    strtotime($order['expired_at']) * 1000;

/* =========================
   QR DUMMY OTOMATIS
========================= */

$qrisDummy =
    "TIKETKONSER|" .
    $order['invoice_number'] .
    "|" .
    $order['grand_total'];


/* ==================================================
   DUMMY PAYMENT (TIDAK DISIMPAN KE DATABASE)
================================================== */

$paymentMethod = strtoupper($order['payment_method']);

if ($paymentMethod == 'QRIS') {

    $paymentType = 'QRIS';

} else {

    $paymentType = 'BANK';

    $virtualAccount =
        rand(100,999)
        . rand(1000,9999)
        . rand(1000,9999);

    switch($paymentMethod){

        case 'BCA':
            $bankName = 'Bank BCA';
            break;

        case 'MANDIRI':
            $bankName = 'Bank Mandiri';
            break;

        case 'BRI':
            $bankName = 'Bank BRI';
            break;

        default:
            $bankName = $paymentMethod;
            break;

    }

}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

<title>Pembayaran Tiket</title>

<link rel="stylesheet" href="../assets/css/payment.css">

</head>
<body>
<?php include '../includes/navbar.php'; ?>
<div class="container">

    <div>

        <div class="card">

            <h2>Ringkasan Pesanan</h2>

            <br>

            <?php if($order['status']=='Pending'): ?>
                <span class="status pending">
                    Menunggu Pembayaran
                </span>
            <?php else: ?>
                <span class="status expired">
                    Expired
                </span>
            <?php endif; ?>

            <div class="summary">

                <img
                    src="../assets/images/<?php echo $order['banner']; ?>"
                    alt=""
                >

                <div>

                    <h3>
                <?php echo $order['event_name']; ?>
            </h3>

            <div style="margin-top:15px;">
                <small style="color:#888;">Invoice</small>
                <div style="
                    font-size:18px;
                    font-weight:600;
                    color:#6b00d7;
                    margin-top:5px;
                ">
                    <?php echo $order['invoice_number']; ?>
                </div>
            </div>

            <br>

            <p>
            <?php echo date('d M Y', strtotime($order['event_date'])); ?>
            </p>

            <p>
            <?php echo $order['location']; ?>
            </p>

            <div class="summary-content">
            <hr class="invoice-line">
                        </div>

            <strong>Total Pembayaran</strong>

            <div class="total">
                Rp <?php echo number_format($order['grand_total'],0,',','.'); ?>
            </div>
                                
                </div>

            </div>

        </div>

        <div class="card">

    <h2>Detail Pembayaran</h2>

    <br>

    <?php if($paymentType == 'QRIS'): ?>

    <div class="qris">

        <img
            src="https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=<?php echo urlencode($qrisDummy); ?>"
            alt="QRIS"
        >

        <h3>Scan QRIS untuk Bayar</h3>

        <?php if($order['status']=='Pending'): ?>

        <div class="timer" id="countdown">
            24:00:00
        </div>

        <?php else: ?>

        <div class="timer">
            EXPIRED
        </div>

        <?php endif; ?>

    </div>

    <?php else: ?>

    <div class="va-box">

        <h3><?php echo $bankName; ?></h3>

        <p class="va-label">
            Nomor Virtual Account
        </p>

        <div class="va-number">
            <?php echo $virtualAccount; ?>
        </div>

        <p class="va-note">
            Transfer sesuai nominal pembayaran
        </p>

        <?php if($order['status']=='Pending'): ?>

        <div class="timer" id="countdown">
            24:00:00
        </div>
        <?php else: ?>
        <div class="timer">
            EXPIRED
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    <div class="notice">
        Selesaikan pembayaran sebelum batas waktu
        berakhir atau pesanan akan otomatis
        dibatalkan.
    </div>
</div>
    </div>
    <div>
        <div class="card">
            <h2>Cara Pembayaran</h2>
            <br>
            <?php if($paymentType == 'QRIS'): ?>

<ol class="steps">
    <li>Buka aplikasi pembayaran atau e-wallet.</li>
    <li>Pilih menu Scan QRIS.</li>
    <li>Scan kode QR di sebelah kiri.</li>
    <li>Konfirmasi pembayaran.</li>
    <li>Simpan bukti pembayaran.</li>
</ol>

<?php else: ?>

<ol class="steps">
    <li>Buka aplikasi mobile banking.</li>
    <li>Pilih menu Transfer Virtual Account.</li>
    <li>Masukkan nomor VA yang tersedia.</li>
    <li>Konfirmasi pembayaran.</li>
    <li>Simpan bukti pembayaran.</li>
</ol>

<?php endif; ?>

              <?php if($order['status']=='Pending'): ?>
        <a
            href="upload-payment.php?id=<?php echo $order['id']; ?>"
            class="btn"
        >
            Kirim Bukti Pembayaran
        </a>
        <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

<script>

const expiryTime =
<?php echo $expiredTimestamp; ?>;

function countdown(){

    const now =
        new Date().getTime();

    const distance =
        expiryTime - now;

    if(distance <= 0){

        location.reload();

        return;
    }

    const hours =
        Math.floor(
            distance /
            (1000*60*60)
        );

    const minutes =
        Math.floor(
            (distance %
            (1000*60*60))
            /
            (1000*60)
        );

    const seconds =
        Math.floor(
            (distance %
            (1000*60))
            /
            1000
        );

    document
    .getElementById('countdown')
    .innerHTML =
        hours.toString().padStart(2,'0')
        + ':' +
        minutes.toString().padStart(2,'0')
        + ':' +
        seconds.toString().padStart(2,'0');
}

setInterval(countdown,1000);

countdown();
</script>

</body>
</html>