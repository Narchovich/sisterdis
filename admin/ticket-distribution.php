<?php

session_start();

require_once '../config/database.php';

if (!isset($_SESSION['admin_id'])) {

    header("Location: login.php");

    exit;
}

if (!isset($_GET['id'])) {

    header("Location: orders.php");

    exit;
}

$orderId = (int) $_GET['id'];

/* Detail tiket */

$query = "
SELECT
    o.*,

    e.event_name,
    e.location,
    e.event_date,
    e.poster

FROM orders o

LEFT JOIN events e
    ON o.event_id = e.id

WHERE o.id = $orderId
";

$result = mysqli_query($conn, $query);

$ticket = mysqli_fetch_assoc($result);

if (!$ticket) {

    header("Location: orders.php");

    exit;
}

/* Detail item tiket */

$itemQuery = "
SELECT *
FROM order_items
WHERE order_id = $orderId
LIMIT 1
";

$itemResult = mysqli_query($conn, $itemQuery);

$item = mysqli_fetch_assoc($itemResult);
?>
<!DOCTYPE html>

<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>
        Distribusi Tiket
    </title>

    <link rel="stylesheet"
        href="../assets/css/admin-dashboard.css">

    <link rel="stylesheet"
        href="../assets/css/ticket-distribution.css">

    <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

</head>

<body>

    <div class="dashboard-container">

        <?php include '../includes/admin-sidebar.php'; ?>

        <main class="main-content">

            <?php include '../includes/admin-topbar.php'; ?>

            <div class="distribution-container">

                <!-- Header -->
                <div class="success-header">

                    <div class="success-icon">

                        <i class="fas fa-check"></i>

                    </div>

                    <h1>

                        Pengiriman Tiket Berhasil

                    </h1>

                    <p>

                        Pesanan

                        <strong>

                            #<?= $ticket['invoice_number']; ?>

                        </strong>

                        telah diproses.

                        Salinan digital telah dikirim ke

                        <span class="email-highlight">

                            <?= htmlspecialchars($ticket['email']); ?>

                        </span>

                    </p>

                </div>

                <div class="distribution-grid">
                    <!-- Ticket Preview -->
                    <div class="ticket-preview">

                        <div class="ticket-card">

                            <!-- Header Tiket -->
                            <div class="ticket-header">

                                <div class="ticket-header-left">

                                    <p class="ticket-label">

                                        Electronic Entry Pass

                                    </p>

                                    <h2>

                                        <?= htmlspecialchars($ticket['event_name']); ?>

                                    </h2>

                                </div>

                                <div class="ticket-category">

                                    <span>

                                        Category

                                    </span>

                                    <strong>

                                        <?= strtoupper($item['ticket_type']); ?>

                                    </strong>

                                </div>

                            </div>

                            <!-- Informasi Event -->
                            <div class="ticket-info">

                                <div>

                                    <p class="info-title">

                                        Date & Time

                                    </p>

                                    <p class="info-value">

                                        <?= date(
                                            'd M Y',
                                            strtotime($ticket['event_date'])
                                        ); ?>

                                    </p>

                                </div>

                                <div>

                                    <p class="info-title">

                                        Venue

                                    </p>

                                    <p class="info-value">

                                        <?= htmlspecialchars($ticket['location']); ?>

                                    </p>

                                </div>

                            </div>

                            <!-- QR -->
                            <div class="ticket-body">

                                <div class="qr-wrapper">

                                    <img
                                        src="../assets/images/qrcode.png"
                                        alt="QR Ticket">

                                </div>

                                <div class="serial-wrapper">

                                    <p>

                                        Serial ID Number

                                    </p>

                                    <h3>

                                        TK-<?= str_pad(
                                                $ticket['id'],
                                                6,
                                                '0',
                                                STR_PAD_LEFT
                                            ); ?>

                                    </h3>

                                </div>

                                <!-- Jumlah Tiket -->
                                <div class="ticket-quantity">

                                    <div>

                                        <span>

                                            Jumlah Tiket

                                        </span>

                                        <strong>

                                            <?= $item['quantity']; ?>

                                        </strong>

                                    </div>

                                </div>

                            </div>

                            <!-- Footer Tiket -->
                            <div class="ticket-footer">

                                <i class="fas fa-shield-alt"></i>

                                <span>

                                    Secured Digital Ticket Asset

                                </span>

                            </div>

                        </div>

                    </div>
                    <!-- Sidebar Info -->
                    <div class="sidebar-info">

                        <!-- Tindakan Admin -->
                        <div class="info-card">

                            <h3>

                                Tindakan Admin

                            </h3>

                            <div class="action-buttons">

                                <button
                                    class="pdf-btn"
                                    id="downloadPdf">

                                    <i class="fas fa-file-pdf"></i>

                                    PDF

                                </button>

                                <button
                                    class="email-btn"
                                    id="resendTicket">

                                    <i class="fas fa-envelope"></i>

                                    Kirim Ulang

                                </button>

                            </div>

                            <div class="sent-info">

                                <i class="fas fa-history"></i>

                                <span>

                                    Terkirim :

                                    <?= date(
                                        'd M Y H:i',
                                        strtotime($ticket['updated_at'])
                                    ); ?>

                                </span>

                            </div>

                        </div>


                        <!-- Rincian Pemesan -->
                        <div class="info-card">

                            <h3>

                                Rincian Pemesan

                            </h3>

                            <div class="customer-detail">

                                <div>

                                    <span>

                                        Nama Lengkap

                                    </span>

                                    <strong>

                                        <?= htmlspecialchars(
                                            $ticket['sender_name']
                                        ); ?>

                                    </strong>

                                </div>

                                <div>

                                    <span>

                                        ID Pesanan

                                    </span>

                                    <strong class="primary-text">

                                        #<?= $ticket['invoice_number']; ?>

                                    </strong>

                                </div>

                                <div>

                                    <span>

                                        Status

                                    </span>

                                    <span class="status-badge">

                                        <?= strtoupper(
                                            $ticket['status']
                                        ); ?>

                                    </span>

                                </div>

                                <div>

                                    <span>

                                        Email

                                    </span>

                                    <strong>

                                        <?= htmlspecialchars(
                                            $ticket['email']
                                        ); ?>

                                    </strong>

                                </div>

                            </div>

                        </div>


                        <!-- Venue -->
                        <div class="info-card venue-card">

                            <img
                                src="../assets/images/<?= $ticket['poster']; ?>"
                                alt="Poster Event">

                            <div class="venue-content">

                                <div class="venue-icon">

                                    <i class="fas fa-map-marker-alt"></i>

                                </div>

                                <div>

                                    <h4>

                                        <?= htmlspecialchars(
                                            $ticket['event_name']
                                        ); ?>

                                    </h4>

                                    <p>

                                        <?= htmlspecialchars(
                                            $ticket['location']
                                        ); ?>

                                    </p>

                                </div>

                            </div>

                        </div>

                    </div>
                </div>

        </main>

    </div>


    <!-- Toast -->
    <div class="toast"
        id="toast">

        <i class="fas fa-check-circle"></i>

        <span>

            Permintaan berhasil diproses

        </span>

    </div>


    <script src="../assets/js/ticket-distribution.js"></script>

</body>

</html>