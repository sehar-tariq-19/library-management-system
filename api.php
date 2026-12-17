<?php
session_start();
header('Content-Type: application/json');
try {
 require 'db.php';
 if ($_SERVER['REQUEST_METHOD'] === 'GET') { echo json_encode(['data'=>$pdo->query('SELECT * FROM books ORDER BY id DESC')->fetchAll()]); exit; }
 if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['token']) || !hash_equals($_SESSION['token'], $_POST['token'] ?? '')) { http_response_code(403); echo json_encode(['error'=>'Invalid request. Refresh the page.']); exit; }
 $action = $_POST['action'] ?? '';
 $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);
 if ($action === 'delete') {
  if (!$id || $id < 1) throw new InvalidArgumentException('Invalid book ID.');
  $pdo->prepare('DELETE FROM books WHERE id=?')->execute([$id]);
 } elseif (in_array($action,['add','edit'],true)) {
  $fields=['isbn','title','author','publisher','category','language','shelf','copies','acquired','status'];
  $values=[]; foreach($fields as $f){$v=trim($_POST[$f]??''); if($v==='') throw new InvalidArgumentException('All fields are required.'); $values[]=$v;}
  if(filter_var($_POST['copies'],FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>100000]])===false) throw new InvalidArgumentException('Invalid copy count.');
  $d=DateTime::createFromFormat('!Y-m-d',$_POST['acquired']); if(!$d || $d->format('Y-m-d')!==$_POST['acquired']) throw new InvalidArgumentException('Invalid date.');
  foreach(['category'=>['Fiction','Science','History','Technology','Other'],'language'=>['English','Urdu','Other'],'status'=>['Available','Reserved','Maintenance']] as $k=>$allowed) if(!in_array($_POST[$k],$allowed,true)) throw new InvalidArgumentException('Invalid selection.');
  if($action==='add') $pdo->prepare('INSERT INTO books ('.implode(',',$fields).') VALUES ('.implode(',',array_fill(0,10,'?')).')')->execute($values);
  else { if(!$id || $id<1) throw new InvalidArgumentException('Invalid book ID.'); $values[]=$id; $pdo->prepare('UPDATE books SET '.implode('=?,',$fields).'=? WHERE id=?')->execute($values); }
 } else throw new InvalidArgumentException('Unknown action.');
 echo json_encode(['success'=>true]);
} catch (InvalidArgumentException $e) { http_response_code(422); echo json_encode(['error'=>$e->getMessage()]); }
catch (PDOException $e) { http_response_code(500); echo json_encode(['error'=>$e->getCode()==='23000'?'ISBN already exists.':'Database operation failed. Check database setup and field lengths.']); }
