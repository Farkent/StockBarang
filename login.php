<?php
require 'function.php';

if(isset($_POST['login'])){
    $email = strtolower(trim($_POST['email']));
    $password = $_POST['password'];

    $cekdatabase = mysqli_query($conn, 
        "SELECT * FROM login WHERE TRIM(LOWER(email))='$email'"
    );

    $data = mysqli_fetch_array($cekdatabase); // ✅ PASTIKAN INI ADA

    if($data){
        if($password == $data['password']){
            $_SESSION['log'] = true;
            header('location:index.php');
            exit;
        } else {
            $error = "Password salah";
        }
    } else {
        $error = "Email tidak ditemukan";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8" />
        <meta http-equiv="X-UA-Compatible" content="IE=edge" />
        <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
        <meta name="description" content="" />
        <meta name="author" content="" />
        <title>Login</title>
        <link href="css/styles.css" rel="stylesheet" />
        <script src="https://use.fontawesome.com/releases/v6.3.0/js/all.js" crossorigin="anonymous"></script>
    </head>
    <style>
    .login-card {
        backdrop-filter: blur(10px);
        background: rgba(255,255,255,0.9);
        border-radius: 15px;
    }
    </style>
    <body style="background: linear-gradient(135deg, #4e73df, #1cc88a); height:100vh;">
        <div id="layoutAuthentication">
            <div id="layoutAuthentication_content">
                <main>
                    <div class="container">
                        <div class="row justify-content-center">
                            <div class="col-lg-5">
                                <h2 class="text-center text-white mb-4">ADHEM TEKNIK</h2>
                                <div class="card login-card shadow-lg border-0 mt-5">
                                    <div class="card-header"><h3 class="text-center font-weight-light my-4">Login</h3></div>
                                    <div class="card-body">

                                        <?php if(isset($error)) : ?>
                                        <div class="alert alert-danger text-center">
                                            <?= $error; ?>
                                        </div>
                                        <?php endif; ?>

                                        <form method="post">
                                            <div class="form-floating mb-3">
                                                <input class="form-control" name="email" type="email" required>
                                                <label>Email address</label>
                                            </div>

                                            <div class="form-floating mb-3">
                                                <input class="form-control" name="password" type="password" required>
                                                <label>Password</label>
                                            </div>

                                            <button class="btn btn-primary w-100" name="login" id="btnLogin">
                                                <span id="textLogin">
                                                    <i class="fas fa-sign-in-alt"></i> Login
                                                </span>
                                                <span id="loadingLogin" class="d-none">
                                                    <span class="spinner-border spinner-border-sm"></span> Loading...
                                                </span>
                                            </button>
                                        </form>

                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </main>
            </div>
        </div>
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
        <script src="js/scripts.js"></script>
    </body>
</html>
