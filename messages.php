<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

include('db_connect.php');

if (!isset($_SESSION['username'])) {
    header('Location: login.php');
    exit();
}

$username = $_SESSION['username'];

// Fetch user info
$user_id = null;
if (isset($conn) && $conn instanceof mysqli) {
    if ($stmt = $conn->prepare("SELECT id FROM users WHERE username = ? LIMIT 1")) {
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $stmt->bind_result($uid);
        if ($stmt->fetch()) {
            $user_id = $uid;
        }
        $stmt->close();
    }
}

$is_admin = ($user_id === 1);

$greetings = [
    "Welcome! Let's get started.",
    "Hello, $username! What's on your agenda today?",
    "Greetings! Ready to take on the day?",
    "Hi there! Let's make something awesome.",
    "Welcome back! Let's see what we can do today.",
    "Hey $username! What's there to do today?"
];
$greeting_message = $greetings[array_rand($greetings)];
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Home - Welcome</title>

<!-- 🧭 BASIC STYLES -->
<style>
body {
    font-family: 'Poppins', sans-serif;
    background: #f4f5f7;
    margin: 0;
}
.page-container {
    display: flex;
    height: 100vh;
}
.sidebar {
    width: 220px;
    background: #2f4050;
    color: #fff;
    display: flex;
    flex-direction: column;
}
.sidebar h2 {
    text-align: center;
    padding: 15px 0;
    background: #1c2733;
    margin: 0;
}
.sidebar a {
    padding: 12px 20px;
    color: #ddd;
    text-decoration: none;
    display: block;
}
.sidebar a:hover {
    background: #1ab394;
    color: #fff;
}
.main-content {
    flex: 1;
    padding: 20px;
}
.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: #fff;
    padding: 10px 20px;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}
.header .icons {
    display: flex;
    align-items: center;
    gap: 15px;
}
.header i {
    font-size: 20px;
    cursor: pointer;
    color: #555;
}
.header i:hover {
    color: #1ab394;
}

/* 💬 Message Sidebar */
.message-sidebar {
    position: fixed;
    top: 0;
    right: -400px;
    width: 350px;
    height: 100%;
    background: #fff;
    border-left: 2px solid #ccc;
    box-shadow: -3px 0 8px rgba(0,0,0,0.1);
    display: flex;
    flex-direction: column;
    transition: right 0.3s ease;
    z-index: 9999;
}
.message-sidebar.active {
    right: 0;
}
.message-header {
    background: #1ab394;
    color: white;
    padding: 15px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.message-body {
    flex: 1;
    padding: 10px;
    overflow-y: auto;
}
.message-item {
    background: #f1f1f1;
    margin: 8px 0;
    padding: 8px 10px;
    border-radius: 8px;
}
.message-item.you {
    background: #d9fdd3;
    align-self: flex-end;
}
.message-footer {
    padding: 10px;
    border-top: 1px solid #ddd;
    display: flex;
    gap: 8px;
}
.message-footer input {
    flex: 1;
    padding: 8px;
    border: 1px solid #ccc;
    border-radius: 5px;
}
.message-footer button {
    background: #1ab394;
    color: white;
    border: none;
    padding: 8px 12px;
    border-radius: 5px;
    cursor: pointer;
}
.message-footer button:hover {
    background: #18a381;
}
.close-btn {
    background: transparent;
    border: none;
    color: white;
    font-size: 22px;
    cursor: pointer;
}
</style>

<!-- Font Awesome -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body>
<div class="page-container">
    <!-- 🧭 SIDEBAR -->
    <div class="sidebar">
        <h2>Dashboard</h2>
        <a href="testing.php"><i class="fa fa-home"></i> Home</a>
        <a href="test.php"><i class="fa fa-upload"></i> Upload</a>
        <?php if ($is_admin): ?>
            <a href="register.php"><i class="fa fa-user-plus"></i> Register</a>
        <?php endif; ?>
        <a href="login.php"><i class="fa fa-sign-out-alt"></i> Logout</a>
    </div>

    <!-- 🏠 MAIN CONTENT -->
    <div class="main-content">
        <div class="header">
            <h3>Welcome, <?php echo htmlspecialchars($username); ?>!</h3>
            <div class="icons">
                <i class="fa fa-bell"></i>
                <i class="fa fa-envelope" id="openMessages"></i>
                <i class="fa fa-cog"></i>
            </div>
        </div>

        <div style="margin-top:30px;">
            <h2><?php echo $greeting_message; ?></h2>
            <p>Use the sidebar to navigate through your tasks and features.</p>
            <?php if ($is_admin): ?>
                <p><strong>Admin Mode:</strong> You have access to user registration and management tools.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- 💬 Messaging Sidebar -->
<div id="messageSidebar" class="message-sidebar">
    <div class="message-header">
        <h5>Messages</h5>
        <button class="close-btn" id="closeMessages">&times;</button>
    </div>
    <div class="message-body" id="messageBody">
        <div class="message-item"><strong>Admin:</strong> Hello there!</div>
        <div class="message-item you"><strong>You:</strong> Testing the chat!</div>
    </div>
    <div class="message-footer">
        <input type="text" id="messageInput" placeholder="Type a message...">
        <button id="sendMessage"><i class="fa fa-paper-plane"></i></button>
    </div>
</div>

<!-- 🧠 Built-in JS -->
<script>
const msgSidebar = document.getElementById("messageSidebar");
const openBtn = document.getElementById("openMessages");
const closeBtn = document.getElementById("closeMessages");
const sendBtn = document.getElementById("sendMessage");
const input = document.getElementById("messageInput");
const body = document.getElementById("messageBody");

openBtn.addEventListener("click", () => {
    msgSidebar.classList.add("active");
});
closeBtn.addEventListener("click", () => {
    msgSidebar.classList.remove("active");
});
sendBtn.addEventListener("click", () => {
    const text = input.value.trim();
    if (text !== "") {
        const msg = document.createElement("div");
        msg.className = "message-item you";
        msg.innerHTML = "<strong>You:</strong> " + text;
        body.appendChild(msg);
        input.value = "";
        body.scrollTop = body.scrollHeight;
    }
});
input.addEventListener("keypress", (e) => {
    if (e.key === "Enter") sendBtn.click();
});
</script>

</body>
</html>
