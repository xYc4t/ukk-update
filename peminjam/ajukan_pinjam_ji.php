<?php
require "../global_ji.php";
ensure_auth("peminjam");

$alat_list = db_select("SELECT * FROM alat_ji WHERE is_active = 1 ORDER BY nama_alat_ji");

$message = "";
$message_type = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (isset($_POST["ajukan"])) {
        $result = call_sp("sp_pinjam_create", [
            ['type' => 'i', 'value' => $_SESSION["id_user_ji"]],
            ['type' => 'i', 'value' => $_POST["alat"]],
            ['type' => 'i', 'value' => $_POST["jumlah"]],
            ['type' => 's', 'value' => $_POST["d_awal"]],
            ['type' => 's', 'value' => $_POST["d_akhir"]]
        ], ['p_status', 'p_message']);

        if ($result['ok'] && isset($result['output'])) {
            $message = $result['output']['p_message'];
            $message_type = $result['output']['p_status'];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Ajukan Peminjaman</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <a href="../">&larr; Kembali</a>

    <?php if ($message): ?>
        <div class="message <?= $message_type ?>" id="message">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <h2>Ajukan Peminjaman Alat</h2>

    <form method="POST">
        <label>Pilih Alat:</label><br>
        <select name="alat" required>
            <option value="">-- Pilih Alat --</option>
            <?php while ($row = mysqli_fetch_assoc($alat_list)): ?>
                <option value="<?= $row["id_alat_ji"] ?>">
                    <?= htmlspecialchars($row["nama_alat_ji"]) ?> (Stok: <?= $row["stok_alat_ji"] ?>)
                </option>
            <?php endwhile; ?>
        </select><br><br>

        <label>Jumlah:</label><br>
        <input type="number" name="jumlah" min="1" required><br><br>

        <label>Tanggal Mulai Pinjam:</label><br>
        <input type="date" name="d_awal" required><br><br>

        <label>Tanggal Harus Kembali:</label><br>
        <input type="date" name="d_akhir" required><br><br>

        <input type="submit" name="ajukan" value="Ajukan Peminjaman">
    </form>

    <script>
        const message = document.getElementById('message');
        if (message) {
            setTimeout(() => {
                message.style.opacity = '0';
                setTimeout(() => message.style.display = 'none', 500);
            }, 3000);
        }
    </script>
</body>
</html>
