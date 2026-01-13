<?php
session_start();

// Redirect if already logged in
if (isset($_SESSION['role'])) 
{
	
	
    if ($_SESSION['role'] === 'admin') {
        header("Location: admin2.php");
    } else {
        header("Location: user.php");
    }
    exit;
}

// DB connection
$conn = new mysqli("localhost", "root", "", "stock_db");
if ($conn->connect_error) die("Connection failed");

$error = "";

if (isset($_POST['login'])) 
{
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $role     = $_POST['role'];

    if ($role === 'user') 
	{
        $stmt = $conn->prepare(
            "SELECT userId FROM user WHERE username=? AND password=?"
        );
		$stmt->bind_param("ss", $username, $password);
		$stmt->execute();
		$stmt->store_result();

		if ($stmt->num_rows === 1)
		{
			$stmt->bind_result($id);
			    $stmt->fetch();  // fetch the first (and only) row

			// Session
			$_SESSION['user_id'] = $id;
			$_SESSION['username'] = $username;
			$_SESSION['role'] = $role;

			// Cookies (7 days)
			setcookie("username", $username, time() + 604800, "/");
			setcookie("role", $role, time() + 604800, "/");
			header("Location: user.php");
			
			exit;
		}
		else 
		{
			$error = "Invalid username or password!";
		}
    } 
	else 
	{
        $stmt = $conn->prepare(
            "SELECT adminId FROM admin WHERE username=? AND password=?"
        );
		
		
		$stmt->bind_param("ss", $username, $password);
		$stmt->execute();
		$stmt->store_result();

		if ($stmt->num_rows === 1)
		{
			$stmt->bind_result($id);
			    $stmt->fetch();  // fetch the first (and only) row

			// Session
			$_SESSION['admin_id'] = $id;
			$_SESSION['username'] = $username;
			$_SESSION['role'] = $role;

			// Cookies (7 days)
			setcookie("username", $username, time() + 604800, "/");
			setcookie("role", $role, time() + 604800, "/");
			header("Location: admin.php");
			
			exit;
		}
		else 
		{
			$error = "Invalid username or password!";
		}
    }

      
    $stmt->close();
	
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Login | Stock Management</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<style>
* { box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
body {
    margin: 0;
    min-height: 100vh;
    background: linear-gradient(135deg, #0d6efd, #6610f2);
    display: flex;
    justify-content: center;
    align-items: center;
}
.login-card {
    width: 100%;
    max-width: 420px;
    background: #fff;
    padding: 35px;
    border-radius: 14px;
    box-shadow: 0 15px 40px rgba(0,0,0,0.2);
}
.login-card h2 {
    text-align: center;
    margin-bottom: 25px;
    color: #333;
}
select, input {
    width: 100%;
    padding: 12px;
    margin: 10px 0;
    border-radius: 8px;
    border: 1px solid #ccc;
    font-size: 15px;
}
button {
    width: 100%;
    padding: 12px;
    margin-top: 10px;
    background: #0d6efd;
    color: #fff;
    border: none;
    border-radius: 8px;
    font-size: 16px;
    cursor: pointer;
}
button:hover {
    background: #084298;
}
.error {
    background: #f8d7da;
    color: #721c24;
    padding: 10px;
    border-radius: 6px;
    margin-bottom: 15px;
    text-align: center;
}
.footer {
    margin-top: 15px;
    text-align: center;
    font-size: 13px;
    color: #777;
}
</style>
</head>
<body>

<div class="login-card">
<h2>Login</h2>

<?php if ($error): ?>
<div class="error"><?php echo $error; ?></div>
<?php endif; ?>

<form method="POST">
<select name="role" required>
    <option value="">Login As</option>
    <option name="role" value="user">User</option>
    <option name="role" value="admin">Admin</option>
</select>

<input type="text" name="username" placeholder="Username" required>
<input type="password" name="password" placeholder="Password" required>

<button type="submit" name="login">Login</button>
</form>

<div class="footer">
Stock Management System
</div>
</div>

</body>
</html>
