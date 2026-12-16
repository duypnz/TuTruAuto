<?php
declare(strict_types=1);
require_once dirname(__DIR__, 3) . '/Helpers/view.php';
use App\Core\Csrf;

$title = 'Quản lý bình luận';
$reviews = $reviews ?? [];
$flash = $flash ?? null;
$currentPage = $currentPage ?? 1;
$totalPages = $totalPages ?? 1;
$totalReviews = $totalReviews ?? count($reviews);
ob_start();
?>
<section class="admin-page">
    <div class="container">
        <div class="admin-heading">
            <div><span class="eyebrow"><span></span> TƯƠNG TÁC KHÁCH HÀNG</span><h1>Quản lý bình luận</h1><p>Xem và xóa các bình luận về xe do khách hàng gửi.</p></div>
            <span class="admin-badge"><?= (int) $totalReviews ?> bình luận</span>
        </div>
        <?php if (is_string($flash) && $flash !== ''): ?><div class="profile-success" role="status"><?= e($flash) ?></div><?php endif; ?>
        <div class="admin-panel admin-review-panel">
            <?php if ($reviews): ?>
                <div class="admin-review-list">
                    <?php foreach ($reviews as $review): ?>
                    <article class="admin-review-item">
                        <div class="admin-review-main">
                            <div class="admin-review-meta">
                                <strong><?= e($review['customer_name']) ?></strong>
                                <span><?= e($review['customer_email']) ?></span>
                            </div>
                            <a href="<?= e(url('/xe/' . $review['car_slug'])) ?>" class="admin-review-car"><?= e($review['car_name']) ?> <span>↗</span></a>
                            <p><?= nl2br(e($review['content'])) ?></p>
                            <small><?= e(date('d/m/Y H:i', strtotime($review['created_at']))) ?></small>
                        </div>
                        <form method="post" action="<?= e(url('/admin/binh-luan/' . (int) $review['id'] . '/xoa')) ?>" onsubmit="return confirm('Xóa bình luận này?');">
                            <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
                            <button type="submit" class="button admin-delete-button">Xóa bình luận</button>
                        </form>
                    </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p>Chưa có bình luận nào.</p>
            <?php endif; ?>
        </div>
        <?php if ($totalPages > 1): ?>
            <nav class="pagination" aria-label="Phân trang bình luận">
                <?php if ($currentPage > 1): ?><a class="pagination-link" href="<?= e(url('/admin/binh-luan?page=' . ($currentPage - 1))) ?>" aria-label="Trang trước">‹</a><?php endif; ?>
                <?php for ($pageNumber = 1; $pageNumber <= $totalPages; $pageNumber++): ?>
                    <?php if ($pageNumber === $currentPage): ?><span class="pagination-link is-current" aria-current="page"><?= $pageNumber ?></span>
                    <?php else: ?><a class="pagination-link" href="<?= e(url('/admin/binh-luan?page=' . $pageNumber)) ?>" aria-label="Trang <?= $pageNumber ?>"><?= $pageNumber ?></a><?php endif; ?>
                <?php endfor; ?>
                <?php if ($currentPage < $totalPages): ?><a class="pagination-link" href="<?= e(url('/admin/binh-luan?page=' . ($currentPage + 1))) ?>" aria-label="Trang tiếp theo">›</a><?php endif; ?>
            </nav>
        <?php endif; ?>
    </div>
</section>
<?php $content = ob_get_clean(); require dirname(__DIR__, 2) . '/layouts/main.php'; ?>
