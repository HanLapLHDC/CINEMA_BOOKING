<?php
require_once __DIR__ . '/includes/bootstrap.php';
$movieId=filter_input(INPUT_GET,'movie_id',FILTER_VALIDATE_INT); if(!$movieId){http_response_code(400);exit('Invalid movie.');}
$st=db()->prepare('SELECT * FROM movies WHERE id=? AND is_active=1');$st->execute([$movieId]);$movie=$st->fetch();if(!$movie){http_response_code(404);exit('Movie not found.');}
$st=db()->prepare("SELECT st.*,sc.screen_name,(SELECT COUNT(*) FROM showtime_seats ss WHERE ss.showtime_id=st.id AND ss.status='available') AS available_count FROM showtimes st JOIN screens sc ON sc.id=st.screen_id WHERE st.movie_id=? AND st.status='scheduled' AND st.starts_at>NOW() ORDER BY st.starts_at");$st->execute([$movieId]);$times=$st->fetchAll();
page_header('Chọn suất chiếu'); ?>
<div class="page-intro"><a class="back-link" href="index.php">← Quay lại phim</a><span class="eyebrow">SELECT A SHOWTIME</span><h1><?=e($movie['title'])?></h1><p><?=e($movie['genre'])?> · <?= (int)$movie['duration_minutes']?> phút · <?=e($movie['age_rating'])?></p></div>
<div class="showtime-list"><?php foreach($times as $t): ?><a class="showtime-card" href="seats.php?showtime_id=<?=(int)$t['id']?>"><div><span class="eyebrow"><?=date('d/m/Y',strtotime($t['starts_at']))?></span><h3><?=date('H:i',strtotime($t['starts_at']))?></h3><p><?=e($t['screen_name'])?> · Còn <?= (int)$t['available_count']?> ghế</p></div><div class="showtime-price"><strong><?=money($t['base_price'])?></strong><span>Chọn ghế →</span></div></a><?php endforeach; ?><?php if(!$times): ?><div class="empty-state">Hiện chưa có suất chiếu phù hợp.</div><?php endif; ?></div>
<?php page_footer(); ?>
