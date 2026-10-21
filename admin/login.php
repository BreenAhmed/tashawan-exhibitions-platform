<?php
session_start();
require_once '../includes/config.php';

// ئەگەر پێشتر لۆگین کرابوو
if(isset($_SESSION['admin_logged_in'])) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    // پشکنینی داتاکان لە داتابەیس
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        header('Location: index.php');
        exit;
    } else {
        $error = 'ناوی بەکارهێنەر یان وشەی نهێنی هەڵەیە';
    }
}
?>

<!DOCTYPE html>
<html dir="rtl" lang="ku">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>چوونە ژوورەوە - بەڕێوەبردن</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css" rel="stylesheet">
    <!-- زیادکردنی فۆنتی Rabar -->
    <link href='https://mstafanahro.github.io/kurddoblazh/rabar.css' rel='stylesheet'/>
    <style>
        :root {
            --primary-color: #08194D;
            --secondary-color: #ffffff;
            --bg-color: #f8f9fa;
            --card-radius: 12px;
            --card-shadow: 0 2px 4px rgba(0,0,0,0.1);
            --font-primary: 'Rabar', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }

        body {
            background: linear-gradient(135deg, #08194D, #ffffff);
            min-height: 100vh;
            display: flex;
            align-items: center;
            font-family: var(--font-primary) !important;
        }

        .login-container {
            max-width: 400px;
            margin: 20px auto;
            padding: 30px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }

        .login-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .login-header img {
            width: 80px;
            height: 80px;
            margin-bottom: 20px;
            border-radius: 50%;
            padding: 3px;
            background: linear-gradient(45deg, #08194D, #ffffff);
        }

        .login-header h2 {
            font-family: var(--font-primary);
            font-weight: 600;
            color: #333;
            margin-bottom: 10px;
        }

        .login-header p {
            font-family: var(--font-primary);
            color: #666;
        }

        .form-label {
            font-family: var(--font-primary);
            font-weight: 500;
            color: #555;
        }

        .form-control {
            padding: 12px;
            border-radius: 8px;
            border: 1px solid #e0e0e0;
            transition: all 0.3s ease;
            font-family: var(--font-primary);
        }

        .form-control:focus {
            border-color: #08194D;
            box-shadow: 0 0 0 0.2rem rgba(8,25,77,0.25);
        }

        .input-group-text {
            background: transparent;
            border: none;
            padding-right: 0;
        }

        .btn-primary {
            background: linear-gradient(135deg, #08194D, #ffffff);
            border: none;
            padding: 12px;
            font-weight: 500;
            transition: all 0.3s ease;
            font-family: var(--font-primary);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(8,25,77,0.3);
        }

        .alert {
            border-radius: 8px;
            border: none;
            font-family: var(--font-primary);
        }

        .btn-outline-secondary {
            border-color: #e0e0e0;
            color: #666;
        }

        .btn-outline-secondary:hover {
            background-color: #f8f9fa;
            border-color: #08194D;
            color: #08194D;
        }

        /* بۆ مۆبایل */
        @media (max-width: 576px) {
            .login-container {
                margin: 15px;
                padding: 20px;
            }

            .login-header img {
                width: 60px;
                height: 60px;
            }

            .login-header h2 {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="login-container">
            <div class="login-header">
                <img src="../image/icon.jpg" alt="Logo">
                <h2>چوونە ژوورەوە</h2>
                <p class="text-muted">تکایە زانیارییەکانت داخڵ بکە</p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <form method="post">
                <div class="mb-3">
                    <label for="username" class="form-label">
                        <i class="bi bi-person me-2"></i>
                        ناوی بەکارهێنەر
                    </label>
                    <input type="text" class="form-control" id="username" name="username" required>
                </div>
                <div class="mb-4">
                    <label for="password" class="form-label">
                        <i class="bi bi-lock me-2"></i>
                        وشەی نهێنی
                    </label>
                    <div class="input-group">
                        <input type="password" class="form-control" id="password" name="password" required>
                        <button class="btn btn-outline-secondary toggle-password" type="button">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-box-arrow-in-right me-2"></i>
                    چوونە ژوورەوە
                </button>
            </form>
        </div>
    </div>

    <script>
        // نیشاندان/شاردنەوەی وشەی نهێنی
        document.querySelector('.toggle-password').addEventListener('click', function() {
            const input = document.getElementById('password');
            const icon = this.querySelector('i');
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('bi-eye');
                icon.classList.add('bi-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('bi-eye-slash');
                icon.classList.add('bi-eye');
            }
        });
    </script>
</body>
</html>