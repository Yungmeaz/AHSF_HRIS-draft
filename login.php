<?php
session_start();

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/activity_logger.php';

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {

        $error = 'Please enter your username and password.';

    } else {

        $stmt = $conn->prepare(
            "SELECT id, username, password_hash, role,
                    employee_id, must_change_password
             FROM users
             WHERE username = ?
             LIMIT 1"
        );

        if (!$stmt) {
            error_log('HRIS login query preparation failed.');
            http_response_code(500);
            exit('A system error occurred. Please try again later.');
        }

        $stmt->bind_param("s", $username);
        $stmt->execute();

        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        $stmt->close();

        if (
            $user &&
            password_verify($password, $user['password_hash'])
        ) {

            // ------------------------------------------------------------------
            // Organization WiFi IP restriction (staff only)
            // Add the public or local IP address(es) of your organization WiFi here.
            // Example: '192.168.1.1' or '102.89.xxx.xxx'
            // ------------------------------------------------------------------
            $allowed_ips = [
                '192.168.1.1',          // <-- Replace with your organization WiFi IP
                // '192.168.1.0/24',    // Optional: whole subnet (uncomment if needed)
            ];

            $client_ip = $_SERVER['REMOTE_ADDR'] ?? '';

            // Optional: also check X-Forwarded-For if you are behind a proxy
            if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
                $forwarded = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
                $client_ip = trim($forwarded[0]);
            }
/*
            $staff_roles = ['employee', 'supervisor'];

            if (in_array($user['role'], $staff_roles, true)) {
                $ip_allowed = false;

                foreach ($allowed_ips as $allowed) {
                    if (strpos($allowed, '/') !== false) {
                        // Simple CIDR check for /24 style (optional)
                        list($subnet, $mask) = explode('/', $allowed);
                        if ((ip2long($client_ip) & ~((1 << (32 - (int)$mask)) - 1)) === ip2long($subnet)) {
                            $ip_allowed = true;
                            break;
                        }
                    } elseif ($client_ip === $allowed) {
                        $ip_allowed = true;
                        break;
                    }
                }

                if (!$ip_allowed) {
                    $error = 'Login is only allowed when connected to the organization WiFi. Your current IP: ' . htmlspecialchars($client_ip);
                    // Do not create session
                } else {
                    // IP is allowed — continue with normal login below
                }
            }
*/
            if ($error === '') {

            $allowed_roles = [
                'admin',
                'hr',
                'finance',
                'supervisor',
                'viewer',
                'employee',
                'management'
            ];

            if (!in_array($user['role'], $allowed_roles, true)) {

                $error = 'Your account role is not recognized. Please contact the system administrator.';

            } else {

                session_regenerate_id(true);

                $_SESSION['user_id'] = (int) $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];

                $_SESSION['employee_id'] = !empty($user['employee_id'])
                    ? (int) $user['employee_id']
                    : null;

                // Record successful login.
                log_activity(
                    $conn,
                    'LOGIN',
                    'User successfully logged into the HRIS.',
                    $_SESSION['employee_id']
                );

                // Require temporary-password users to change their password.
                if ((int) ($user['must_change_password'] ?? 0) === 1) {

                    header(
                        'Location: employee_change_password.php?required=1'
                    );
                    exit;
                }

                // Redirect users according to their assigned roles.
                switch ($user['role']) {

                    case 'admin':
                    case 'hr':
                    case 'viewer':
                    case 'finance':
                        header('Location: dashboard.php');
                        exit;

                    case 'supervisor':
                        header('Location: supervisor_dashboard.php');
                        exit;

                    case 'employee':
                        header('Location: employee_dashboard.php');
                        exit;

                    case 'management':
                        header('Location: management_dashboard.php');
                        exit;
                }
            }

            } // end of IP check success block

        } else {

            $error = 'Invalid username or password.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <meta name="theme-color" content="#123b8f">

    <title>AHSF HRIS | Secure Login</title>

    <link rel="stylesheet" href="assets/style.css?v=124">

    <style>

        :root {
            --primary: #123b8f;
            --dark-blue: #071d55;
            --deep-blue: #061638;
            --light-blue: #eaf2ff;
            --white: #ffffff;
            --text: #24344d;
            --muted: #718096;
            --border: #dce4f0;
            --danger: #b42318;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            min-height: 100vh;
            background: #f3f6fc;
            color: var(--text);
        }

        .page-wrapper {
            min-height: 100vh;
            display: grid;
            grid-template-columns: 44% 56%;
        }

        .brand-panel {
            background: linear-gradient(
                145deg,
                var(--primary),
                var(--dark-blue),
                var(--deep-blue)
            );

            color: var(--white);
            padding: 55px 45px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
        }

        .brand-panel::before {
            content: "";
            position: absolute;
            width: 300px;
            height: 300px;
            border: 1px solid rgba(255,255,255,0.12);
            border-radius: 50%;
            top: 25%;
            left: -140px;
        }

        .brand-panel::after {
            content: "";
            position: absolute;
            width: 250px;
            height: 250px;
            border: 1px solid rgba(255,255,255,0.12);
            border-radius: 50%;
            bottom: -100px;
            right: -80px;
        }

        .brand-content,
        .brand-footer {
            position: relative;
            z-index: 1;
        }

        .brand-logo {
            width: 120px;
            height: 100px;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            justify-content: flex-start;
        }

        .brand-logo img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
            background: #ffffff;
            border-radius: 12px;
            padding: 5px;
        }

        .brand-panel h1 {
            font-size: clamp(28px, 3vw, 42px);
            line-height: 1.2;
            margin-bottom: 18px;
        }

        .brand-panel h1 span {
            color: #8ed8ff;
        }

        .brand-panel h2 {
            font-size: 19px;
            font-weight: normal;
            line-height: 1.5;
            margin-bottom: 20px;
            color: #e1edff;
        }

        .brand-description {
            max-width: 390px;
            font-size: 15px;
            line-height: 1.9;
            color: #d6e5ff;
        }

        .brand-divider {
            width: 65px;
            height: 4px;
            background: #8ed8ff;
            margin: 28px 0;
            border-radius: 5px;
        }

        .brand-footer {
            color: #c9d9f3;
            font-size: 12px;
            line-height: 1.8;
        }

        .login-panel {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 25px;
        }

        .login-card {
            width: 100%;
            max-width: 430px;
            background: var(--white);
            padding: 40px 35px;
            border: 1px solid #e2e9f4;
            border-radius: 18px;
            box-shadow: 0 15px 45px rgba(7,29,85,0.10);
        }

        .mobile-brand {
            display: none;
        }

        .welcome-label {
            color: var(--primary);
            text-transform: uppercase;
            font-size: 12px;
            font-weight: bold;
            letter-spacing: 2px;
            margin-bottom: 12px;
        }

        .login-card h2 {
            font-size: 28px;
            color: var(--dark-blue);
            margin-bottom: 10px;
        }

        .login-subtitle {
            color: var(--muted);
            font-size: 14px;
            line-height: 1.7;
            margin-bottom: 28px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 9px;
            font-size: 14px;
            font-weight: bold;
            color: #34445d;
        }

        .form-group input {
            width: 100%;
            height: 49px;
            padding: 0 14px;
            border: 1px solid var(--border);
            border-radius: 8px;
            background: #fbfcff;
            font-size: 15px;
            color: var(--text);
            outline: none;
        }

        .form-group input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(18,59,143,0.12);
            background: var(--white);
        }

        .password-wrapper {
            position: relative;
            width: 100%;
        }

        .password-wrapper input {
            padding-right: 85px;
        }

        .show-password {
            position: absolute;
            top: 50%;
            right: 8px;
            transform: translateY(-50%);
            background: var(--light-blue);
            color: var(--dark-blue);
            border: none;
            border-radius: 6px;
            padding: 8px 10px;
            font-size: 12px;
            font-weight: bold;
            cursor: pointer;
        }

        .forgot-password-row {
            margin-top: 12px;
            text-align: right;
        }

        .forgot-password {
            color: var(--primary);
            text-decoration: none;
            font-size: 13px;
            font-weight: bold;
        }

        .forgot-password:hover {
            text-decoration: underline;
        }

        .error-message {
            background: #fff0ef;
            color: var(--danger);
            border: 1px solid #ffd2ce;
            border-radius: 8px;
            padding: 12px;
            margin-bottom: 20px;
            font-size: 13px;
            line-height: 1.5;
        }

        .login-button {
            width: 100%;
            height: 50px;
            background: var(--primary);
            color: var(--white);
            border: none;
            border-radius: 8px;
            font-size: 15px;
            font-weight: bold;
            cursor: pointer;
            margin-top: 5px;
        }

        .login-button:hover {
            background: var(--dark-blue);
        }

        .login-note {
            margin-top: 24px;
            text-align: center;
            color: var(--muted);
            font-size: 12px;
            line-height: 1.8;
        }

        .security-badge {
            display: inline-block;
            margin-top: 16px;
            padding: 8px 12px;
            background: var(--light-blue);
            color: var(--dark-blue);
            border-radius: 20px;
            font-size: 11px;
        }

        .login-footer {
            margin-top: 30px;
            text-align: center;
            font-size: 12px;
            color: #8793a5;
        }

        @media (max-width: 900px) {

            .page-wrapper {
                grid-template-columns: 38% 62%;
            }

            .brand-panel {
                padding: 40px 25px;
            }

            .login-card {
                padding: 35px 25px;
            }
        }

        @media (max-width: 650px) {

            .page-wrapper {
                display: block;
            }

            .brand-panel {
                display: none;
            }

            .login-panel {
                min-height: 100vh;
                padding: 25px 16px;
            }

            .login-card {
                max-width: 430px;
                padding: 30px 23px;
            }

            .mobile-brand {
                display: block;
                text-align: center;
                margin-bottom: 30px;
            }

            .mobile-logo {
                width: 100px;
                height: 80px;
                object-fit: contain;
                margin: 0 auto 15px;
                display: block;
                background: white;
                padding: 4px;
                border-radius: 10px;
            }

            .mobile-brand h1 {
                color: var(--dark-blue);
                font-size: 24px;
                margin-bottom: 8px;
            }

            .mobile-brand p {
                color: var(--muted);
                font-size: 13px;
                line-height: 1.6;
            }

            .login-card h2 {
                font-size: 25px;
            }
        }

    </style>

</head>

<body>

<div class="page-wrapper">

    <aside class="brand-panel">

        <div class="brand-content">

            <div class="brand-logo">

                <img
                    src="assets/ahsf-logo.jpg"
                    alt="Albarka Health Spring Foundation logo"
                >

            </div>

            <h1>
                People are our <span>greatest asset.</span>
            </h1>

            <h2>Albarka Health Spring Foundation</h2>

            <div class="brand-divider"></div>

            <p class="brand-description">
                Welcome to the Human Resource Information System.
                A central platform for managing employee records,
                personnel information and workforce administration.
            </p>

        </div>

        <div class="brand-footer">

            <p>AHSF HUMAN RESOURCE INFORMATION SYSTEM</p>

            <p>Supporting better people management.</p>

            <p>
                &copy; <?php echo date('Y'); ?>
                Albarka Health Spring Foundation.
            </p>

        </div>

    </aside>

    <main class="login-panel">

        <div class="login-card">

            <div class="mobile-brand">

                <img
                    src="assets/ahsf-logo.jpg"
                    alt="Albarka Health Spring Foundation logo"
                    class="mobile-logo"
                >

                <h1>AHSF HRIS</h1>

                <p>
                    Albarka Health Spring Foundation<br>
                    Human Resource Information System
                </p>

            </div>

            <p class="welcome-label">Secure Staff Portal</p>

            <h2>Welcome back!</h2>

            <p class="login-subtitle">
                Sign in with your authorized account
                to access the HRIS dashboard.
            </p>

            <?php if ($error !== ''): ?>

                <div class="error-message" role="alert">

                    <?php
                    echo htmlspecialchars(
                        $error,
                        ENT_QUOTES,
                        'UTF-8'
                    );
                    ?>

                </div>

            <?php endif; ?>

            <form method="POST" action="login.php">

                <div class="form-group">

                    <label for="username">Username</label>

                    <input
                        type="text"
                        id="username"
                        name="username"
                        placeholder="Enter your username"
                        autocomplete="username"
                        required
                        autofocus
                        value="<?= htmlspecialchars(
                            $username,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                    >

                </div>

                <div class="form-group">

                    <label for="password">Password</label>

                    <div class="password-wrapper">

                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Enter your password"
                            autocomplete="current-password"
                            required
                        >

                        <button
                            type="button"
                            id="togglePassword"
                            class="show-password"
                            aria-controls="password"
                            aria-pressed="false"
                            aria-label="Show password"
                        >
                            Show
                        </button>

                    </div>

                    <div class="forgot-password-row">

                        <a
                            href="forgot_password.php"
                            class="forgot-password"
                        >
                            Forgot Password?
                        </a>

                    </div>

                </div>

                <button type="submit" class="login-button">
                    Sign In to HRIS
                </button>

            </form>

            <div class="login-note">

                <p>
                    Authorized personnel only.
                    Please keep your login credentials confidential.
                </p>

                <span class="security-badge">
                    Secure Staff Access
                </span>

            </div>

            <div class="login-footer">

                &copy; <?php echo date('Y'); ?>
                Albarka Health Spring Foundation.
                All rights reserved.

            </div>

        </div>

    </main>

</div>

<script>

    const passwordInput = document.getElementById('password');
    const toggleButton = document.getElementById('togglePassword');

    toggleButton.addEventListener('click', function () {

        const isHidden = passwordInput.type === 'password';

        passwordInput.type = isHidden ? 'text' : 'password';

        toggleButton.textContent = isHidden ? 'Hide' : 'Show';

        toggleButton.setAttribute(
            'aria-pressed',
            isHidden ? 'true' : 'false'
        );

        toggleButton.setAttribute(
            'aria-label',
            isHidden ? 'Hide password' : 'Show password'
        );

    });

</script>

</body>
</html>
