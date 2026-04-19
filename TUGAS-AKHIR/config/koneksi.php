<?php
$conn = mysqli_connect("localhost", "root", "", "inventaris_lab");

if (!$conn) {
    die("Koneksi database gagal");
}