<?php
session_start();
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("location: login.php");
    exit;
}
require '../config.php';

// Proses Tambah Artikel
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['tambah_artikel'])) {
    $title = $_POST['title'];
    $content = $_POST['content'];
    $image = '';
    $upload_error = '';

    // Cek apakah ada file yang di-upload dan tidak ada error
    if (isset($_FILES['image']) && $_FILES['image']['error'] == UPLOAD_ERR_OK) {
        $target_dir = "../uploads/";
        // Buat nama file yang unik untuk menghindari menimpa file yang ada
        $file_extension = pathinfo($_FILES["image"]["name"], PATHINFO_EXTENSION);
        $target_file = $target_dir . uniqid('img_', true) . '.' . $file_extension;
        
        // Pindahkan file yang di-upload
        if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
            $image = "uploads/" . basename($target_file);
        } else {
            $upload_error = "Maaf, terjadi kesalahan saat memindahkan file Anda. Kemungkinan besar karena masalah perizinan (permission) pada folder 'uploads'.";
        }
    } elseif (isset($_FILES['image']) && $_FILES['image']['error'] != UPLOAD_ERR_NO_FILE) {
        // Tangani error upload lainnya
        switch ($_FILES['image']['error']) {
            case UPLOAD_ERR_INI_SIZE:
                $upload_error = "File terlalu besar (melebihi 'upload_max_filesize' di php.ini).";
                break;
            case UPLOAD_ERR_FORM_SIZE:
                $upload_error = "File terlalu besar (melebihi MAX_FILE_SIZE di form).";
                break;
            case UPLOAD_ERR_PARTIAL:
                $upload_error = "File hanya ter-upload sebagian.";
                break;
            case UPLOAD_ERR_NO_TMP_DIR:
                $upload_error = "Folder temporary tidak ditemukan.";
                break;
            case UPLOAD_ERR_CANT_WRITE:
                $upload_error = "Gagal menulis file ke disk (kemungkinan masalah perizinan).";
                break;
            default:
                $upload_error = "Terjadi error upload yang tidak diketahui. Kode Error: " . $_FILES['image']['error'];
                break;
        }
    }

    // Jika ada error upload, tampilkan dan hentikan proses
    if ($upload_error) {
        die($upload_error); // Hentikan script dan tampilkan error
    } 
        
    // Lanjutkan ke database
    $sql = "INSERT INTO articles (title, content, image) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($sql);
    if ($stmt === false) {
        // Tampilkan error jika prepare statement gagal
        die("Error saat menyiapkan statement database: " . $conn->error);
    }
    
    $stmt->bind_param("sss", $title, $content, $image);
    
    if ($stmt->execute()) {
        // Jika berhasil, redirect
        header("location: index.php");
        exit;
    } else {
        // Jika eksekusi gagal, tampilkan error
        die("Error saat menyimpan ke database: " . $stmt->error);
    }
    $stmt->close();
}

// Proses Hapus Artikel
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $id = $_GET['id'];
    $sql = "DELETE FROM articles WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    header("location: index.php"); // Refresh halaman
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="../style.css">
    <script src="https://cdn.tiny.cloud/1/3bx212pzgp16ul1t0k2ef6ea9o75798u27si14d3j73ef4yq/tinymce/5/tinymce.min.js" referrerpolicy="origin"></script>
    <style>
        main { padding: 2rem; }
        .admin-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; }
        .admin-header h2 { font-family: 'Playfair Display', serif; color: #b95c50; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 1rem; border: 1px solid #ddd; text-align: left; }
        th { background-color: #f2f2f2; }
        .actions a { margin-right: 10px; text-decoration: none; }
        .tambah-form { background: #f9f9f9; padding: 2rem; border-radius: 8px; margin-top: 2rem; }
    </style>
</head>
<body>
    <main>
        <div class="admin-header">
            <h2>Manajemen Artikel</h2>
            <div>
                <a href="../index.html" class="contact-button" style="margin-right: 10px;">Beranda</a>
                <a href="portfolio_admin.php" class="contact-button" style="margin-right: 10px;">Kelola Portfolio</a>
                <a href="logout.php" class="contact-button">Logout</a>
            </div>
        </div>

        <h3>Daftar Artikel</h3>
        <table>
            <thead>
                <tr>
                    <th>Judul</th>
                    <th>Tanggal</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $sql = "SELECT id, title, created_at FROM articles ORDER BY created_at DESC";
                $result = $conn->query($sql);
                if ($result->num_rows > 0) {
                    while($row = $result->fetch_assoc()) {
                        echo "<tr>";
                        echo "<td>" . htmlspecialchars($row['title']) . "</td>";
                        echo "<td>" . date('d M Y', strtotime($row['created_at'])) . "</td>";
                        echo "<td class='actions'>";
                        echo "<a href='edit.php?id=" . $row['id'] . "'>Edit</a>";
                        echo "<a href='index.php?action=delete&id=" . $row['id'] . "' onclick='return confirm(\"Apakah Anda yakin ingin menghapus artikel ini?\");'>Hapus</a>";
                        echo "</td>";
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='3'>Belum ada artikel.</td></tr>";
                }
                ?>
            </tbody>
        </table>

        <div class="tambah-form">
            <h3>Tambah Artikel Baru</h3>
            <form action="index.php" method="post" enctype="multipart/form-data" class="contact-form">
                <div class="form-group">
                    <label for="title">Judul</label>
                    <input type="text" id="title" name="title" required>
                </div>
                <div class="form-group full-width">
                    <label for="content">Konten</label>
                    <textarea id="content" name="content" rows="10"></textarea>
                </div>
                <div class="form-group">
                    <label for="image">Gambar</label>
                    <input type="file" id="image" name="image">
                </div>
                <button type="submit" name="tambah_artikel" class="contact-button">Tambah Artikel</button>
            </form>
        </div>
    </main>
    <script>
        tinymce.init({
            selector: 'textarea#content',
            plugins: 'advlist autolink lists link image charmap print preview hr anchor pagebreak',
            toolbar_mode: 'floating',
        });
    </script>
</body>
</html>