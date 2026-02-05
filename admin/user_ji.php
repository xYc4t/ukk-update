<?php
require "../global_ji.php";
ensure_auth("admin");

$message = "";
$message_type = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (isset($_POST["create"])) {
        $result = call_sp("sp_user_create", [
            ['type' => 'i', 'value' => $_SESSION["id_user_ji"]],
            ['type' => 's', 'value' => $_POST["nusername"]],
            ['type' => 's', 'value' => password_hash($_POST["npassword"], PASSWORD_BCRYPT)],
            ['type' => 's', 'value' => $_POST["nrole"]]
        ], ['p_status', 'p_message']);

        if ($result['ok'] && isset($result['output'])) {
            $message = $result['output']['p_message'];
            $message_type = $result['output']['p_status'];
        }
    } elseif (isset($_POST["update"])) {
        $hashed_password = null;
        if (!empty($_POST["password"])) {
            $hashed_password = password_hash($_POST["password"], PASSWORD_BCRYPT);
        }

        $result = call_sp(
            "sp_user_update",
            [
                ['type' => 'i', 'value' => $_SESSION["id_user_ji"]],
                ['type' => 'i', 'value' => $_POST["id"]],
                ['type' => 's', 'value' => $_POST["username"]],
                ['type' => 's', 'value' => $hashed_password],
                ['type' => 's', 'value' => $_POST["role"]],
            ],
            ['p_status', 'p_message']
        );

        if ($result['ok'] && isset($result['output'])) {
            $message      = $result['output']['p_message'];
            $message_type = $result['output']['p_status'];
        } else {
            $message = "Gagal mengupdate user";
            $message_type = "error";
        }
    }

}

$filter_role = isset($_GET['role']) ? $_GET['role'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';

$sql = "SELECT * FROM user_ji WHERE 1=1";
$params = [];
$types = "";

if ($filter_role) {
    $sql .= " AND role_user_ji = ?";
    $types .= "s";
    $params[] = $filter_role;
}

if ($search) {
    $sql .= " AND username_user_ji LIKE ?";
    $types .= "s";
    $params[] = "%$search%";
}

$res = $types ? db_select($sql, $types, ...$params) : db_select($sql);
$roles = ["admin", "petugas", "peminjam"];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Kelola User</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <a href="../">&larr; Kembali</a>

    <?php if ($message): ?>
        <div class="message <?= $message_type ?>" id="message">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <h2>Kelola User</h2>

    <form method="GET">
        <input type="text" name="search" placeholder="Cari username..." value="<?= htmlspecialchars($search) ?>">
        <select name="role">
            <option value="">Semua Role</option>
            <?php foreach ($roles as $role): ?>
                <option value="<?= $role ?>" <?= $filter_role === $role ? "selected" : "" ?>><?= $role ?></option>
            <?php endforeach; ?>
        </select>
        <input type="submit" value="Filter">
        <a href="user_ji.php">Reset</a>
    </form>

    <table border="1">
        <tr>
            <th>ID</th>
            <th>Username</th>
            <th>Password</th>
            <th>Role</th>
            <th>Aksi</th>
        </tr>
        <tr>
            <form method="POST">
                <th>Baru</th>
                <td><input type="text" name="nusername" required></td>
                <td><input type="password" name="npassword" required></td>
                <td>
                    <select name="nrole" required>
                        <?php foreach ($roles as $role): ?>
                            <option value="<?= $role ?>"><?= $role ?></option>
                        <?php endforeach; ?>
                    </select>
                </td>
                <td><input type="submit" name="create" value="Tambah"></td>
            </form>
        </tr>
        <?php while ($row = mysqli_fetch_assoc($res)): ?>
        <tr>
            <form method="POST">
                <th><?= htmlspecialchars($row["id_user_ji"]) ?></th>
                <td>
                    <input type="text" name="username" value="<?= htmlspecialchars($row["username_user_ji"]) ?>" required>
                </td>
                <td>
                    <input type="password" name="password" placeholder="(kosongkan jika tidak diubah)">
                </td>
                <td>
                    <select name="role" required>
                        <?php foreach ($roles as $role): ?>
                            <option value="<?= $role ?>" <?= $row["role_user_ji"] === $role ? "selected" : "" ?>>
                                <?= $role ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </td>
                <td>
                    <input type="hidden" name="id" value="<?= $row["id_user_ji"] ?>">
                    <input type="submit" name="update" value="Simpan">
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
