<?php
session_start();
$conn = new mysqli("localhost", "root", "", "market_online");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$message = "";

// --- Add User ---
if (isset($_POST['add_user']) && isset($_SESSION['role']) && $_SESSION['role']=='admin') {
    $username = $_POST['username'];
    $password = $_POST['password'];
    $role = $_POST['role'];
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $username, $hashed_password, $role);
    if($stmt->execute()) $message = "User added successfully.";
    else $message = "Error: " . $stmt->error;
    $stmt->close();
}

// --- Add Product ---
if (isset($_POST['add_product']) && isset($_SESSION['role']) && in_array($_SESSION['role'], ['admin','employee'])) {
    $product_name = $_POST['product_name'];
    $price = $_POST['price'];
    $quantity = $_POST['quantity'];

    $stmt = $conn->prepare("INSERT INTO products (product_name, price, quantity) VALUES (?, ?, ?)");
    $stmt->bind_param("sdi", $product_name, $price, $quantity);
    if($stmt->execute()) $message = "Product added successfully.";
    else $message = "Error: " . $stmt->error;
    $stmt->close();
}

// --- Login ---
if (isset($_POST['login'])) {
    $username = $_POST['login_username'];
    $password = $_POST['login_password'];

    $stmt = $conn->prepare("SELECT id, password, role FROM users WHERE username=?");
    $stmt->bind_param("s",$username);
    $stmt->execute();
    $stmt->store_result();
    $stmt->bind_result($id,$hashed_password,$role);

    if($stmt->num_rows==1){
        $stmt->fetch();
        if(password_verify($password,$hashed_password)){
            $_SESSION['user_id']=$id;
            $_SESSION['username']=$username;
            $_SESSION['role']=$role;
            $message = "Login successful as $role.";
        } else $message = "Incorrect password.";
    } else $message = "Username not found.";
    $stmt->close();
}

// --- Logout ---
if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    header("Location:index.php");
    exit;
}

$conn->close();
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Market Online System</title>
    <style>
        body { font-family: Arial; margin: 20px; background: #f7f7f7; }
        h2 { text-align:center; }
        .tab { overflow: hidden; border-bottom: 2px solid #ccc; background: #fff; border-radius: 5px; }
        .tab button { background: inherit; float: left; border: none; outline: none; cursor: pointer; padding: 14px 20px; transition: 0.3s; font-size: 16px; }
        .tab button:hover { background: #ddd; }
        .tab button.active { background: #ccc; }
        .tabcontent { display: none; padding: 20px; border: 1px solid #ccc; border-top: none; background: #fff; border-radius:0 0 5px 5px; margin-top:-1px; }
        input, select { padding:8px; margin:5px 0; width:100%; box-sizing:border-box; border:1px solid #ccc; border-radius:4px; }
        input[type=submit] { background:#28a745; color:white; border:none; cursor:pointer; }
        input[type=submit]:hover { background:#218838; }
        .message { color:green; text-align:center; margin:10px 0; }
        .logout { text-align:right; margin-bottom:10px; }
    </style>
</head>
<body>

<h2>Market Online System</h2>
<?php if($message) echo "<p class='message'>$message</p>"; ?>

<?php if(!isset($_SESSION['username'])): ?>
<div class="tab">
  <button class="tablinks" onclick="openTab(event,'Login')" id="defaultOpen">Login</button>
</div>

<div id="Login" class="tabcontent">
    <form method="post">
        <input type="text" name="login_username" placeholder="Username" required>
        <input type="password" name="login_password" placeholder="Password" required>
        <input type="submit" name="login" value="Login">
    </form>
</div>

<?php else: ?>

<div class="logout">
    Welcome, <?php echo $_SESSION['username']; ?> (<?php echo $_SESSION['role']; ?>) | <a href="?logout=1">Logout</a>
</div>

<div class="tab">
    <button class="tablinks" onclick="openTab(event,'AddUser')">Add User</button>
    <button class="tablinks" onclick="openTab(event,'AddProduct')">Add Product</button>
</div>

<?php if($_SESSION['role']=='admin'): ?>
<div id="AddUser" class="tabcontent">
    <form method="post">
        <input type="text" name="username" placeholder="Username" required>
        <input type="password" name="password" placeholder="Password" required>
        <select name="role" required>
            <option value="admin">Admin</option>
            <option value="user">User</option>
            <option value="customer">Customer</option>
            <option value="employee">Employee</option>
        </select>
        <input type="submit" name="add_user" value="Add User">
    </form>
</div>
<?php endif; ?>

<?php if($_SESSION['role']=='admin' || $_SESSION['role']=='employee'): ?>
<div id="AddProduct" class="tabcontent">
    <form method="post">
        <input type="text" name="product_name" placeholder="Product Name" required>
        <input type="number" name="price" placeholder="Price" step="0.01" required>
        <input type="number" name="quantity" placeholder="Quantity" required>
        <input type="submit" name="add_product" value="Add Product">
    </form>
</div>
<?php endif; ?>

<?php endif; ?>

<script>
function openTab(evt, tabName) {
    var i, tabcontent, tablinks;
    tabcontent = document.getElementsByClassName("tabcontent");
    for(i=0;i<tabcontent.length;i++) tabcontent[i].style.display="none";
    tablinks = document.getElementsByClassName("tablinks");
    for(i=0;i<tablinks.length;i++) tablinks[i].className = tablinks[i].className.replace(" active","");
    document.getElementById(tabName).style.display="block";
    evt.currentTarget.className += " active";
}
document.getElementById("defaultOpen")?.click();
</script>

</body>
</html>
