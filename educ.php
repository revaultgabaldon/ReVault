<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Department of Education-Studies - NEUST Gabaldon Repository</title>
    <link rel="stylesheet" href="subpages.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>
</head>
<body>

    <!-- Header -->
    <header class="header">
    <div class="logo-container">
        <a href="revault.php">
            <img src="neust_logo-1.png" class="logo">
        </a>
        <h1>ReVault</h1>
    </div>
</header>

        <div class="login-container">
            <button class="login-button">
                <i class="fas fa-user"></i> Log In
            </button>
            <div class="dropdown-login">
                <form method="post" action="login.php">
                    <input type="email" name="email" placeholder="Email" required>
                    <input type="password" name="password" placeholder="Password" required>
                    <button type="submit" name="signIn">Sign In</button>
                </form>
                <div class="login-links">
                    <a href="http://localhost/Revault/ReVault_sample/database/">New user? Click here to register.</a>
                </div>
            </div>
        </div>
    </header>

    <!-- Navigation -->
    <nav class="navbar">
        <a href="revault.php">Home</a>
        <a href="comlist.html">Communities & Collections</a>
        <a href="#">Browse</a>
    </nav>

    <!-- Search Bar -->
    <div class="search-bar">
        <input type="text" placeholder="Search the repository...">
        <button>Search</button>
    </div>

    <!-- Main Content -->
    <div class="container">
        <h2>Department of Education Collections</h2>
        <div class="card-container">

        <div class="card">
    <h3>Secondary Education Major in English</h3>
    <p>Studies focused on English language teaching, literature, linguistics, and communication skills development.</p>
    <a href="table.php">Explore</a>
</div>

<div class="card">
    <h3>Secondary Education Major in Mathematics</h3>
    <p>Research and methodologies in teaching mathematics, problem-solving strategies, and quantitative reasoning.</p>
    <a href="#">Explore</a>
</div>

        </div>
    </div>

    <!-- Footer -->
    <footer class="footer">
        <p>&copy; 2025 NEUST Gabaldon Repository. All rights reserved.</p>
    </footer>
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            const loginButton = document.querySelector(".login-button");
            const loginDropdown = document.querySelector(".dropdown-login");

            loginButton.addEventListener("click", function (event) {
                event.stopPropagation();
                loginDropdown.classList.toggle("show");
            });

            document.addEventListener("click", function (event) {
                if (!loginDropdown.contains(event.target) && !loginButton.contains(event.target)) {
                    loginDropdown.classList.remove("show");
                }
            });
        });
    </script>

</body>
</html>
