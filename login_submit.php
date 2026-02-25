<?php
session_start();
$dataDir = __DIR__ . DIRECTORY_SEPARATOR . 'data';
$usersFile = $dataDir . DIRECTORY_SEPARATOR . 'users.json';

$email = strtolower(trim($_POST['email'] ?? ''));
$password = $_POST['password'] ?? '';

if(!$email || !$password){ $_SESSION['flash'] = ['type'=>'danger','msg'=>'Email and password are required.']; header('Location: login.php'); exit; }

$users = [];
if(file_exists($usersFile)){
    $u = json_decode(file_get_contents($usersFile), true);
    if(is_array($u)) $users = $u;
}

$found = null;
foreach($users as $u){ if(isset($u['email']) && strtolower($u['email']) === $email){ $found = $u; break; } }

if(!$found || !isset($found['password']) || !password_verify($password, $found['password'])){
    $_SESSION['flash'] = ['type'=>'danger','msg'=>'Invalid credentials — please try again.'];
    header('Location: login.php'); exit;
}

// set session (exclude password) and flash
$_SESSION['user'] = ['name'=>$found['name'] ?? '', 'email'=>$found['email'], 'mobile'=>$found['mobile'] ?? ''];
$_SESSION['flash'] = ['type'=>'success','msg'=>'Logged in as ' . ($_SESSION['user']['name'] ?: $_SESSION['user']['email']) . '.'];
header('Location: index.php'); exit;
