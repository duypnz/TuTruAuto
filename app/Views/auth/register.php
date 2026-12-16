<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/Helpers/view.php';
$title = 'Tạo tài khoản';
$error = $error ?? null;
ob_start();
?>
<section class="auth-section auth-page auth-register-page">
    <div class="auth-layout">
        <aside class="auth-side-panel">
            <span class="eyebrow"><span></span> BẮT ĐẦU HÀNH TRÌNH</span>
            <h2>Mua xe dễ dàng,<br>đồng hành dài lâu.</h2>
            <p>Tạo tài khoản Tu Tru Auto để lưu lại lựa chọn và quản lý yêu cầu mua xe của bạn.</p>
            <div class="auth-benefits">
                <div><span aria-hidden="true">01</span><p><strong>Lưu xe bạn quan tâm</strong><small>Dễ dàng quay lại những mẫu xe yêu thích.</small></p></div>
                <div><span aria-hidden="true">02</span><p><strong>Quản lý yêu cầu đặt cọc</strong><small>Xem thông tin thanh toán và trạng thái đơn.</small></p></div>
                <div><span aria-hidden="true">03</span><p><strong>Nhận tư vấn phù hợp</strong><small>Để lại thông tin để chuyên viên hỗ trợ.</small></p></div>
            </div>
            <a class="auth-side-link" href="<?= e(url('/xe')) ?>">Xem danh sách xe <span aria-hidden="true">→</span></a>
        </aside>
        <div class="auth-card">
            <span class="auth-card-kicker">TÀI KHOẢN KHÁCH HÀNG</span>
            <h1>Tạo tài khoản</h1>
            <p class="auth-intro">Điền thông tin bên dưới để đăng ký.</p>
            <?php if (is_string($error) && $error !== ''): ?><div class="auth-alert" role="alert"><?= e($error) ?></div><?php endif; ?>
            <form method="post" action="<?= e(url('/dang-ky')) ?>" class="auth-form">
                <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                <label>Họ và tên<input type="text" name="name" autocomplete="name" maxlength="120" required value="<?= e($_POST['name'] ?? '') ?>" placeholder="Nguyễn Văn An"></label>
                <label>Email<input type="email" name="email" autocomplete="email" maxlength="190" required value="<?= e($_POST['email'] ?? '') ?>" placeholder="ban@email.com"></label>
                <label>Mật khẩu<span class="password-input-wrap"><input id="register-password" type="password" name="password" autocomplete="new-password" minlength="8" maxlength="200" required placeholder="Ít nhất 8 ký tự"><button class="password-toggle" type="button" data-password-toggle="register-password" aria-label="Hiển thị mật khẩu" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg></button></span><small>Mật khẩu cần có ít nhất 8 ký tự.</small></label>
                <button class="button button-dark auth-submit" type="submit">Tạo tài khoản <span aria-hidden="true">→</span></button>
            </form>
            <p class="auth-switch">Đã có tài khoản? <a href="<?= e(url('/dang-nhap')) ?>">Đăng nhập</a></p>
        </div>
    </div>
</section>
<?php $content = ob_get_clean(); require dirname(__DIR__) . '/layouts/main.php'; ?>
