<?php
session_start();
$dbHost = getenv('DB_HOST') ?: '';
$dbName = getenv('DB_NAME') ?: 'expense_tracker';
$dbUser = getenv('DB_USER') ?: '';
$dbPass = getenv('DB_PASSWORD') ?: '';
if ($dbHost === '' || $dbUser === '') {
    http_response_code(500);
    echo json_encode(['ok'=>0,'message'=>'Database is not configured. Add DB_HOST, DB_NAME, DB_USER and DB_PASSWORD in Vercel Environment Variables.']);
    exit;
}
$pdo=new PDO(
    "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4",
    $dbUser,
    $dbPass,
    [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]
);
header('Content-Type: application/json; charset=utf-8');
function out($x,$s=200){http_response_code($s);echo json_encode($x);exit;}
function body(){return json_decode(file_get_contents('php://input'),true)?:[];}
$a=$_GET['a']??'';$d=body();
if($a==='session'){if(empty($_SESSION['uid']))out(['ok'=>1,'logged'=>0]);$q=$pdo->prepare('SELECT id,email FROM users WHERE id=?');$q->execute([$_SESSION['uid']]);$u=$q->fetch();out(['ok'=>1,'logged'=>(bool)$u,'user'=>$u]);}
if($a==='register'||$a==='login'){
 $email=strtolower(trim($d['email']??''));$pass=(string)($d['password']??'');
 if(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($pass)<8)out(['ok'=>0,'message'=>'Enter a valid email and a password of at least 8 characters.'],422);
 if($a==='register'){$q=$pdo->prepare('SELECT id FROM users WHERE email=?');$q->execute([$email]);if($q->fetch())out(['ok'=>0,'message'=>'That email already has an account.'],409);$pdo->beginTransaction();try{$q=$pdo->prepare('INSERT INTO users(email,password_hash) VALUES(?,?)');$q->execute([$email,password_hash($pass,PASSWORD_DEFAULT)]);$uid=(int)$pdo->lastInsertId();$pdo->prepare('INSERT INTO settings(user_id) VALUES(?)')->execute([$uid]);$q=$pdo->prepare('INSERT INTO categories(user_id,name,budget) VALUES(?,?,0)');foreach(['Food','Transport','Shopping','Bills','Education','Entertainment','Health','Savings','Other'] as $c)$q->execute([$uid,$c]);$pdo->commit();$_SESSION['uid']=$uid;session_regenerate_id(true);out(['ok'=>1,'user'=>['id'=>$uid,'email'=>$email]]);}catch(Throwable $e){$pdo->rollBack();out(['ok'=>0,'message'=>'Account could not be created.'],500);}}
 $q=$pdo->prepare('SELECT id,email,password_hash FROM users WHERE email=?');$q->execute([$email]);$u=$q->fetch();if(!$u||!password_verify($pass,$u['password_hash']))out(['ok'=>0,'message'=>'Email or password is incorrect.'],401);session_regenerate_id(true);$_SESSION['uid']=(int)$u['id'];out(['ok'=>1,'user'=>['id'=>$u['id'],'email'=>$u['email']]]);
}
if($a==='logout'){$_SESSION=[];if(ini_get('session.use_cookies')){$p=session_get_cookie_params();setcookie(session_name(),'',['expires'=>time()-42000,'path'=>$p['path'],'domain'=>$p['domain'],'secure'=>$p['secure'],'httponly'=>$p['httponly'],'samesite'=>$p['samesite']??'Lax']);}session_destroy();out(['ok'=>1]);}
if(empty($_SESSION['uid']))out(['ok'=>0,'message'=>'Please sign in.'],401);$uid=(int)$_SESSION['uid'];
if($a==='load'){$s=$pdo->prepare('SELECT starting_balance,monthly_income FROM settings WHERE user_id=?');$s->execute([$uid]);$s=$s->fetch()?:['starting_balance'=>0,'monthly_income'=>0];$c=$pdo->prepare('SELECT id,name,budget FROM categories WHERE user_id=? ORDER BY id');$c->execute([$uid]);$t=$pdo->prepare('SELECT id,description,category,amount,created_at FROM transactions WHERE user_id=? ORDER BY created_at DESC,id DESC');$t->execute([$uid]);out(['ok'=>1,'settings'=>['starting_balance'=>(float)$s['starting_balance'],'monthly_income'=>(float)$s['monthly_income']],'categories'=>array_map(fn($x)=>['id'=>(int)$x['id'],'name'=>$x['name'],'budget'=>(float)$x['budget']],$c->fetchAll()),'transactions'=>array_map(fn($x)=>['id'=>(int)$x['id'],'description'=>$x['description'],'category'=>$x['category'],'amount'=>(float)$x['amount'],'created_at'=>$x['created_at']],$t->fetchAll())]);}
if($a==='settings'){$x=max(0,(float)($d['starting_balance']??0));$i=max(0,(float)($d['monthly_income']??0));$pdo->prepare('INSERT INTO settings(user_id,starting_balance,monthly_income) VALUES(?,?,?) ON DUPLICATE KEY UPDATE starting_balance=VALUES(starting_balance),monthly_income=VALUES(monthly_income)')->execute([$uid,$x,$i]);out(['ok'=>1]);}
if($a==='add'){$desc=trim($d['description']??'');$cat=trim($d['category']??'');$amt=(float)($d['amount']??0);if(!$desc||!$cat||$amt<=0)out(['ok'=>0,'message'=>'Enter a description, category and amount.'],422);$q=$pdo->prepare('SELECT id FROM categories WHERE user_id=? AND name=?');$q->execute([$uid,$cat]);if(!$q->fetch())out(['ok'=>0,'message'=>'Choose a valid category.'],422);$pdo->prepare('INSERT INTO transactions(user_id,description,category,amount) VALUES(?,?,?,?)')->execute([$uid,$desc,$cat,$amt]);out(['ok'=>1]);}
if($a==='update'){$id=(int)($d['id']??0);$desc=trim($d['description']??'');$cat=trim($d['category']??'');$amt=(float)($d['amount']??0);if(!$id||!$desc||!$cat||$amt<=0)out(['ok'=>0,'message'=>'Enter valid transaction details.'],422);$q=$pdo->prepare('SELECT id FROM categories WHERE user_id=? AND name=?');$q->execute([$uid,$cat]);if(!$q->fetch())out(['ok'=>0,'message'=>'Choose a valid category.'],422);$pdo->prepare('UPDATE transactions SET description=?,category=?,amount=? WHERE id=? AND user_id=?')->execute([$desc,$cat,$amt,$id,$uid]);out(['ok'=>1]);}
if($a==='delete'){$id=(int)($d['id']??0);if(!$id||($d['confirmation']??'')!=='DELETE')out(['ok'=>0,'message'=>'Deletion requires the exact confirmation text.'],422);$q=$pdo->prepare('SELECT id FROM transactions WHERE id=? AND user_id=?');$q->execute([$id,$uid]);if(!$q->fetch())out(['ok'=>0,'message'=>'That transaction does not belong to this account or no longer exists.'],404);$q=$pdo->prepare('DELETE FROM transactions WHERE id=? AND user_id=?');$q->execute([$id,$uid]);out(['ok'=>1]);}
if($a==='clear'){if(($d['confirmation']??'')!=='DELETE ALL')out(['ok'=>0,'message'=>'Clearing history requires the exact confirmation text.'],422);$q=$pdo->prepare('SELECT COUNT(*) AS n FROM transactions WHERE user_id=?');$q->execute([$uid]);if((int)$q->fetch()['n']===0)out(['ok'=>0,'message'=>'There are no transactions to clear.'],422);$pdo->prepare('DELETE FROM transactions WHERE user_id=?')->execute([$uid]);out(['ok'=>1]);}
if($a==='category'){$name=trim($d['name']??'');$budget=max(0,(float)($d['budget']??0));if(!$name)out(['ok'=>0,'message'=>'Enter a category name.'],422);try{$pdo->prepare('INSERT INTO categories(user_id,name,budget) VALUES(?,?,?)')->execute([$uid,$name,$budget]);}catch(Throwable $e){out(['ok'=>0,'message'=>'That category already exists.'],409);}out(['ok'=>1]);}
if($a==='budget'){$pdo->prepare('UPDATE categories SET budget=? WHERE id=? AND user_id=?')->execute([max(0,(float)($d['budget']??0)),(int)($d['id']??0),$uid]);out(['ok'=>1]);}
out(['ok'=>0,'message'=>'Unknown action.'],400);
