<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
if($_SERVER['REQUEST_METHOD']!=='POST'){header('Location: index.php');exit;}
verify_csrf();
$showtimeId=filter_var($_POST['showtime_id']??null,FILTER_VALIDATE_INT);
$seatIds=$_POST['seat_ids']??[];
if(!$showtimeId||!is_array($seatIds)||count($seatIds)<1||count($seatIds)>8){$_SESSION['flash_error']='Vui lòng chọn từ 1 đến 8 ghế.';header('Location: index.php');exit;}
$seatIds=array_values(array_unique(array_filter(array_map('intval',$seatIds),fn($v)=>$v>0)));
if(count($seatIds)<1){$_SESSION['flash_error']='Danh sách ghế không hợp lệ.';header('Location: index.php');exit;}
$pdo=db();
try{
 $pdo->beginTransaction();
 // Lock the inventory rows for this showtime. Concurrent requests for the same seat must wait here.
 $placeholders=implode(',',array_fill(0,count($seatIds),'?'));
 $params=array_merge([$showtimeId],$seatIds);
 $lock=$pdo->prepare("SELECT ss.seat_id,ss.status,s.seat_type FROM showtime_seats ss JOIN seats s ON s.id=ss.seat_id WHERE ss.showtime_id=? AND ss.seat_id IN ($placeholders) ORDER BY ss.seat_id FOR UPDATE");
 $lock->execute($params);$locked=$lock->fetchAll();
 if(count($locked)!==count($seatIds))throw new RuntimeException('Một hoặc nhiều ghế không thuộc suất chiếu này.');
 foreach($locked as $seat){if($seat['status']!=='available')throw new RuntimeException('Rất tiếc, có ghế vừa được người khác đặt. Vui lòng chọn ghế khác.');}
 $showStmt=$pdo->prepare("SELECT base_price,status,starts_at FROM showtimes WHERE id=? FOR UPDATE");$showStmt->execute([$showtimeId]);$show=$showStmt->fetch();
 if(!$show||$show['status']!=='scheduled'||strtotime($show['starts_at'])<=time())throw new RuntimeException('Suất chiếu không còn khả dụng.');
 $total=0;foreach($locked as $seat)$total+=(float)$show['base_price']+($seat['seat_type']==='vip'?20000:0);
 $code=strtoupper(bin2hex(random_bytes(6)));
 $insert=$pdo->prepare("INSERT INTO bookings(booking_code,user_id,showtime_id,total_amount) VALUES(?,?,?,?)");$insert->execute([$code,$_SESSION['user_id'],$showtimeId,$total]);$bookingId=(int)$pdo->lastInsertId();
 $update=$pdo->prepare("UPDATE showtime_seats SET status='booked' WHERE showtime_id=? AND seat_id=? AND status='available'");
 $add=$pdo->prepare('INSERT INTO booking_seats(booking_id,showtime_id,seat_id,price) VALUES(?,?,?,?)');
 foreach($locked as $seat){$update->execute([$showtimeId,$seat['seat_id']]);if($update->rowCount()!==1)throw new RuntimeException('Ghế vừa được đặt bởi người khác.');$price=(float)$show['base_price']+($seat['seat_type']==='vip'?20000:0);$add->execute([$bookingId,$showtimeId,$seat['seat_id'],$price]);}
 $pdo->commit();header('Location: booking_success.php?id='.$bookingId);exit;
}catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();$_SESSION['flash_error']=$ex instanceof RuntimeException?$ex->getMessage():'Không thể hoàn tất đặt vé. Vui lòng thử lại.';header('Location: seats.php?showtime_id='.(int)$showtimeId);exit;}
