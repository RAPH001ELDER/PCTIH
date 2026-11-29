<?php require_once __DIR__.'/config/bootstrap.php'; if($_SERVER['REQUEST_METHOD']==='POST'){csrf_validate();redirect('/index.php?subscribed=1');} redirect('/index.php');
