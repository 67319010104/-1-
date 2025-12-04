<?php
$password_plain = "123456"; // รหัสผ่านที่คุณต้องการ
$hashed_password = password_hash($password_plain, PASSWORD_DEFAULT);
echo "Hashed Password: " . $hashed_password;
?>
