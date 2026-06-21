<?php

session_start();

require_once '../config/database.php';

$query = "
SELECT
    o.id,
    o.invoice_number,
    o.sender_name,
    o.email,
    o.status,
    e.event_name
FROM orders o
LEFT JOIN events e
    ON o.event_id = e.id
ORDER BY o.created_at DESC
";

$result = mysqli_query($conn, $query);

?>
<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>Distribusi Tiket</title>

    <link rel="stylesheet"
        href="../assets/css/admin-dashboard.css">

    <link rel="stylesheet"
        href="../assets/css/tickets.css">

    <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

</head>

<body>

    <div class="dashboard-container">

        <?php include '../includes/admin-sidebar.php'; ?>

        <main class="main-content">

            <?php include '../includes/admin-topbar.php'; ?>

            <div class="page-header">

                <h1>Distribusi Tiket</h1>

                <p>
                    Kelola dan kirim tiket kepada pelanggan
                </p>

            </div>
            <div class="table-card">

                <table class="tickets-table">

                    <thead>

                        <tr>

                            <th>Invoice</th>

                            <th>Pemesan</th>

                            <th>Event</th>

                            <th>Status</th>

                            <th>Aksi</th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php while ($row = mysqli_fetch_assoc($result)): ?>

                            <tr>

                                <td>
                                    <?= $row['invoice_number']; ?>
                                </td>

                                <td>
                                    <?= $row['sender_name']; ?>
                                </td>

                                <td>
                                    <?= $row['event_name']; ?>
                                </td>

                                <td>

                                    <span class="status-badge">

                                        <?= $row['status']; ?>

                                    </span>

                                </td>

                                <td>

                                    <a
                                        href="ticket-distribution.php?id=<?= $row['id']; ?>"
                                        class="send-ticket-btn">

                                        <i class="fas fa-paper-plane"></i>

                                        Kirim Tiket

                                    </a>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    </tbody>

                </table>

            </div>

        </main>

    </div>

</body>

</html>