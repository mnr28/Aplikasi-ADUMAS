<?php
session_start();
session_unset();
session_destroy();

echo "<script>
    alert('Logout berhasil!');
    location.href='login.php';
</script>";
exit;
?>
