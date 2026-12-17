<?php
require_once __DIR__ . '/includes/bootstrap.php';
$movies = db()->query("SELECT m.*, COUNT(st.id) AS showtime_count FROM movies m LEFT JOIN showtimes st ON st.movie_id=m.id AND st.status='scheduled' AND st.starts_at>NOW() WHERE m.is_active=1 GROUP BY m.id ORDER BY m.id")->fetchAll();
page_header('Phim đang chiếu');
?>
<section class="hero"><div class="hero-copy"><span class="eyebrow">✦ YOUR MOVIE EXPERIENCE</span><h1>Mỗi bộ phim,<br><em>một thế giới mới.</em></h1><p>Khám phá những câu chuyện đặc sắc và đặt chỗ yêu thích chỉ trong vài bước.</p><a class="button button-primary" href="#movies">Khám phá phim <span>→</span></a></div><div class="hero-orbit"><div class="orbit-ring"></div><div class="orbit-ticket">🎟️</div><span class="orbit-label">BOOK YOUR<br>NEXT MOMENT</span></div></section>
<div class="section-heading" id="movies"><div><span class="eyebrow">NOW SHOWING</span><h2>Phim đang chiếu</h2></div><span class="muted">Chọn phim để xem lịch chiếu</span></div>
<div class="movie-grid">
<?php foreach ($movies as $movie): ?><article class="movie-card"><div class="poster" style="background-image:url('<?=e($movie['poster_url'])?>')"><span class="age-tag"><?=e($movie['age_rating'])?></span><span class="poster-shade"></span><div class="poster-caption"><span><?=e($movie['genre'])?></span><strong><?=e($movie['title'])?></strong></div></div><div class="movie-info"><div class="movie-meta">⏱ <?= (int)$movie['duration_minutes']?> phút <span>•</span> 🎬 <?= (int)$movie['showtime_count']?> suất sắp chiếu</div><p><?=e($movie['description'])?></p><a class="button button-outline" href="showtimes.php?movie_id=<?=(int)$movie['id']?>">Chọn suất chiếu <span>→</span></a></div></article><?php endforeach; ?>
</div>
<?php page_footer(); ?>
