<?php
declare(strict_types=1);
require_once dirname(__DIR__, 3) . '/Helpers/view.php';
use App\Core\Csrf;
$title = $title ?? 'Xe';
$car = $car ?? null;
$errors = $errors ?? [];
$old = $old ?? [];
$brands = $brands ?? [];
$bodyTypes = $bodyTypes ?? [];
$csrf = $csrf ?? Csrf::token();
ob_start();
$val = static function (string $key, string $default = '') use ($car, $old): string {
    if (array_key_exists($key, $old)) {
        return (string) $old[$key];
    }
    if (is_array($car) && array_key_exists($key, $car) && $car[$key] !== null) {
        return (string) $car[$key];
    }
    return $default;
};
$checked = static function (string $key) use ($car, $old): string {
    $v = '';
    if (array_key_exists($key, $old)) {
        $v = (string) $old[$key];
    } elseif (is_array($car) && array_key_exists($key, $car)) {
        $v = (string) $car[$key];
    }
    return $v === '1' || $v === 'true' || $v === 'on' ? 'checked' : '';
};
$galleryValue = (string) ($old['gallery_urls'] ?? '');
if ($galleryValue === '' && is_array($car) && !empty($car['gallery_json'])) {
    $galleryItems = json_decode((string) $car['gallery_json'], true);
    if (is_array($galleryItems)) {
        $mainImage = (string) ($car['image_url'] ?? '');
        $galleryValue = implode("\n", array_filter(
            $galleryItems,
            static fn (mixed $image): bool => is_string($image) && trim($image) !== '' && $image !== $mainImage
        ));
    }
}
$detailsValue = (string) ($old['details_json'] ?? '');
$colorImageValue = (string) ($old['color_images'] ?? '');
if ($detailsValue === '' && is_array($car) && !empty($car['details_json'])) {
    $savedDetails = json_decode((string) $car['details_json'], true) ?: [];
    $detailsValue = (string) json_encode(
        $savedDetails ?: new stdClass(),
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
    $savedColors = is_array($savedDetails['colors'] ?? null) ? $savedDetails['colors'] : [];
    $savedExteriorColors = $savedColors['exterior'] ?? [];
    if (is_array($savedExteriorColors)) {
        $colorImageLines = array_map(
            static function (mixed $color): string {
                if (!is_array($color)) {
                    return '';
                }
                $name = trim((string) ($color['name'] ?? ''));
                $image = trim((string) ($color['image_url'] ?? $color['image'] ?? ''));
                return $name !== '' && $image !== '' ? $name . ' | ' . $image : '';
            },
            $savedExteriorColors
        );
        foreach (is_array($savedColors['image_map'] ?? null) ? $savedColors['image_map'] : [] as $colorName => $imageUrl) {
            $colorImageLines[] = trim((string) $colorName) . ' | ' . trim((string) $imageUrl);
        }
        $colorImageValue = implode("\n", array_filter($colorImageLines));
    }
}
$galleryCount = count(array_filter(
    array_map('trim', preg_split('/\r\n|\r|\n/', $galleryValue) ?: []),
    static fn (string $image): bool => $image !== ''
));
?>
<section class="admin-page admin-car-form-page"><div class="container">
    <div class="admin-heading"><div><span class="eyebrow"><span></span> KHU VỰC QUẢN TRỊ</span><h1><?= e($title) ?></h1><p>Điền thông tin xe. Các trường có dấu * là bắt buộc.</p></div><span class="admin-badge">ADMIN</span></div>
    <?php if (isset($errors['_form'])): ?><div class="auth-alert" role="alert"><?= e($errors['_form']) ?></div><?php endif; ?>
    <div class="admin-panel admin-car-form-panel">
        <div class="admin-car-form-intro"><span class="admin-car-form-icon" aria-hidden="true">✦</span><div><strong>Thông tin mẫu xe</strong><p>Nhập đầy đủ cấu hình và hình ảnh để khách hàng dễ dàng tìm hiểu mẫu xe.</p></div></div>
        <form method="post" action="<?= e($car ? url('/admin/xe/' . (int)$car['id'] . '/cap-nhat') : url('/admin/xe')) ?>" enctype="multipart/form-data" class="auth-form admin-car-form">
            <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
            <label>Tên xe *<input type="text" name="name" maxlength="180" required value="<?= e($val('name')) ?>"><?php if (isset($errors['name'])): ?><small style="color:#c0392b;"><?= e($errors['name']) ?></small><?php endif; ?></label>
            <label>Thương hiệu *<select name="brand" required>
                <option value="">-- Chọn --</option>
                <?php foreach ($brands as $b): ?>
                    <option value="<?= e($b) ?>" <?= $val('brand') === $b ? 'selected' : '' ?>><?= e($b) ?></option>
                <?php endforeach; ?>
            </select><?php if (isset($errors['brand'])): ?><small style="color:#c0392b;"><?= e($errors['brand']) ?></small><?php endif; ?></label>
            <label>Năm sản xuất *<input type="number" name="year" min="1990" max="2100" required value="<?= e($val('year')) ?>"><?php if (isset($errors['year'])): ?><small style="color:#c0392b;"><?= e($errors['year']) ?></small><?php endif; ?></label>
            <label>Kiểu dáng *<select name="body_type" required>
                <option value="">-- Chọn --</option>
                <?php foreach ($bodyTypes as $t): ?>
                    <option value="<?= e($t) ?>" <?= $val('body_type') === $t ? 'selected' : '' ?>><?= e($t) ?></option>
                <?php endforeach; ?>
            </select><?php if (isset($errors['body_type'])): ?><small style="color:#c0392b;"><?= e($errors['body_type']) ?></small><?php endif; ?></label>
            <label>Nhiên liệu *<select name="fuel" required>
                <option value="">-- Chọn --</option>
                <?php foreach (['Xăng','Hybrid','Điện','Dầu'] as $f): ?>
                    <option value="<?= e($f) ?>" <?= $val('fuel') === $f ? 'selected' : '' ?>><?= e($f) ?></option>
                <?php endforeach; ?>
            </select><?php if (isset($errors['fuel'])): ?><small style="color:#c0392b;"><?= e($errors['fuel']) ?></small><?php endif; ?></label>
            <label>Hộp số *<input type="text" name="transmission" maxlength="50" required value="<?= e($val('transmission')) ?>" placeholder="Tự động 8 cấp"><?php if (isset($errors['transmission'])): ?><small style="color:#c0392b;"><?= e($errors['transmission']) ?></small><?php endif; ?></label>
            <label>Giá (VND) *<input type="number" name="price" min="1" required value="<?= e($val('price')) ?>"><?php if (isset($errors['price'])): ?><small style="color:#c0392b;"><?= e($errors['price']) ?></small><?php endif; ?></label>
            <label>Giá khuyến mãi (VND)<input type="number" name="discount_price" min="1" value="<?= e($val('discount_price')) ?>" placeholder="Để trống nếu không khuyến mãi"><?php if (isset($errors['discount_price'])): ?><small style="color:#c0392b;"><?= e($errors['discount_price']) ?></small><?php endif; ?></label>
            <label>Số xe hiện có tại cửa hàng<input type="number" name="stock_quantity" min="0" step="1" value="<?= e($val('stock_quantity')) ?>" placeholder="Để trống nếu chưa xác nhận"><?php if (isset($errors['stock_quantity'])): ?><small style="color:#c0392b;"><?= e($errors['stock_quantity']) ?></small><?php endif; ?><small>Nhập 0 khi chắc chắn đã hết; để trống nếu chưa kiểm kê.</small></label>
            <label>Thời gian nhận xe khi hết hàng (ngày)<input type="number" name="lead_time_days" min="1" max="365" step="1" required value="<?= e($val('lead_time_days', '21')) ?>"><?php if (isset($errors['lead_time_days'])): ?><small style="color:#c0392b;"><?= e($errors['lead_time_days']) ?></small><?php endif; ?></label>
            <label>Tình trạng xe<select name="condition_type">
                <option value="new" <?= $val('condition_type', 'new') === 'new' ? 'selected' : '' ?>>Xe mới</option>
            </select><?php if (isset($errors['condition_type'])): ?><small style="color:#c0392b;"><?= e($errors['condition_type']) ?></small><?php endif; ?></label>
            <label>Mã xe<input type="text" name="car_code" maxlength="40" value="<?= e($val('car_code')) ?>" placeholder="Tự tạo nếu để trống"><?php if (isset($errors['car_code'])): ?><small style="color:#c0392b;"><?= e($errors['car_code']) ?></small><?php endif; ?></label>
            <label>Trạng thái *<select name="status">
                <?php foreach (['available'=>'Đang bán','reserved'=>'Đã đặt cọc','sold'=>'Đã bán','hidden'=>'Ẩn'] as $k=>$v): ?>
                    <option value="<?= e($k) ?>" <?= $val('status', 'available') === $k ? 'selected' : '' ?>><?= e($v) ?></option>
                <?php endforeach; ?>
            </select></label>
            <label>Badge<input type="text" name="badge" maxlength="80" value="<?= e($val('badge')) ?>" placeholder="Mới, Hot, Khuyến mãi..."><?php if (isset($errors['badge'])): ?><small style="color:#c0392b;"><?= e($errors['badge']) ?></small><?php endif; ?></label>
            <label>Mô tả<textarea name="description" rows="4"><?= e($val('description')) ?></textarea></label>
            <label>Ảnh thư viện (<?= $galleryCount ?> ảnh; mỗi dòng một URL HTTPS hoặc đường dẫn uploads/cars/...)<textarea name="gallery_urls" rows="6" placeholder="https://..."><?= e($galleryValue) ?></textarea><small>Nên có 10 ảnh phụ chụp đúng mẫu xe, ngoài ảnh đại diện. Chỉ thêm ảnh showroom sở hữu hoặc được phép sử dụng.</small><?php if (isset($errors['gallery_urls'])): ?><small style="color:#c0392b;"><?= e($errors['gallery_urls']) ?></small><?php endif; ?></label>
            <label>Ảnh theo màu ngoại thất (mỗi dòng: màu | URL ảnh)<textarea name="color_images" rows="4" placeholder="Trắng | https://example.com/xe-trang.jpg&#10;Đen | uploads/cars/xe-den.jpg"><?= e($colorImageValue) ?></textarea><small>Khi khách chọn màu, ảnh chính sẽ đổi theo. Ảnh cần là URL HTTPS hoặc đường dẫn uploads/cars/...</small><?php if (isset($errors['color_images'])): ?><small style="color:#c0392b;"><?= e($errors['color_images']) ?></small><?php endif; ?></label>
            <label>Video giới thiệu (URL HTTPS)<input type="url" name="video_url" maxlength="1000" value="<?= e($val('video_url')) ?>" placeholder="https://..."><?php if (isset($errors['video_url'])): ?><small style="color:#c0392b;"><?= e($errors['video_url']) ?></small><?php endif; ?></label>
            <label>Thông số, phiên bản và trang bị (JSON)<textarea name="details_json" rows="18" spellcheck="false"><?= e($detailsValue ?: '{}') ?></textarea><small>Nhập đầy đủ specs: engine, displacement, power, torque, transmission, fuel, consumption, dimensions, wheelbase, ground_clearance, seats, doors, tank, trunk, origin. Xe cũ thêm mileage, owners, license_plate, inspection. Thêm variants, colors, options, safety, comfort, highlights, pros, cons.</small><?php if (isset($errors['details_json'])): ?><small style="color:#c0392b;"><?= e($errors['details_json']) ?></small><?php endif; ?></label>
            <label style="display:flex;align-items:center;gap:8px;"><input type="checkbox" name="featured" value="1" <?= $checked('featured') ?>> Xe nổi bật</label>
            <label>Ảnh xe <?= $car ? '(để trống nếu giữ ảnh cũ)' : '*' ?>
                <?php if ($car): ?><div style="margin:6px 0;"><img src="<?= e(image_src($car['image_url'])) ?>" alt="" style="width:120px;height:80px;object-fit:cover;border-radius:6px;"></div><?php endif; ?>
                <input type="file" name="image" accept="image/jpeg,image/png,image/webp" <?= $car ? '' : 'required' ?>>
                <?php if (isset($errors['image'])): ?><small style="color:#c0392b;"><?= e($errors['image']) ?></small><?php endif; ?>
            </label>
            <button class="button button-dark auth-submit" type="submit"><?= $car ? 'Cập nhật xe' : 'Thêm xe' ?> <span>→</span></button>
        </form>
        <p class="admin-car-form-back"><a href="<?= e(url('/admin/xe')) ?>">← Quay lại danh sách xe</a></p>
    </div>
</div></section>
<?php $content = ob_get_clean(); require dirname(__DIR__, 2) . '/layouts/main.php'; ?>
