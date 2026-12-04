<?php
session_start();

//membuat koneksi ke database
require_once __DIR__ . '/db.php'; // koneksi database (dibaca dari env Railway)


//Menambah barang baru
if (isset($_POST['addnewbarang'])) {
    $namabarang = $_POST['namabarang'];
    $deskripsi = $_POST['deskripsi'];
    $stock = $_POST['stock'];

    //soal gambar
    $allowed_extension = array('png', 'jpg', 'jpeg');
    $nama = $_FILES['file']['name']; //ngambil nama gambar
    $dot = explode('.', $nama);
    $ekstensi = strtolower(end($dot)); //ngambil exstensinya
    $ukuran = $_FILES['file']['size']; //ngambil size filenya
    $file_tmp = $_FILES['file']['tmp_name']; //ngambil lokasi filenya

    //penamaan file -> enkripsi
    $image = md5(uniqid($nama, true) . time()) . '.' . $ekstensi; //menggabungkan nama file yg dienkripsi dgn ekstensinya

    //validasi udah ada atau belum
    $cek = mysqli_query($conn, "select * from stock where namabarang='$namabarang'");
    $hitung = mysqli_num_rows($cek);

    if ($hitung < 1) {

    if($nama != ''){

        if (in_array($ekstensi, $allowed_extension)) {
            if ($ukuran < 15000000) {

                if (!move_uploaded_file($file_tmp, __DIR__ . '/images/' . $image)) {
                    error_log('Failed to save uploaded stock image.');
                    echo "<script>alert('Gambar gagal disimpan. Cek penyimpanan gambar di server.');window.location.href='index.php';</script>";
                    exit;
                }

                $addtotable = mysqli_query($conn, 
                "INSERT INTO stock (namabarang, deskripsi, stock, image) 
                VALUES ('$namabarang','$deskripsi','$stock','$image')");

            } else {
                echo "<script>alert('Ukuran terlalu besar');window.location.href='index.php';</script>";
            }

        } else {
            echo "<script>alert('File harus png/jpg/jpeg');window.location.href='index.php';</script>";
        }

    } else {
        // TANPA GAMBAR
        $addtotable = mysqli_query($conn, 
        "INSERT INTO stock (namabarang, deskripsi, stock) 
        VALUES ('$namabarang','$deskripsi','$stock')");
    }

    header('location:index.php');
        } else {
            echo "<script>alert('Barang sudah ada. Gunakan Edit untuk mengganti gambar.');window.location.href='index.php';</script>";
            exit;
        }
}

// Memperbarui data barang dan mengganti gambar bila ada file baru
if (isset($_POST['updatebarang'])) {
        $idb = (int)($_POST['idb'] ?? 0);
        $namabarang = trim($_POST['namabarang'] ?? '');
        $deskripsi = trim($_POST['deskripsi'] ?? '');
        $upload = $_FILES['file'] ?? null;
        $newImage = null;
        $oldImage = '';

        if ($idb < 1 || $namabarang === '' || $deskripsi === '') {
            echo "<script>alert('Data barang tidak valid.');window.location.href='index.php';</script>";
            exit;
        }

        if ($upload && $upload['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($upload['error'] !== UPLOAD_ERR_OK) {
                echo "<script>alert('Upload gambar gagal. Coba pilih file lagi.');window.location.href='index.php';</script>";
                exit;
            }

            $extension = strtolower(pathinfo($upload['name'], PATHINFO_EXTENSION));
            if (!in_array($extension, array('png', 'jpg', 'jpeg'), true)) {
                echo "<script>alert('File harus PNG, JPG, atau JPEG.');window.location.href='index.php';</script>";
                exit;
            }

            if ($upload['size'] >= 15000000) {
                echo "<script>alert('Ukuran gambar terlalu besar.');window.location.href='index.php';</script>";
                exit;
            }

            $newImage = bin2hex(random_bytes(16)) . '.' . $extension;
            if (!move_uploaded_file($upload['tmp_name'], __DIR__ . '/images/' . $newImage)) {
                error_log('Failed to save updated stock image.');
                echo "<script>alert('Gambar gagal disimpan. Cek penyimpanan gambar di server.');window.location.href='index.php';</script>";
                exit;
            }

            $select = $conn->prepare('SELECT image FROM stock WHERE idbarang = ?');
            $select->bind_param('i', $idb);
            $select->execute();
            $select->bind_result($oldImage);
            $select->fetch();
            $select->close();
        }

        if ($newImage !== null) {
            $update = $conn->prepare('UPDATE stock SET namabarang = ?, deskripsi = ?, image = ? WHERE idbarang = ?');
            $update->bind_param('sssi', $namabarang, $deskripsi, $newImage, $idb);
        } else {
            $update = $conn->prepare('UPDATE stock SET namabarang = ?, deskripsi = ? WHERE idbarang = ?');
            $update->bind_param('ssi', $namabarang, $deskripsi, $idb);
        }

        $update->execute();
        $update->close();

        if ($newImage !== null && $oldImage !== '' && basename($oldImage) === $oldImage) {
            $oldImagePath = __DIR__ . '/images/' . $oldImage;
            if (is_file($oldImagePath) && !unlink($oldImagePath)) {
                error_log('Failed to remove replaced stock image.');
            }
        }

        header('Location: index.php');
        exit;
}

// barangmasuk
if(isset($_POST['barangmasuk'])){
    $barangnya = $_POST['barangnya'];
    $penerima = $_POST['penerima'];
    $qty = $_POST['qty'];

    $data = mysqli_fetch_array(mysqli_query($conn,
    "SELECT * FROM stock WHERE idbarang='$barangnya'"));

    $stockbaru = $data['stock'] + $qty;

    mysqli_query($conn,
    "INSERT INTO masuk (idbarang, keterangan, qty)
    VALUES ('$barangnya','$penerima','$qty')");

    mysqli_query($conn,
    "UPDATE stock SET stock='$stockbaru'
    WHERE idbarang='$barangnya'");

    header('location:masuk.php');
}

//Hapus barang dari stock
if (isset($_POST['hapusbarang'])) {
    $idb = $_POST['idb']; //idbaarang

    $gambar = mysqli_query($conn, "select * from stock where idbarang='$idb'");
    $get = mysqli_fetch_array($gambar);
    $img = 'images/' . $get['image'];
    unlink($img);

    $hapus = mysqli_query($conn, "delete from stock where idbarang='$idb'");
    if ($hapus) {
        header('location:index.php');
    } else {
        echo 'Gagal';
        header('location:index.php');
    }
}
;



//Mengubah data barang masuk
if (isset($_POST['updatebarangmasuk'])) {
    $idb = $_POST['idb'];
    $idm = $_POST['idm'];
    $deskripsi = $_POST['keterangan'];
    $qty = $_POST['qty'];

    $lihatstock = mysqli_query($conn, "select * from stock where idbarang='$idb'");
    $stocknya = mysqli_fetch_array($lihatstock);
    $stockskrg = $stocknya['stock'];

    $qtyskrg = mysqli_query($conn, "select * from masuk where idmasuk='$idm'");
    $qtynya = mysqli_fetch_array($qtyskrg);
    $qtyskrg = $qtynya['qty'];

    if ($qty > $qtyskrg) {
        $selisih = $qty - $qtyskrg;
        $kurangin = $stockskrg + $selisih;
        $kurangistocknya = mysqli_query($conn, "update stock set stock='$kurangin' where idbarang='$idb'");
        $updatenya = mysqli_query($conn, "update masuk set qty='$qty', keterangan='$deskripsi' where idmasuk='$idm'");
        if ($kurangistocknya && $updatenya) {
            header('location:masuk.php');
        } else {
            echo 'Gagal';
            header('location:masuk.php');
        }

    } else {
        $selisih = $qtyskrg - $qty;
        $kurangin = $stockskrg - $selisih;
        $kurangistocknya = mysqli_query($conn, "update stock set stock='$kurangin' where idbarang='$idb'");
        $updatenya = mysqli_query($conn, "update masuk set qty='$qty', keterangan='$deskripsi' where idmasuk='$idm'");
        if ($kurangistocknya && $updatenya) {
            header('location:masuk.php');
        } else {
            echo 'Gagal';
            header('location:masuk.php');
        }
    }
}
;

// barang keluar
if(isset($_POST['addbarangkeluar'])){
    $barangnya = $_POST['barangnya'];
    $penerima = $_POST['penerima'];
    $qty = $_POST['qty'];

    // ambil stok sekarang
    $data = mysqli_fetch_array(mysqli_query($conn,
    "SELECT * FROM stock WHERE idbarang='$barangnya'"));

    $stocksekarang = $data['stock'];

    if($stocksekarang >= $qty){
        $stockbaru = $stocksekarang - $qty;

        mysqli_query($conn,
        "INSERT INTO keluar (idbarang, penerima, qty)
        VALUES ('$barangnya','$penerima','$qty')");

        mysqli_query($conn,
        "UPDATE stock SET stock='$stockbaru'
        WHERE idbarang='$barangnya'");

        header('location:keluar.php');
    } else {
        echo "<script>alert('Stock tidak cukup');window.location.href='keluar.php';</script>";
    }
}


//Menghapus barang masuk
if (isset($_POST['hapusbarangmasuk'])) {
    $idb = $_POST['idb'];
    $qty = $_POST['kty'];
    $idm = $_POST['idm'];

    $getdatastock = mysqli_query($conn, "select * from stock where idbarang='$idb'");
    $data = mysqli_fetch_array($getdatastock);
    $stok = $data['stock'];

    $selisih = $stok - $qty;

    $update = mysqli_query($conn, "update stock set stock='$selisih' where idbarang='$idb'");
    $hapusdata = mysqli_query($conn, "delete from masuk where idmasuk='$idm'");

    if ($update && $hapusdata) {
        header('location:masuk.php');
    } else {
        header('location:masuk.php');
    }

}
;



//Mengubah data barang keluar
if (isset($_POST['updatebarangkeluar'])) {
    $idb = $_POST['idb'];
    $idk = $_POST['idk'];
    $penerima = $_POST['penerima'];
    $qty = $_POST['qty']; //qty baru inputan user

    //mengambil stok barang saat ini
    $lihatstock = mysqli_query($conn, "select * from stock where idbarang='$idb'");
    $stocknya = mysqli_fetch_array($lihatstock);
    $stockskrg = $stocknya['stock'];

    //qty barang keluar saat ini
    $qtyskrg = mysqli_query($conn, "select * from keluar where idkeluar='$idk'");
    $qtynya = mysqli_fetch_array($qtyskrg);
    $qtyskrg = $qtynya['qty'];

    if ($qty > $qtyskrg) {
        $selisih = $qty - $qtyskrg;
        $kurangin = $stockskrg - $selisih;

        if ($selisih <= $stockskrg) {
            $kurangistocknya = mysqli_query($conn, "update stock set stock='$kurangin' where idbarang='$idb'");
            $updatenya = mysqli_query($conn, "update keluar set qty='$qty', penerima='$penerima' where idkeluar='$idk'");
            if ($kurangistocknya && $updatenya) {
                header('location:keluar.php');
            } else {
                echo 'Gagal';
                header('location:keluar.php');
            }
            //stock cukup, keluarin stock
            //update table keluar, stock
        } else {
            echo '
            <script>alert("stock tidak mencukupi");
            window.location.href="keluar.php";
            </script>
            ';
            //stocknya ga cukup
            //alert gagal
        }



    } else {
        $selisih = $qtyskrg - $qty;
        $kurangin = $stockskrg + $selisih;
        $kurangistocknya = mysqli_query($conn, "update stock set stock='$kurangin' where idbarang='$idb'");
        $updatenya = mysqli_query($conn, "update keluar set qty='$qty', penerima='$penerima' where idkeluar='$idk'");
        if ($kurangistocknya && $updatenya) {
            header('location:keluar.php');
        } else {
            echo 'Gagal';
            header('location:keluar.php');
        }
    }
}
;


//Menghapus barang keluar
if (isset($_POST['hapusbarangkeluar'])) {
    $idb = $_POST['idb'];
    $qty = $_POST['kty'];
    $idk = $_POST['idk'];

    $getdatastock = mysqli_query($conn, "select * from stock where idbarang='$idb'");
    $data = mysqli_fetch_array($getdatastock);
    $stok = $data['stock'];

    $selisih = $stok + $qty;

    $update = mysqli_query($conn, "update stock set stock='$selisih' where idbarang='$idb'");
    $hapusdata = mysqli_query($conn, "delete from keluar where idkeluar='$idk'");

    if ($update && $hapusdata) {
        header('location:keluar.php');
    } else {
        header('location:keluar.php');
    }

};


// menambah admin baru
if(isset($_POST['addadmin'])){
    $email = $_POST['email'];
    $password = $_POST['password'];

    $queryinsert = mysqli_query($conn, "INSERT INTO login (email, password) VALUES ('$email', '$password')");

    if($queryinsert){
    // jika berhasil
    header('location:admin.php');
    } else {
    // jika gagal insert ke database
    header('location:admin.php');
    }
}

// edit data admin
if(isset($_POST['updateadmin'])){
    $emailbaru = $_POST['emailadmin'];
    $passwordbaru = $_POST['passwordbaru'];
    $idnya = $_POST['id'];

    $queryupdate = mysqli_query($conn, "UPDATE login SET email='$emailbaru', password='$passwordbaru' WHERE iduser='$idnya'");

    if($queryupdate){
        header('location:admin.php');
    } else {
        header('location:admin.php');
    }
}

// hapus admin
if(isset($_POST['hapusadmin'])){
    $id = $_POST['id'];

    $querydelete = mysqli_query($conn, "DELETE FROM login WHERE iduser='$id'");

    if($querydelete){
        header('location:admin.php');
    } else {
        header('location:admin.php');
    }
}

?>