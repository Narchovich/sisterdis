<?php
include '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $invoice_number = trim($_POST['invoice_number']);
    $sender_name = trim($_POST['sender_name']);
    $payment_method = trim($_POST['payment_method']);

    // cek data order
    $stmt = mysqli_prepare(
        $conn,
        "SELECT * FROM orders
         WHERE invoice_number = ?
         AND sender_name = ?
         AND payment_method = ?"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "sss",
        $invoice_number,
        $sender_name,
        $payment_method
    );

    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) > 0) {

        // cek file upload
        if (isset($_FILES['payment_proof']) && $_FILES['payment_proof']['error'] == 0) {

            $allowed = ['jpg', 'jpeg', 'png', 'pdf'];

            $ext = strtolower(
                pathinfo(
                    $_FILES['payment_proof']['name'],
                    PATHINFO_EXTENSION
                )
            );

            if (in_array($ext, $allowed)) {

                // folder upload
                $folder = "../uploads/";

                if (!is_dir($folder)) {
                    mkdir($folder, 0777, true);
                }

                // nama file unik
                $namaFile = time() . "_" . basename($_FILES['payment_proof']['name']);

                // upload file
                if (
                    move_uploaded_file(
                        $_FILES['payment_proof']['tmp_name'],
                        $folder . $namaFile
                    )
                ) {

                    // update database
                    $update = mysqli_prepare(
                        $conn,
                        "UPDATE orders
                         SET payment_proof=?,
                             status='waiting_approval',
                             updated_at=NOW()
                         WHERE invoice_number=?"
                    );

                    mysqli_stmt_bind_param(
                        $update,
                        "ss",
                        $namaFile,
                        $invoice_number
                    );

                    mysqli_stmt_execute($update);

                    echo "
                    <script>
                        alert('Konfirmasi pembayaran berhasil. Menunggu persetujuan admin.');
                        window.location='check_ticket.php';
                    </script>";
                    exit;

                } else {

                    echo "
                    <script>
                        alert('Gagal mengupload bukti pembayaran.');
                        window.location='confirm.php';
                    </script>";
                    exit;
                }

            } else {

                echo "
                <script>
                    alert('Format file harus JPG, JPEG, PNG atau PDF.');
                    window.location='confirm.php';
                </script>";
                exit;
            }

        } else {

            echo "
            <script>
                alert('Silakan upload bukti pembayaran.');
                window.location='confirm.php';
            </script>";
            exit;
        }

    } else {

        echo "
        <script>
            alert('Nomor pesanan, nama pemilik rekening, atau metode pembayaran tidak sesuai.');
            window.location='confirm.php';
        </script>";
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Konfirmasi Pembayaran</title>

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

<style>

*{
margin:0;
padding:0;
box-sizing:border-box;
font-family:'Segoe UI',sans-serif;
}

body{
background:#f5f5f7;
}

.container{
width:700px;
margin:70px auto;
}

h1{
font-size:60px;
color:#6900cc;
}

.subtitle{
color:#666;
margin-top:10px;
}

.card{
background:white;
padding:40px;
border-radius:20px;
margin-top:30px;
box-shadow:0 5px 20px rgba(0,0,0,.08);
}

label{
display:block;
margin-top:20px;
margin-bottom:10px;
}

input,
select{
width:100%;
height:55px;
background:#f3f3f5;
border:none;
border-radius:10px;
padding:15px;
font-size:15px;
}

.row{
display:flex;
gap:20px;
}

.col{
flex:1;
}

.upload-box{
border:2px dashed #ccc;
border-radius:15px;
padding:40px;
text-align:center;
margin-top:15px;
}

.upload-box i{
font-size:45px;
color:#8f31d9;
margin-bottom:15px;
}

.submit-btn{
width:100%;
padding:18px;
border:none;
margin-top:30px;
border-radius:50px;
font-size:17px;
font-weight:bold;
cursor:pointer;
color:white;
background:linear-gradient(
to right,
#6b00d7,
#e6006f
);
}

.help{
margin-top:20px;
text-align:center;
}

.help a{
color:#6b00d7;
text-decoration:none;
}

</style>

</head>
<body>
<?php include '../includes/navbar.php'; ?>

<div class="container">

<h1>Konfirmasi Pembayaran</h1>

<p class="subtitle">
Silakan lengkapi formulir di bawah ini untuk memverifikasi pesanan Anda.
</p>

<div class="card">

<form method="POST" enctype="multipart/form-data">

<label>Nomor Pesanan</label>

<input
type="text"
name="invoice_number"
placeholder="Contoh : TK-882910"
required>

<div class="row">

<div class="col">

<label>Nama Pemilik Rekening</label>

<input
type="text"
name="sender_name"
placeholder="Sesuai buku tabungan"
required>

</div>

<div class="col">

<label>Metode Pembayaran</label>

<select name="payment_method" required>

<option value="">Pilih Metode</option>
<option value="BCA">BCA</option>
<option value="BRI">BRI</option>
<option value="Mandiri">Mandiri</option>
<option value="QRIS">QRIS</option>

</select>

</div>

</div>

<label>Unggah Bukti Pembayaran</label>

<div class="upload-box">

<i class="fa-solid fa-cloud-arrow-up"></i>

<p>Klik atau pilih file bukti pembayaran</p>

<br>

<input
type="file"
name="payment_proof"
required>

</div>

<button class="submit-btn" type="submit">
    Kirim Bukti Pembayaran
    <i class="fa-solid fa-paper-plane"></i>
</button>

</button>

</form>

</div>

</div>

<?php include '../includes/footer.php'; ?>

</body>
</html>
