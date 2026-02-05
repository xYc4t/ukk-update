<?php
session_start();
mysqli_report(MYSQLI_REPORT_OFF);

$base = "/SIMWEB_MUHAMMAD JIYAD RADIANSYAH_050226";

// echo "<link rel='stylesheet' href='$base/style_ji.css'>";

function ensure_auth(?string $role = null)
{
    global $base;

    if (!isset($_SESSION['id_user_ji'])) {
        header("Location: $base/auth/login_ji.php");
        exit;
    }

    if ($role !== null && $_SESSION['role_user_ji'] !== $role) {
        header("Location: $base/");
        exit;
    }
}

function ensure_guest() {
    global $base;

    if (isset($_SESSION['id_user_ji'])) {
        header("Location: $base/");
        exit;
    }
}

function open() {
    $conn = mysqli_connect("localhost", "root", "", "pinjam_alat_ji");
    if (!$conn) {
        die("Connection failed: " . mysqli_connect_error());
    }
    return $conn;
}

function db_select($sql, $types = "", ...$params) {
    $conn = open();
    $stmt = mysqli_prepare($conn, $sql);
    if ($stmt === false) return false;

    if ($types) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }

    if (!mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        return false;
    }

    $result = mysqli_stmt_get_result($stmt);
    mysqli_stmt_close($stmt);

    return $result;
}

function call_sp($sp_name, $params = [], $out_params = []) {
    $conn = open();

    $placeholders = [];
    $bind_types = "";
    $bind_values = [];

    foreach ($params as $param) {
        $placeholders[] = "?";
        $bind_types .= $param['type'];
        $bind_values[] = $param['value'];
    }

    foreach ($out_params as $out) {
        $placeholders[] = "@" . $out;
    }

    $sql = "CALL $sp_name(" . implode(", ", $placeholders) . ")";

    $stmt = mysqli_prepare($conn, $sql);
    if ($stmt === false) {
        return ['ok' => false, 'error' => mysqli_error($conn)];
    }

    if ($bind_types) {
        mysqli_stmt_bind_param($stmt, $bind_types, ...$bind_values);
    }

    if (!mysqli_stmt_execute($stmt)) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        return ['ok' => false, 'error' => $error];
    }

    mysqli_stmt_close($stmt);

    $result = ['ok' => true];

    if (!empty($out_params)) {
        $out_sql = "SELECT " . implode(", ", array_map(function($p) {
            return "@$p as $p";
        }, $out_params));

        $out_result = mysqli_query($conn, $out_sql);
        if ($out_result) {
            $result['output'] = mysqli_fetch_assoc($out_result);
        }
    }

    return $result;
}
