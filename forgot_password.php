<?php
session_start();

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Forgot Password | AHSF HRIS</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 20px;
            min-height: 100vh;
            background: #f3f7f4;
            color: #26352b;
            font-family: Arial, Helvetica, sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .container {
            width: 100%;
            max-width: 480px;
            padding: 30px;
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 5px 22px rgba(0, 0, 0, 0.08);
        }

        .icon {
            width: 65px;
            height: 65px;
            margin: 0 auto 18px;
            border-radius: 50%;
            background: #e7f7ec;
            color: #176b3a;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 30px;
        }

        h1 {
            margin: 0 0 12px;
            color: #176b3a;
            font-size: 25px;
            text-align: center;
        }

        .intro {
            color: #657168;
            line-height: 1.7;
            text-align: center;
        }

        .notice {
            margin-top: 22px;
            padding: 16px;
            background: #f3f7f4;
            border-left: 4px solid #176b3a;
            border-radius: 5px;
            line-height: 1.7;
        }

        .notice h2 {
            margin: 0 0 8px;
            font-size: 17px;
            color: #176b3a;
        }

        .notice p {
            margin: 0;
        }

        .steps {
            padding-left: 22px;
            line-height: 1.8;
        }

        .button {
            display: block;
            width: 100%;
            padding: 13px;
            margin-top: 24px;
            background: #176b3a;
            color: #ffffff;
            text-align: center;
            text-decoration: none;
            font-weight: bold;
            border-radius: 6px;
        }

        .button:hover {
            background: #10542c;
        }

        .footer {
            margin-top: 20px;
            color: #657168;
            text-align: center;
            font-size: 13px;
        }
    </style>
</head>

<body>
    <main class="container">

        <div class="icon" aria-hidden="true">&#128274;</div>

        <h1>Forgot Password?</h1>

        <p class="intro">
            Having trouble accessing your AHSF Human Resource
            Information System account? Follow the instructions below
            to request a password reset.
        </p>

        <section class="notice">
            <h2>How to Recover Your Account</h2>

            <ol class="steps">
                <li>Contact your HR administrator or system administrator.</li>
                <li>Provide your employee ID or username for account verification.</li>
                <li>After your identity is verified, the administrator can reset your password.</li>
                <li>Log in using the temporary password provided securely by the administrator.</li>
                <li>Change the temporary password immediately after logging in.</li>
            </ol>
        </section>

        <section class="notice">
            <h2>Security Reminder</h2>
            <p>
                Never share your password with another employee.
                The administrator should never need to know your
                existing password.
            </p>
        </section>

        <a href="login.php" class="button">
            Return to Login
        </a>

        <p class="footer">
            AHSF Human Resource Information System
        </p>

    </main>
</body>
</html>
