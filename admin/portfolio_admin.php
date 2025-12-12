<?php
session_start();
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("location: login.php");
    exit;
}
require '../config.php';

// Proses Tambah Portfolio
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['tambah_portfolio'])) {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $image = '';
    $upload_error = '';

    if (isset($_FILES['image']) && $_FILES['image']['error'] == UPLOAD_ERR_OK) {
        $target_dir = "../uploads/";
        $file_extension = pathinfo($_FILES["image"]["name"], PATHINFO_EXTENSION);
        $target_file = $target_dir . uniqid('portfolio_img_', true) . '.' . $file_extension;
        
        if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
            $image = "uploads/" . basename($target_file);
        } else {
            $upload_error = "Maaf, terjadi kesalahan saat memindahkan file gambar portfolio Anda. Kemungkinan besar karena masalah perizinan (permission) pada folder 'uploads'.";
        }
    } elseif (isset($_FILES['image']) && $_FILES['image']['error'] != UPLOAD_ERR_NO_FILE) {
        switch ($_FILES['image']['error']) {
            case UPLOAD_ERR_INI_SIZE:
                $upload_error = "File gambar portfolio terlalu besar (melebihi 'upload_max_filesize' di php.ini).";
                break;
            case UPLOAD_ERR_FORM_SIZE:
                $upload_error = "File gambar portfolio terlalu besar (melebihi MAX_FILE_SIZE di form).";
                break;
            case UPLOAD_ERR_PARTIAL:
                $upload_error = "File gambar portfolio hanya ter-upload sebagian.";
                break;
            case UPLOAD_ERR_NO_TMP_DIR:
                $upload_error = "Folder temporary tidak ditemukan untuk upload gambar portfolio.";
                break;
            case UPLOAD_ERR_CANT_WRITE:
                $upload_error = "Gagal menulis file gambar portfolio ke disk (mungkin masalah perizinan).";
                break;
            default:
                $upload_error = "Terjadi error upload gambar portfolio yang tidak diketahui. Kode Error: " . $_FILES['image']['error'];
                break;
        }
    }

    if ($upload_error) {
        die($upload_error);
    } 
        
    $sql = "INSERT INTO portfolio (title, description, image) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($sql);
    if ($stmt === false) {
        die("Error saat menyiapkan statement database untuk portfolio: " . $conn->error);
    }
    
    $stmt->bind_param("sss", $title, $description, $image);
    
    if ($stmt->execute()) {
        header("location: portfolio_admin.php");
        exit;
    } else {
        die("Error saat menyimpan portfolio ke database: " . $stmt->error);
    }
    $stmt->close();
}

// Proses Hapus Portfolio
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $id = $_GET['id'];
    
    // Ambil nama file gambar sebelum menghapus record
    $sql_select_image = "SELECT image FROM portfolio WHERE id = ?";
    $stmt_select_image = $conn->prepare($sql_select_image);
    $stmt_select_image->bind_param("i", $id);
    $stmt_select_image->execute();
    $stmt_select_image->bind_result($image_to_delete);
    $stmt_select_image->fetch();
    $stmt_select_image->close();

    // Hapus record dari database
    $sql_delete = "DELETE FROM portfolio WHERE id = ?";
    $stmt_delete = $conn->prepare($sql_delete);
    $stmt_delete->bind_param("i", $id);
    $stmt_delete->execute();
    $stmt_delete->close();

    // Hapus file gambar dari server jika ada
    if (!empty($image_to_delete) && file_exists('../' . $image_to_delete)) {
        unlink('../' . $image_to_delete);
    }

    header("location: portfolio_admin.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Admin Portfolio</title>
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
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
            <h2>Manajemen Portfolio</h2>
            <div>
                <a href="../index.html" class="contact-button">Beranda</a>
                <a href="logout.php" class="contact-button" style="margin-left: 1rem;">Logout</a>
            </div>
        </div>

        <h3>Daftar Portfolio</h3>
        <table>
            <thead>
                <tr>
                    <th>Judul</th>
                    <th>Gambar</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $sql = "SELECT id, title, image FROM portfolio ORDER BY id DESC";
                $result = $conn->query($sql);
                if ($result->num_rows > 0) {
                    while($row = $result->fetch_assoc()) {
                        echo "<tr>";
                        echo "<td>" . htmlspecialchars($row['title']) . "</td>";
                        echo "<td>";
                        if (!empty($row['image'])) {
                            echo "<img src='../" . htmlspecialchars($row['image']) . "' alt='" . htmlspecialchars($row['title']) . "' style='width: 100px; height: auto;'>";
                        } else {
                            echo "Tidak ada gambar";
                        }
                        echo "</td>";
                        echo "<td class='actions'>";
                        echo "<a href='edit_portfolio.php?id=" . $row['id'] . "'>Edit</a>"; // Edit page not yet created
                        echo "<a href='portfolio_admin.php?action=delete&id=" . $row['id'] . "' onclick='return confirm(\"Apakah Anda yakin ingin menghapus item portfolio ini?\");'>Hapus</a>";
                        echo "</td>";
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='3'>Belum ada item portfolio.</td></tr>";
                }
                ?>
            </tbody>
        </table>

        <div class="tambah-form">
            <h3>Tambah Item Portfolio Baru</h3>
            <form action="portfolio_admin.php" method="post" enctype="multipart/form-data" class="contact-form">
                <div class="form-group">
                    <label for="title">Judul</label>
                    <input type="text" id="title" name="title" required>
                </div>
                <div class="form-group full-width">
                    <label for="description">Deskripsi</label>
                    <textarea id="description" name="description" rows="10"></textarea>
                </div>
                <div class="form-group">
                    <label for="image">Gambar</label>
                    <input type="file" id="image" name="image">
                </div>
                <button type="submit" name="tambah_portfolio" class="contact-button">Tambah Portfolio</button>
            </form>
        </div>
    </main>
    <script>
        tinymce.init({
            selector: 'textarea#description',
            plugins: 'advlist autolink lists link image charmap print preview hr anchor pagebreak',
            toolbar_mode: 'floating',
        });
    </script>
</body>
</html>
