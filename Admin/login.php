<?php
session_start();

// Only 1 admin (no SQL)
$ADMIN_USERNAME = "admin";
$ADMIN_PASSWORD = "admin123";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"]);
    $password = trim($_POST["password"]);

    if ($username === $ADMIN_USERNAME && $password === $ADMIN_PASSWORD) {

        $_SESSION["admin_id"] = 1;
        $_SESSION["admin_name"] = "Admin";

        header("Location: Dashboard.php");
        exit;

    } else {
        $error = "Invalid Username or Password!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<title>Admin Login</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="min-h-screen min-w-full">

<div class="min-h-screen flex items-center justify-center bg-gradient-to-r from-purple-400 via-purple-500 to-purple-600 px-4">
    <!-- Form Card -->
    <div class="w-full max-w-md lg:max-w-lg p-10 lg:p-12 rounded-3xl
                bg-gradient-to-br from-white/90 to-purple-50 backdrop-blur-md
                shadow-2xl shadow-purple-500/30 border border-white/20">
        
        <!-- Title -->
        <h1 class="text-4xl lg:text-5xl font-extrabold text-center text-gray-800 mb-8">Admin Login</h1>

        <!-- Error -->
        <?php if ($error): ?>
            <p class="text-red-600 text-center mb-6 font-medium"><?= $error ?></p>
        <?php endif; ?>

        <!-- Login Form -->
        <form method="POST" class="space-y-6">
            <div>
                <label for="username" class="block text-gray-700 font-medium mb-2">Username</label>
                <input type="text" id="username" name="username" placeholder="Enter your username"
                       class="w-full p-4 border border-gray-300 rounded-2xl focus:ring-2 focus:ring-purple-400 focus:outline-none transition text-lg bg-white/80 backdrop-blur-sm" required>
            </div>

            <div>
                <label for="password" class="block text-gray-700 font-medium mb-2">Password</label>
                <input type="password" id="password" name="password" placeholder="Enter your password"
                       class="w-full p-4 border border-gray-300 rounded-2xl focus:ring-2 focus:ring-purple-400 focus:outline-none transition text-lg bg-white/80 backdrop-blur-sm" required>
            </div>

            <button type="submit"
                    class="w-full bg-purple-600 hover:bg-purple-700 text-white font-semibold py-4 rounded-2xl transition transform hover:scale-105 text-lg">
                Login
            </button>
        </form>

        <!-- Forgot Password -->
        <p class="text-center text-gray-500 mt-6 text-sm">
            Forgot your password? <a href="#" class="text-purple-600 hover:underline">Reset here</a>
        </p>
    </div>
</div>

</body>
</html>
