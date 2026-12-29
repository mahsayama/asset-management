<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Asset Flow</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f0f2f5;
            -webkit-font-smoothing: antialiased; 
        }

        .bg-login-image {
             background: linear-gradient(135deg, #dce9f9 0%, #eef4fd 100%);
        }

        .login-card {
            border: none;
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(50, 50, 93, 0.1), 0 5px 15px rgba(0, 0, 0, 0.07);
            overflow: hidden;
            max-width: 900px;
            width: 95%;
            margin: auto;
        }
        
        .input-group {
            display: flex;
            flex-wrap: nowrap;
            align-items: stretch;
            position: relative;
        }

        .login-card input:not([type="checkbox"]) {
            flex: 1 1 auto; 
            width: 1%; 
            min-width: 0;
            border: 1px solid #e1e5e9;
            border-left: none; 
            padding: 0.8rem 1rem;
            border-radius: 0 10px 10px 0; 
            outline: none;
            background-color: #f8f9fa; 
            color: #495057;
            transition: all 0.3s ease;
            font-size: 0.95rem;
        }

        .login-card input:not([type="checkbox"]):focus {
            background-color: #fff;
            border-color: #4e73df;
            box-shadow: none;
        }
        
        .input-group-text {
            background-color: #f8f9fa;
            border: 1px solid #e1e5e9;
            border-right: none;
            border-radius: 10px 0 0 10px;
            color: #adb5bd;
            display: flex;
            align-items: center;
            padding-left: 15px;
            padding-right: 15px;
        }

        .toggle-password {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #adb5bd;
            z-index: 10;
            font-size: 1.2rem;
            transition: color 0.2s;
        }
        .toggle-password:hover {
            color: #4e73df;
        }

        .btn-primary {
            padding: 0.8rem;
            border-radius: 10px;
            font-weight: 600;
            background-color: #4e73df;
            border: none;
            margin-top: 10px;
        }

        .btn-primary:hover {
            background-color: #375acf;
        }

        h4 {
            letter-spacing: -0.5px;
            font-weight: 700;
        }

        .logo-wrapper {
            width: 85px;
            height: 85px;
            background-color: #eef4fd;
            border-radius: 18px;
            margin: 0 auto 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 12px rgba(78, 115, 223, 0.1);
        }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</head>
<body>

    <section class="vh-100 d-flex align-items-center justify-content-center py-4">
        <div class="card login-card">
            <div class="row g-0">
                <div class="col-md-6 bg-login-image d-none d-md-flex align-items-center justify-content-center p-5">
                    <div class="text-center">
                        <i class="bi bi-box-seam text-primary" style="font-size: 6rem;"></i>
                        <h4 class="text-dark mb-1 mt-3">Asset Flow</h4>
                        <p class="text-muted small">IS Division</p>
                    </div>
                </div>

                <div class="col-md-6 bg-white p-5 d-flex align-items-center">
                    <div class="w-100">
                        <div class="text-center mb-4">
                            <div class="logo-wrapper">
                                <i class="bi bi-box-seam-fill text-primary" style="font-size: 3.2rem;"></i>
                            </div>
                            <h4 class="text-dark">Welcome Back!</h4>
                            <p class="text-muted small">Login to manage your assets</p>
                        </div>

                        <form action="<?php echo base_url('login'); ?>" method="POST">
                            <?php echo csrf_field(); ?>
                            <?php 
                                $err_msg = !empty($error) ? $error : session()->getFlashdata('error');
                            ?>
                            <?php if (!empty($err_msg)): ?>
                                <div class="alert alert-danger alert-dismissible fade show shadow-sm border-0 mb-4" role="alert" style="border-radius: 10px;">
                                    <div class="d-flex align-items-center">
                                        <i class="bi bi-exclamation-triangle-fill fs-5 me-2"></i>
                                        <div>
                                            <small class="fw-bold d-block">Login Gagal!</small>
                                            <small><?php echo htmlspecialchars($err_msg); ?></small>
                                        </div>
                                    </div>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                                </div>
                            <?php endif; ?>

                            <div class="mb-3">
                                <label class="form-label text-muted small fw-semibold">Email</label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="bi bi-envelope"></i>
                                    </span>
                                    <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($email); ?>" placeholder="nama@perusahaan.com" autocomplete="username" required autofocus>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label text-muted small fw-semibold">Password</label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="bi bi-lock"></i>
                                    </span>
                                    <input type="password" name="password" id="id_password" class="form-control" placeholder="Password" required>
                                    <i class="bi bi-eye-slash toggle-password" id="togglePasswordIcon"></i>
                                </div>
                            </div>

                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <div class="form-check">
                                    <input type="checkbox" class="form-check-input" id="remember" name="remember">
                                    <label class="form-check-label small text-muted" for="remember">Ingat saya</label>
                                </div>                            
                            </div>
                            
                            <button type="submit" class="btn btn-primary w-100 shadow-sm">
                                Login Now
                            </button>

                            <div class="text-center mt-4 small text-muted">
                                Belum punya akun? <a href="#" class="text-decoration-none fw-semibold">Hubungi Admin IT</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <script>
        const togglePassword = document.querySelector('#togglePasswordIcon');
        const passwordField = document.querySelector('#id_password');

        if (togglePassword && passwordField) {
            togglePassword.addEventListener('click', function () {
                const type = passwordField.getAttribute('type') === 'password' ? 'text' : 'password';
                passwordField.setAttribute('type', type);
                
                this.classList.toggle('bi-eye');
                this.classList.toggle('bi-eye-slash');
            });
        }
    </script>

</body>
</html>
