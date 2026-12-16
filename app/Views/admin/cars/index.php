<?php
declare(strict_types=1);
require_once dirname(__DIR__, 3) . '/Helpers/view.php';
use App\Core\Csrf;
$title = $title ?? 'Quản lý xe';
$flash = $flash ?? null;
$cars = $cars ?? [];
ob_start();
?>
<section class="admin-page admin-cars-page"><div class="container">
    <div class="admin-heading"><div><span class="eyebrow"><span></span> KHU VỰC QUẢN TRỊ</span><h1>Quản lý xe</h1><p>Theo dõi thông tin, tồn kho và trạng thái kinh doanh của các mẫu xe.</p></div><span class="admin-badge"><?= count($cars) ?> mẫu xe</span></div>
    <?php if (is_string($flash)): ?><div class="auth-alert admin-cars-flash" role="status"><?= e($flash) ?></div><?php endif; ?>
    <div class="admin-cars-toolbar"><div><strong>Danh mục xe</strong><span><?= count($cars) ?> xe trong hệ thống</span></div><div class="admin-cars-actions"><a class="button button-dark" href="<?= e(url('/admin/xe/them')) ?>"><span aria-hidden="true">＋</span> Thêm xe mới</a><a class="admin-cars-back" href="<?= e(url('/admin')) ?>">← Tổng quan</a></div></div>
    <div class="admin-panel admin-cars-table-panel">
        <?php if ($cars): ?>
        <div class="admin-cars-table-scroll"><table class="admin-data-table admin-car-table">
            <thead><tr><th>Xe</th><th>Hãng / năm</th><th>Giá bán</th><th>Tồn kho</th><th>Thư viện ảnh</th><th>Trạng thái</th><th>Nổi bật</th><th>Thao tác</th></tr></thead>
            <tbody>
            <?php foreach ($cars as $car): ?>
                <?php $gallery = json_decode((string) ($car['gallery_json'] ?? ''), true); $galleryCount = is_array($gallery) ? count(array_filter($gallery, static fn (mixed $image): bool => is_string($image) && $image !== $car['image_url'])) : 0; ?>
                <?php $carStatus = ['available' => 'Đang bán', 'reserved' => 'Đã đặt cọc', 'sold' => 'Đã bán', 'hidden' => 'Đang ẩn'][$car['status']] ?? (string) $car['status']; ?>
                <tr>
                    <td><div class="admin-car-identity"><img src="<?= e(image_src($car['image_url'])) ?>" alt=""><div><strong><?= e($car['name']) ?></strong><small><?= e($car['slug']) ?></small></div></div></td>
                    <td><strong><?= e($car['brand']) ?></strong><small><?= e($car['year']) ?></small></td>
                    <td><strong class="admin-car-price"><?= money($car['price']) ?></strong><?php if (!empty($car['discount_price'])): ?><small>Ưu đãi <?= money($car['discount_price']) ?></small><?php endif; ?></td>
                    <td><strong><?= $car['stock_quantity'] === null ? 'Chưa kiểm kê' : (int) $car['stock_quantity'] . ' xe' ?></strong><small>Nhận xe sau <?= (int) ($car['lead_time_days'] ?? 21) ?> ngày nếu hết hàng</small></td>
                    <td><strong><?= $galleryCount ?> ảnh phụ</strong><small><?= $galleryCount >= 10 ? 'Đã đủ ảnh phụ' : 'Còn thiếu ' . (10 - $galleryCount) . ' ảnh' ?></small></td>
                    <td><span class="admin-car-status status-<?= e((string) $car['status']) ?>"><?= e($carStatus) ?></span></td>
                    <td><?= (int) $car['featured'] === 1 ? '<span class="admin-car-featured">★ Nổi bật</span>' : '<span class="admin-car-standard">Thông thường</span>' ?></td>
                    <td><div class="admin-car-row-actions">
                        <a class="admin-car-edit" href="<?= e(url('/admin/xe/' . (int)$car['id'] . '/sua')) ?>">Sửa</a>
                        <form method="post" action="<?= e(url('/admin/xe/' . (int)$car['id'] . '/xoa')) ?>" onsubmit="return confirm('Xóa xe này?');">
                            <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
                            <button type="submit" class="admin-car-delete">Xóa</button>
                        </form>
                    </div></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
        <?php else: ?>
            <div class="admin-cars-empty"><span>🚘</span><h2>Chưa có xe trong danh mục</h2><p>Thêm mẫu xe đầu tiên để bắt đầu quản lý kho và thông tin kinh doanh.</p><a class="button button-dark" href="<?= e(url('/admin/xe/them')) ?>">Thêm xe đầu tiên</a></div>
        <?php endif; ?>
    </div>
</div></section>
<?php $content = ob_get_clean(); require dirname(__DIR__, 2) . '/layouts/main.php'; ?>
