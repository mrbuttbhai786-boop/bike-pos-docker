<?php
require_once __DIR__ . '/includes/config.php';

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    if ($username && $password) {
        $stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows == 1) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                doLogin($user);
            } elseif (md5($password) === $user['password']) {
                $newHash = password_hash($password, PASSWORD_BCRYPT);
                $stmt2 = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt2->bind_param("si", $newHash, $user['id']);
                $stmt2->execute();
                doLogin($user);
            } else {
                $error = "Invalid Username or Password!";
            }
        } else {
            $error = "Invalid Username or Password!";
        }
    } else {
        $error = "Please fill all fields!";
    }
}

function doLogin($user) {
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['role'] = $user['role'];
    header("Location: dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>AM BIKE PARTS - Login</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #0a0a0f;
            overflow: hidden;
            position: relative;
        }

        /* Animated gradient background */
        .bg-gradient {
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: linear-gradient(135deg, #0a0a2e 0%, #1a0a2e 25%, #0a1a2e 50%, #1a0a0a 75%, #0a0a2e 100%);
            background-size: 400% 400%;
            animation: gradientShift 15s ease infinite;
            z-index: 0;
        }

        @keyframes gradientShift {
            0%, 100% { background-position: 0% 50%; }
            25% { background-position: 100% 0%; }
            50% { background-position: 100% 100%; }
            75% { background-position: 0% 100%; }
        }

        /* Floating particles */
        .particles {
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            z-index: 0;
            pointer-events: none;
        }

        .particle {
            position: absolute;
            font-size: 20px;
            animation: floatUp linear infinite;
            opacity: 0.15;
            color: #f59e0b;
        }

        @keyframes floatUp {
            0% { transform: translateY(105vh) rotate(0deg) scale(0); opacity: 0; }
            10% { opacity: 0.3; }
            90% { opacity: 0.3; }
            100% { transform: translateY(-10vh) rotate(360deg) scale(1); opacity: 0; }
        }

        /* Stars effect */
        .stars {
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            z-index: 0;
            pointer-events: none;
        }

        .star {
            position: absolute;
            background: white;
            border-radius: 50%;
            animation: twinkle ease-in-out infinite;
        }

        @keyframes twinkle {
            0%, 100% { opacity: 0.3; transform: scale(1); }
            50% { opacity: 1; transform: scale(1.5); }
        }

        /* Main container */
        .login-wrapper {
            position: relative;
            z-index: 10;
            text-align: center;
            width: 100%;
            max-width: 420px;
            padding: 20px;
        }

        /* Logo section with 3D effect */
        .login-logo {
            margin-bottom: 30px;
            perspective: 500px;
        }

        .bike-container {
            display: inline-block;
            animation: bike3D 4s ease-in-out infinite;
            transform-style: preserve-3d;
        }

        @keyframes bike3D {
            0%, 100% { transform: rotateY(0deg) translateY(0); }
            25% { transform: rotateY(15deg) translateY(-8px); }
            50% { transform: rotateY(0deg) translateY(0); }
            75% { transform: rotateY(-15deg) translateY(-8px); }
        }

        .bike-icon {
            font-size: 60px;
            color: #f59e0b;
            text-shadow: 
                0 0 20px rgba(245,158,11,0.6),
                0 0 40px rgba(245,158,11,0.3),
                0 0 60px rgba(245,158,11,0.15),
                0 10px 30px rgba(0,0,0,0.5);
            filter: drop-shadow(0 10px 20px rgba(0,0,0,0.5));
        }

        .login-logo h1 {
            color: #f59e0b;
            font-size: 28px;
            margin-top: 12px;
            font-weight: 900;
            letter-spacing: 2px;
            text-shadow: 0 0 30px rgba(245,158,11,0.4);
            animation: glow 2s ease-in-out infinite alternate;
        }

        @keyframes glow {
            0% { text-shadow: 0 0 20px rgba(245,158,11,0.3); }
            100% { text-shadow: 0 0 40px rgba(245,158,11,0.6), 0 0 60px rgba(245,158,11,0.3); }
        }

        .login-logo p {
            color: #9ca3af;
            font-size: 14px;
            margin-top: 5px;
            letter-spacing: 3px;
        }

        .login-logo .subtitle {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-top: 8px;
            color: #6b7280;
            font-size: 11px;
            letter-spacing: 2px;
        }

        .login-logo .subtitle i {
            color: #f59e0b;
            font-size: 8px;
        }

        /* Glass morphism box */
        .login-box {
            background: rgba(31, 41, 55, 0.7);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(245,158,11,0.15);
            padding: 35px 30px;
            border-radius: 20px;
            box-shadow: 
                0 20px 50px rgba(0,0,0,0.5),
                0 0 30px rgba(245,158,11,0.05),
                inset 0 1px 0 rgba(255,255,255,0.05);
            text-align: left;
            position: relative;
            overflow: hidden;
        }

        .login-box::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(245,158,11,0.03) 0%, transparent 70%);
            animation: shimmer 8s linear infinite;
        }

        @keyframes shimmer {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .login-box label {
            color: #d1d5db;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 1px;
            display: block;
            margin-bottom: 6px;
            position: relative;
            z-index: 1;
        }

        .input-group {
            position: relative;
            margin-bottom: 18px;
            z-index: 1;
        }

        .input-group i {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #6b7280;
            font-size: 15px;
            transition: 0.3s;
            z-index: 2;
        }

        .login-box input {
            width: 100%;
            padding: 14px 14px 14px 42px;
            background: rgba(55, 65, 81, 0.6);
            border: 2px solid rgba(75, 85, 99, 0.4);
            border-radius: 12px;
            color: white;
            font-size: 15px;
            transition: all 0.3s;
            position: relative;
            z-index: 0;
        }

        .login-box input:focus {
            outline: none;
            border-color: #f59e0b;
            box-shadow: 0 0 20px rgba(245,158,11,0.2);
            background: rgba(55, 65, 81, 0.8);
        }

        .login-box input:focus + i,
        .login-box input:focus ~ i {
            color: #f59e0b;
        }

        .login-box input::placeholder {
            color: #6b7280;
        }

        .login-box button {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #f59e0b, #d97706);
            color: #1f2937;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 800;
            cursor: pointer;
            transition: all 0.3s;
            letter-spacing: 1px;
            position: relative;
            z-index: 1;
            overflow: hidden;
        }

        .login-box button:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 30px rgba(245,158,11,0.3);
            background: linear-gradient(135deg, #fbbf24, #f59e0b);
        }

        .login-box button:active {
            transform: translateY(0);
        }

        .login-error {
            background: rgba(220, 38, 38, 0.15);
            border: 1px solid rgba(220, 38, 38, 0.3);
            color: #fca5a5;
            padding: 12px 16px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-size: 13px;
            text-align: center;
            position: relative;
            z-index: 1;
            animation: shake 0.5s;
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-8px); }
            75% { transform: translateX(8px); }
        }

        /* Tire rotation below form */
        .tire-row {
            display: flex;
            justify-content: center;
            gap: 30px;
            margin-top: 20px;
        }

        .tire {
            font-size: 18px;
            color: #6b7280;
            animation: tireSpin 3s linear infinite;
            opacity: 0.3;
        }

        .tire:nth-child(2) {
            animation-delay: 0.5s;
            animation-duration: 2.5s;
        }

        @keyframes tireSpin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        @media (max-width: 480px) {
            .login-wrapper { padding: 15px; }
            .login-box { padding: 25px 20px; }
            .bike-icon { font-size: 45px; }
            .login-logo h1 { font-size: 22px; }
        }
    </style>
</head>
<body>

    <!-- Animated Background -->
    <div class="bg-gradient"></div>

    <!-- Stars -->
    <div class="stars" id="stars"></div>

    <!-- Floating Bike Parts -->
    <div class="particles" id="particles"></div>

    <!-- Login Form -->
    <div class="login-wrapper">
        <div class="login-logo">
            <div class="bike-container">
                <i class="fa-solid fa-motorcycle bike-icon"></i>
            </div>
            <h1>AM BIKE PARTS</h1>
            <p>POS & INVENTORY SYSTEM</p>
            <div class="subtitle">
                <i class="fa fa-wrench"></i> ENGINE <i class="fa fa-circle"></i> ELECTRICAL <i class="fa fa-circle"></i> BODY PARTS <i class="fa fa-wrench"></i>
            </div>
        </div>

        <div class="login-box">
            <?php if ($error): ?>
                <div class="login-error">
                    <i class="fa fa-exclamation-triangle"></i> <?php echo h($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="input-group">
                    <label>USERNAME</label>
                    <i class="fa fa-user"></i>
                    <input type="text" name="username" placeholder="Enter username" required autofocus autocomplete="off">
                </div>

                <div class="input-group">
                    <label>PASSWORD</label>
                    <i class="fa fa-lock"></i>
                    <input type="password" name="password" placeholder="Enter password" required>
                </div>

                <button type="submit">
                    <i class="fa fa-sign-in-alt"></i> LOGIN
                </button>
            </form>
        </div>

        <!-- Spinning Tires -->
        <div class="tire-row">
            <i class="fa fa-circle-notch tire"></i>
            <i class="fa fa-gear tire" style="font-size:22px"></i>
            <i class="fa fa-circle-notch tire" style="animation-direction:reverse"></i>
        </div>
    </div>

    <script>
        // Create stars
        const starsContainer = document.getElementById('stars');
        for (let i = 0; i < 80; i++) {
            const star = document.createElement('div');
            star.className = 'star';
            const size = Math.random() * 3 + 1;
            star.style.cssText = `
                width: ${size}px;
                height: ${size}px;
                left: ${Math.random() * 100}%;
                top: ${Math.random() * 100}%;
                animation-delay: ${Math.random() * 4}s;
                animation-duration: ${Math.random() * 3 + 2}s;
            `;
            starsContainer.appendChild(star);
        }

        // Create floating bike part particles
        const particlesContainer = document.getElementById('particles');
        const bikeParts = [
            'fa-gear', 'fa-wrench', 'fa-circle', 'fa-circle-notch',
            'fa-bolt', 'fa-oil-can', 'fa-cogs', 'fa-tools',
            'fa-cog', 'fa-screwdriver', 'fa-microchip', 'fa-car-battery'
        ];

        for (let i = 0; i < 25; i++) {
            const particle = document.createElement('i');
            const icon = bikeParts[Math.floor(Math.random() * bikeParts.length)];
            particle.className = `fa ${icon} particle`;
            particle.style.cssText = `
                left: ${Math.random() * 100}%;
                animation-delay: ${Math.random() * 12}s;
                animation-duration: ${Math.random() * 10 + 8}s;
                font-size: ${Math.random() * 20 + 12}px;
                opacity: ${Math.random() * 0.12 + 0.05};
            `;
            particlesContainer.appendChild(particle);
        }
    </script>
</body>
</html>