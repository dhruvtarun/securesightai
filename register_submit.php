<?php
session_start();
$dataDir = __DIR__ . DIRECTORY_SEPARATOR . 'data';
if(!is_dir($dataDir)) @mkdir($dataDir, 0755, true);
$usersFile = $dataDir . DIRECTORY_SEPARATOR . 'users.json';

$name = trim($_POST['name'] ?? '');
$email = strtolower(trim($_POST['email'] ?? ''));
$mobile = trim($_POST['mobile'] ?? '');
$password = $_POST['password'] ?? '';

if(!$email || !$password){
    $_SESSION['flash'] = ['type'=>'danger','msg'=>'Email and password are required.'];
    header('Location: register.php'); exit;
}

$users = [];
if(file_exists($usersFile)){
    $u = json_decode(file_get_contents($usersFile), true);
    if(is_array($u)) $users = $u;
}

foreach($users as $ex){ if(isset($ex['email']) && strtolower($ex['email']) === $email){ $_SESSION['flash'] = ['type'=>'warning','msg'=>'An account with that email already exists. Please login.']; header('Location: register.php'); exit; } }

$hash = password_hash($password, PASSWORD_DEFAULT);
$user = ['name'=>$name,'email'=>$email,'mobile'=>$mobile,'password'=>$hash,'created'=>time()];
$users[] = $user;
file_put_contents($usersFile, json_encode($users, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES));

// set session and flash
$_SESSION['user'] = ['name'=>$name,'email'=>$email,'mobile'=>$mobile];
$_SESSION['flash'] = ['type'=>'success','msg'=>'Registration successful — welcome, ' . ($name ?: $email) . '!'];
header('Location: index.php');
exit;
