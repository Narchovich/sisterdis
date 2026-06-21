<?php
include '../config/database.php';

if (!isset($_GET['id'])) {
    die("Event tidak ditemukan");
}

$id = (int) $_GET['id'];

$result = mysqli_query($conn, "SELECT * FROM events WHERE id = $id");
$event = mysqli_fetch_assoc($result);

if (!$event) {
    die("Data event tidak ditemukan");
}

$admin_fee = 5000;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $event_id = (int)$_POST['event_id'];

    $fullname = mysqli_real_escape_string(
        $conn,
        $_POST['fullname']
    );

    $email = mysqli_real_escape_string(
        $conn,
        $_POST['email']
    );

    $payment_method = $_POST['payment_method'];
    $bank_sender = $payment_method;

    $vip_qty = (int)$_POST['vip_qty'];

    $regular_qty = (int)$_POST['regular_qty'];

    $subtotal =
        ($vip_qty * $event['vip_price']) +
        ($regular_qty * $event['regular_price']);

    $grand_total = $subtotal + $admin_fee;

    // Generate invoice number
    $invoice_number =
        'INV-' . date('YmdHis') . rand(100, 999);

    // Expired 24 jam
    $expired_at =
        date(
            'Y-m-d H:i:s',
            strtotime('+24 hours')
        );
    // Generate invoice number
    $invoice_number =
        'INV-' . date('YmdHis') . rand(100, 999);

    $sql = "
        INSERT INTO orders(
            invoice_number,
            event_id,
            sender_name,
            email,
            bank_sender,
            payment_method,
            subtotal,
            admin_fee,
            grand_total,
            status,
            expired_at,
            created_at
        )
       VALUES(
            '$invoice_number',
            '$event_id',
            '$fullname',
            '$email',
            '$bank_sender',
            '$payment_method',
            '$subtotal',
            '$admin_fee',
            '$grand_total',
            'Pending',
            '$expired_at',
            NOW()
        )
    ";

    if (!mysqli_query($conn, $sql)) {
        die('Error Orders: ' . mysqli_error($conn));
    }

    $order_id = mysqli_insert_id($conn);

    if ($vip_qty > 0) {

        if (!mysqli_query($conn, "
            INSERT INTO order_items(
                order_id,
                ticket_type,
                quantity,
                price
            )
            VALUES(
                '$order_id',
                'VIP',
                '$vip_qty',
                '".$event['vip_price']."'
            )
        ")) {
            die('Error Order Items VIP: ' . mysqli_error($conn));
        }
    }

    if ($regular_qty > 0) {

        if (!mysqli_query($conn, "
            INSERT INTO order_items(
                order_id,
                ticket_type,
                quantity,
                price
            )
            VALUES(
                '$order_id',
                'REGULAR',
                '$regular_qty',
                '".$event['regular_price']."'
            )
        ")) {
            die('Error Order Items Regular: ' . mysqli_error($conn));
        }
    }

    echo "
    <script>
        alert('Pesanan berhasil dibuat');
        window.location='payment.php?id=$order_id';
    </script>
    ";

    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout Ticket</title>
    <link rel="stylesheet" href="../assets/css/checkout.css">
    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body>
<?php include '../includes/navbar.php'; ?>

<section class="checkout-page">
<form method="POST" action="">
    <div class="checkout-container">
        <!-- LEFT -->
        <div class="checkout-left">

            <!-- DATA PEMESAN -->
            <div class="card">
                <h2>
                    <i class="fa-regular fa-user"></i>
                    Data Pemesan
                </h2>
                    <input
                        type="hidden"
                        name="event_id"
                        value="<?php echo $event['id']; ?>"
                    >
                    <div class="form-group">
                        <label>Nama Lengkap (KTP)</label>
                        <input
                            type="text"
                            name="fullname"
                            placeholder="Masukkan nama sesuai KTP"
                            required
                        >
                    </div>

                    <div class="form-column">
                        <div class="form-group">
                            <label>Alamat Email</label>
                            <input
                                type="email"
                                name="email"
                                placeholder="contoh@email.com"
                                required
                            >
                        </div>
                    </div>
            </div>

            <!-- PILIH TIKET -->
            <div class="card">
                <h2>
                    <i class="fa-solid fa-ticket"></i>
                    Pilih Kategori Tiket
                </h2>
                <!-- VIP -->
                <div
                    class="ticket-box"
                    data-type="vip"
                    data-price="<?php echo $event['vip_price']; ?>"
                >
                    <div class="ticket-info">
                        <h4>
                            VIP Experience
                            <span class="badge">TERBATAS</span>
                        </h4>
                        <p>
                            Akses baris depan, lounge eksklusif,
                            & merchandise resmi.
                        </p>
                        <h5>
                            Rp <?php echo number_format($event['vip_price'],0,',','.'); ?>
                        </h5>
                        <small>
                            Sisa
                            <?php echo $event['vip_remaining']; ?>
                            tiket
                        </small>
                    </div>

                    <div class="qty-control">
                        <button type="button" class="minus">-</button>
                        <span class="qty">0</span>
                        <button type="button" class="plus">+</button>
                    </div>
                </div>


                <!-- REGULAR -->
                <div
                        class="ticket-box"
                        data-type="regular"
                        data-price="<?php echo $event['regular_price']; ?>"
                    >
                    <div class="ticket-info">
                        <h4>Regular Festival</h4>
                        <p>
                            Akses area festival utama (berdiri).
                        </p>
                        <h5>
                            Rp <?php echo number_format($event['regular_price'],0,',','.'); ?>
                        </h5>
                        <small>
                            Sisa
                            <?php echo $event['regular_remaining']; ?>
                            tiket
                        </small>
                    </div>

                    <div class="qty-control">
                        <button type="button" class="minus">-</button>
                        <span class="qty">0</span>
                        <button type="button" class="plus">+</button>
                    </div>

                    </div>
                        <input type="hidden" id="vip_qty" name="vip_qty" value="0">
                        <input type="hidden" id="regular_qty" name="regular_qty" value="0">
                    </div>

            <!-- PAYMENT -->
            <div class="card">
                <h2>
                    <i class="fa-regular fa-credit-card"></i>
                    Metode Pembayaran
                </h2>
                <div class="payment-methods">
                    <div class="payment active" data-method="BCA">
                        <strong>BCA</strong>
                        <span>Bank BCA</span>
                    </div>
                    <div class="payment" data-method="MANDIRI">
                        <strong>Mandiri</strong>
                        <span>Bank Mandiri</span>
                    </div>
                    <div class="payment" data-method="BRI">
                        <strong>BRI</strong>
                        <span>Bank BRI</span>
                    </div>
                    <div class="payment" data-method="QRIS">
                        <strong>QRIS</strong>
                        <span>Semua E-Wallet</span>
                    </div>
                </div>


                <input
                    type="hidden"
                    id="payment_method"
                    name="payment_method"
                    value="BCA"
                >

                </div>
            </div>

        <!-- RIGHT -->
        <div class="checkout-right">
            <div class="summary-card">
                <img
                    src="../assets/images/<?php echo $event['banner']; ?>"
                    alt="<?php echo $event['event_name']; ?>"
                >
                <div class="summary-content">
                    <h2>
                        <?php echo $event['event_name']; ?>
                    </h2>
                    <div class="event-detail">
                        <p>
                            <i class="fa-regular fa-calendar"></i>

                            <?php
                            echo date(
                                'd F Y',
                                strtotime($event['event_date'])
                            );
                            ?>
                        </p>
                        <p>
                            <i class="fa-solid fa-location-dot"></i>
                            <?php echo $event['location']; ?>
                        </p>
                        <p>
                            <i class="fa-solid fa-building"></i>
                            <?php echo $event['promoter']; ?>
                        </p>
                    </div>
                    <hr>

                <div class="ticket-summary">
                    <h4>Ringkasan Tiket</h4>
                    <div class="ticket-item" id="vip_item" style="display:none;">
                        <span>
                            VIP Experience ×
                            <span id="vip_summary">0</span>
                        </span>
                        <span id="vip_total">
                            Rp 0
                        </span>
                    </div>

                    <div class="ticket-item" id="regular_item" style="display:none;">
                        <span>
                            Regular Festival ×
                            <span id="regular_summary">0</span>
                        </span>

                        <span id="regular_total">
                            Rp 0
                        </span>
                    </div>
                </div>

                    <hr>

                    <div class="price-row">
                        <span>Subtotal Tiket</span>
                        <span id="subtotal">
                            Rp <?php echo number_format($event['vip_price'],0,',','.'); ?>
                        </span>
                    </div>

                    <div class="price-row">
                        <span>Biaya Admin</span>
                        <span>
                            Rp <?php echo number_format($admin_fee,0,',','.'); ?>
                        </span>
                    </div>

                    <hr>

                    <div class="total-row">
                        <span>Total Bayar</span>

                        <span id="total">
                            Rp <?php echo number_format(($event['vip_price'] + $admin_fee),0,',','.'); ?>
                        </span>
                    </div>

                    <button
                        type="submit"
                        class="pay-btn"
                    >
                        Bayar Sekarang
                        <i class="fa-solid fa-arrow-right"></i>
                    </button>

                    <p class="terms">
                        Dengan menekan tombol, Anda menyetujui
                        <a href="#">Syarat & Ketentuan</a>
                    </p>

                </div>
            </div>


            <div class="support-info">
                <span>
                    <i class="fa-solid fa-shield"></i>
                    Secure Payment
                </span>
                <span>
                    <i class="fa-solid fa-headset"></i>
                    24/7 Support
                </span>
            </div>
        </div>

    </div>
    </form>

</section>

<?php include '../includes/footer.php'; ?>

<script>

const adminFee = <?php echo $admin_fee; ?>;

const vipPrice = <?php echo $event['vip_price']; ?>;
const regularPrice = <?php echo $event['regular_price']; ?>;

let vipQty = 0;
let regularQty = 0;

/* ====================
   FORMAT RUPIAH
==================== */

function rupiah(num){
    return 'Rp ' + num.toLocaleString('id-ID');
}

/* ====================
   UPDATE TOTAL
==================== */

function updateTotal(){

    const subtotal =
        (vipQty * vipPrice) +
        (regularQty * regularPrice);

    const total =
        subtotal > 0
            ? subtotal + adminFee
            : 0;

    document.getElementById('subtotal').innerHTML =
        rupiah(subtotal);

    document.getElementById('total').innerHTML =
        rupiah(total);

    /* VIP */
    if(vipQty > 0){
        document.getElementById('vip_item').style.display =
            'flex';

        document.getElementById('vip_summary').innerText =
            vipQty;

        document.getElementById('vip_total').innerText =
            rupiah(vipQty * vipPrice);

    }else{

        document.getElementById('vip_item').style.display =
            'none';
    }

    /* REGULAR */
    if(regularQty > 0){
        document.getElementById('regular_item').style.display =
            'flex';

        document.getElementById('regular_summary').innerText =
            regularQty;

        document.getElementById('regular_total').innerText =
            rupiah(regularQty * regularPrice);

    }else{

        document.getElementById('regular_item').style.display =
            'none';
    }

    /* Hidden Input */
    document.getElementById('vip_qty').value =
        vipQty;
    document.getElementById('regular_qty').value =
        regularQty;
}

/* ====================
   QTY TIKET
==================== */
document
.querySelectorAll('.ticket-box')
.forEach(card => {
    const plus =
        card.querySelector('.plus');
    const minus =
        card.querySelector('.minus');
    const qtyText =
        card.querySelector('.qty');
    plus.addEventListener('click', function(){
        let qty =
            parseInt(qtyText.innerText);
        qty++;

        qtyText.innerText = qty;

        if(card.dataset.type === 'vip'){
            vipQty = qty;
        }else{
            regularQty = qty;
        }

        updateTotal();
    });

    minus.addEventListener('click', function(){
        let qty =
            parseInt(qtyText.innerText);
        if(qty > 0){
            qty--;
            qtyText.innerText = qty;
            if(card.dataset.type === 'vip'){
                vipQty = qty;
            }else{
                regularQty = qty;
            }

            updateTotal();
        }

    });

});


/* ====================
   PAYMENT METHOD
==================== */
document
.querySelectorAll('.payment')
.forEach(item => {

    item.addEventListener('click', function(){
        document
        .querySelectorAll('.payment')
        .forEach(p =>
            p.classList.remove('active')
        );

        this.classList.add('active');
        document.getElementById('payment_method').value =
            this.dataset.method;
    });
});


/* ====================
   VALIDASI SUBMIT
==================== */
document
.querySelector('form')
.addEventListener('submit', function(e){

    if(vipQty === 0 && regularQty === 0){
        e.preventDefault();
        alert('Pilih minimal 1 tiket');
        return false;
    }
});


/* ====================
   INIT
==================== */
updateTotal();
</script>

</body>
</html>

