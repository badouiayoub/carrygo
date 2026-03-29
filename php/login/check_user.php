<?php
require_once "DALClass.php";
header('Content-Type: text/plain; charset=utf-8');

if (isset($_POST['email']) && isset($_POST['password'])) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo "incorrect email or password!";
        exit();
    }

    try {
        $dal = new DAL("localhost", "root", "", "trans_world");

        // fetch user by email
        $sql = "SELECT * FROM users WHERE Email ='" . $email . "' LIMIT 1";
        $rows = $dal->GetData($sql);
        if (count($rows) === 0) {
            echo "incorrect email or password!";
            exit();
        }

        $user = $rows[0];
        $stored = $user['PasswordHash'];

        $authenticated = false;

        // first try password_verify (recommended)
        if (function_exists('password_verify') && password_verify($password, $stored)) {
            $authenticated = true;
        } else {
            // fallback for legacy sha256 hashes
            if (hash('sha256', $password) === $stored) {
                $authenticated = true;
                // migrate to password_hash
                $newHash = password_hash($password, PASSWORD_DEFAULT);
                try {
                    $updateSql = "UPDATE users SET PasswordHash='" . $newHash . "' WHERE UserID=" . intval($user['UserID']);
                    $dal->ExecuteQuery($updateSql);
                } catch (Exception $e) {
                    // migration failed; not fatal
                }
            }
        }

        if ($authenticated) {
            // return role string expected by frontend
            if($user['Email_verified']=="No"){
                echo "email not verified! \n Please verify your email before logging in.";
                exit();
            }
            if($user['verified']=="No"){
                echo "account not verified! \n Please wait for admin approval before logging in.";
                exit();
            }
            if($user['Status']=="Suspended"){
                echo "account blocked! \n Please contact support for more information.";
                exit();
            }
            echo $user['Role'];
            exit();
        } else {
            echo "incorrect email or password!";
            exit();
        }

    } catch (Exception $e) {
        echo "Error: " . $e->getMessage();
        exit();
    }
}
?>