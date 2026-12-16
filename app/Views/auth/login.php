<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/Helpers/view.php';
$title = 'Đăng nhập';
$error = $error ?? null;
ob_start();
?>
<section class="auth-section auth-page auth-login-page">
    <div class="auth-layout">
        <aside class="auth-side-panel">
            <span class="eyebrow"><span></span> TU TRU AUTO</span>
            <h2>Chào mừng bạn<br>trở lại.</h2>
            <p>Đăng nhập để tiếp tục hành trình tìm kiếm và sở hữu chiếc xe phù hợp.</p>
            <div class="auth-benefits">
                <div><span aria-hidden="true">✓</span><p><strong>Theo dõi đơn hàng</strong><small>Cập nhật trạng thái đặt cọc và lịch nhận xe.</small></p></div>
                <div><span aria-hidden="true">✓</span><p><strong>Lưu xe yêu thích</strong><small>Quản lý những mẫu xe bạn đang quan tâm.</small></p></div>
                <div><span aria-hidden="true">✓</span><p><strong>Nhận hỗ trợ thuận tiện</strong><small>Lưu thông tin liên hệ trong tài khoản của bạn.</small></p></div>
            </div>
            <a class="auth-side-link" href="<?= e(url('/xe')) ?>">Khám phá danh sách xe <span aria-hidden="true">→</span></a>
        </aside>
        <div class="auth-card">
            <span class="auth-card-kicker">TÀI KHOẢN KHÁCH HÀNG</span>
            <h1>Đăng nhập</h1>
            <p class="auth-intro">Nhập email và mật khẩu để tiếp tục.</p>
            <?php if (is_string($error) && $error !== ''): ?><div class="auth-alert" role="alert"><?= e($error) ?></div><?php endif; ?>
            <form method="post" action="<?= e(url('/dang-nhap')) ?>" class="auth-form">
                <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                <label>Email<input type="email" name="email" autocomplete="email" maxlength="190" required value="<?= e($_POST['email'] ?? '') ?>" placeholder="ban@email.com"></label>
                <label>Mật khẩu<span class="password-input-wrap"><input id="login-password" type="password" name="password" autocomplete="current-password" required placeholder="Nhập mật khẩu"><button class="password-toggle" type="button" data-password-toggle="login-password" aria-label="Hiển thị mật khẩu" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg></button></span></label>
                <button class="button button-dark auth-submit" type="submit">Đăng nhập <span aria-hidden="true">→</span></button>
            </form>
            <p class="auth-switch">Chưa có tài khoản? <a href="<?= e(url('/dang-ky')) ?>">Tạo tài khoản</a></p>
        </div>
    </div>
</section>
<?php $content = ob_get_clean(); require dirname(__DIR__) . '/layouts/main.php'; ?>
