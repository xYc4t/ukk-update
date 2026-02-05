<?php
require "../global_ji.php";
ensure_auth("admin");

$message = "";
$message_type = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (isset($_POST["create"])) {
        call_sp("sp_alat_create", [
            ['type' => 'i', 'value' => $_SESSION["id_user_ji"]],
            ['type' => 's', 'value' => $_POST["nnama"]],
            ['type' => 'i', 'value' => $_POST["nkategori"]],
            ['type' => 'i', 'value' => $_POST["nstok"]]
        ]);

        if ($result["ok"]) {
            $message = "Alat berhasil ditambahkan";
            $message_type = "success";
        } else {
            $message = $result["error"];
            $message_type = "error";
        }
    } elseif (isset($_POST["update"])) {
        call_sp("sp_alat_update", [
            ['type' => 'i', 'value' => $_SESSION["id_user_ji"]],
            ['type' => 'i', 'value' => $_POST["id"]],
            ['type' => 's', 'value' => $_POST["nama"]],
            ['type' => 'i', 'value' => $_POST["kategori"]],
            ['type' => 'i', 'value' => $_POST["stok"]]
        ]);

        if ($result["ok"]) {
            $message = "Alat berhasil diupdate";
            $message_type = "success";
        } else {
            $message = $result["error"];
            $message_type = "error";
        }
    } elseif (isset($_POST["disable"])) {
        $result = call_sp("sp_alat_disable", [
            ['type' => 'i', 'value' => $_SESSION["id_user_ji"]],
            ['type' => 'i', 'value' => $_POST["id"]]
        ]);

        if ($result["ok"]) {
            $message = "Alat berhasil dinonaktifkan";
            $message_type = "success";
        } else {
            $message = $result["error"];
            $message_type = "error";
        }
    }
}

$filter_kategori = isset($_GET['kategori']) ? $_GET['kategori'] : '';
$filter_status = isset($_GET['status']) ? $_GET['status'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';

$sql = "SELECT a.*, k.nama_kategori_ji
        FROM alat_ji a
        LEFT JOIN kategori_ji k ON a.kategori_alat_ji = k.id_kategori_ji
        WHERE 1=1";
$params = [];
$types = "";

if ($filter_kategori) {
    $sql .= " AND a.kategori_alat_ji = ?";
    $types .= "i";
    $params[] = $filter_kategori;
}

if ($filter_status !== '') {
    $sql .= " AND a.is_active = ?";
    $types .= "i";
    $params[] = $filter_status;
}

if ($search) {
    $sql .= " AND a.nama_alat_ji LIKE ?";
    $types .= "s";
    $params[] = "%$search%";
}

$res = $types ? db_select($sql, $types, ...$params) : db_select($sql);
$kategori_list = db_select("SELECT * FROM kategori_ji ORDER BY nama_kategori_ji");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Kelola Alat</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <a href="../">&larr; Kembali</a>

    <?php if ($message): ?>
        <div class="message <?= $message_type ?>" id="message">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <h2>Kelola Alat</h2>

    <form method="GET">
        <input type="text" name="search" placeholder="Cari alat..." value="<?= htmlspecialchars($search) ?>">
        <select name="kategori">
            <option value="">Semua Kategori</option>
            <?php
            mysqli_data_seek($kategori_list, 0);
            while ($k = mysqli_fetch_assoc($kategori_list)):
            ?>
                <option value="<?= $k["id_kategori_ji"] ?>" <?= $filter_kategori == $k["id_kategori_ji"] ? "selected" : "" ?>>
                    <?= htmlspecialchars($k["nama_kategori_ji"]) ?>
                </option>
            <?php endwhile; ?>
        </select>
        <select name="status">
            <option value="">Semua Status</option>
            <option value="1" <?= $filter_status === '1' ? "selected" : "" ?>>Aktif</option>
            <option value="0" <?= $filter_status === '0' ? "selected" : "" ?>>Nonaktif</option>
        </select>
        <input type="submit" value="Filter">
        <a href="alat_ji.php">Reset</a>
    </form>

    <table border="1">
        <tr>
            <th>ID</th>
            <th>Nama Alat</th>
            <th>Kategori</th>
            <th>Stok</th>
            <th>Status</th>
            <th>Aksi</th>
        </tr>
        <tr>
            <form method="POST">
                <th>Baru</th>
                <td><input type="text" name="nnama" required></td>
                <td>
                    <select name="nkategori" required>
                        <?php
                        mysqli_data_seek($kategori_list, 0);
                        while ($k = mysqli_fetch_assoc($kategori_list)):
                        ?>
                            <option value="<?= $k["id_kategori_ji"] ?>">
                                <?= htmlspecialchars($k["nama_kategori_ji"]) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </td>
                <td><input type="number" name="nstok" min="0" value="0" required></td>
                <td>-</td>
                <td><input type="submit" name="create" value="Tambah"></td>
            </form>
        </tr>
        <?php while ($row = mysqli_fetch_assoc($res)): ?>
        <tr>
            <form method="POST">
                <th><?= htmlspecialchars($row["id_alat_ji"]) ?></th>
                <td>
                    <input type="text" name="nama" value="<?= htmlspecialchars($row["nama_alat_ji"]) ?>" required>
                </td>
                <td>
                    <select name="kategori" required>
                        <?php
                        mysqli_data_seek($kategori_list, 0);
                        while ($k = mysqli_fetch_assoc($kategori_list)):
                        ?>
                            <option value="<?= $k["id_kategori_ji"] ?>"
                                <?= $row["kategori_alat_ji"] == $k["id_kategori_ji"] ? "selected" : "" ?>>
                                <?= htmlspecialchars($k["nama_kategori_ji"]) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </td>
                <td>
                    <input type="number" name="stok" value="<?= $row["stok_alat_ji"] ?>" min="0" required>
                </td>
                <td>
                    <?= $row["is_active"] ? "Aktif" : "Nonaktif" ?>
                </td>
                <td>
                    <input type="hidden" name="id" value="<?= $row["id_alat_ji"] ?>">
                    <input type="submit" name="update" value="Simpan">
                    <?php if ($row["is_active"]): ?>
                        <input type="submit" name="disable" value="Nonaktifkan" onclick="return confirm('Yakin nonaktifkan alat ini?')">
                    <?php endif; ?>
                </td>
            </form>
        </tr>
        <?php endwhile; ?>
    </table>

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
