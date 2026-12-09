<?php
require 'koneksi.php';
unset($_SESSION['pengguna']);
session_regenerate_id(true);
flash('ok', 'Anda sudah keluar.');
pindah('index.php');
