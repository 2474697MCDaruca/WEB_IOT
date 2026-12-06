<?php
require dirname(__DIR__).'/bootstrap.php';define('APP_VIEW',true);$title='Welcome';$script='auth';
if(isset($_SESSION['user_id'])&&($_GET['mode']??'')!=='reset'){try{Auth::user();header('Location: index.php');exit;}catch(Throwable){}}
require dirname(__DIR__, 2).'/views/layouts/head.php';
require dirname(__DIR__, 2).'/views/login-page.php';
