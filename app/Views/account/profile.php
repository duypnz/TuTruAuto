<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/Helpers/view.php';
$title = 'Thông tin hồ sơ';
$user = $user ?? [];
$error = $error ?? null;
$success = $success ?? null;
$passwordError = $passwordError ?? null;
$passwordSuccess = $passwordSuccess ?? null;
ob_start();
?>
<section class="profile-page">
    <div class="profile-container">
        <header class="profile-page-heading">
            <span class="eyebrow"><span></span> TÀI KHOẢN KHÁCH HÀNG</span>
            <h1>Thông tin hồ sơ</h1>
            <p>Quản lý thông tin liên hệ và bảo mật tài khoản Tu Tru Auto của bạn.</p>
        </header>

        <?php if (is_string($error) && $error !== ''): ?><div class="auth-alert profile-page-alert" role="alert"><?= e($error) ?></div><?php endif; ?>
        <?php if (is_string($success) && $success !== ''): ?><div class="profile-success profile-page-alert" role="status"><?= e($success) ?></div><?php endif; ?>

        <div class="profile-settings-grid">
            <section class="profile-settings-card">
                <div class="profile-settings-heading">
                    <span class="profile-settings-icon" aria-hidden="true">◉</span>
                    <div><h2>Thông tin cá nhân</h2><p>Cập nhật thông tin để showroom liên hệ và hỗ trợ bạn.</p></div>
                </div>
                <form method="post" action="<?= e(url('/tai-khoan/ho-so')) ?>" class="profile-settings-form">
                    <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                    <label>Họ và tên<input type="text" name="name" autocomplete="name" maxlength="120" required value="<?= e($user['name'] ?? '') ?>"></label>
                    <label>Email đăng nhập<input type="email" value="<?= e($user['email'] ?? '') ?>" readonly aria-describedby="profile-email-note"><small id="profile-email-note">Email dùng để đăng nhập và không thể chỉnh sửa tại đây.</small></label>
                    <label>Số điện thoại<input type="tel" name="phone" autocomplete="tel" maxlength="30" value="<?= e($user['phone'] ?? '') ?>" placeholder="0901 234 567"></label>
                    <label>Địa chỉ<input type="text" name="address" autocomplete="street-address" maxlength="255" value="<?= e($user['address'] ?? '') ?>" placeholder="Quận, thành phố"></label>
                    <div class="profile-settings-actions"><button class="button button-dark" type="submit">Lưu hồ sơ <span aria-hidden="true">→</span></button></div>
                </form>
            </section>

            <section class="profile-settings-card profile-security-card" id="doi-mat-khau">
                <div class="profile-settings-heading">
                    <span class="profile-settings-icon" aria-hidden="true">⌑</span>
                    <div><h2>Bảo mật tài khoản</h2><p>Đổi mật khẩu định kỳ để bảo vệ tài khoản của bạn.</p></div>
                </div>
                <?php if (is_string($passwordError) && $passwordError !== ''): ?><div class="auth-alert profile-password-alert" role="alert"><?= e($passwordError) ?></div><?php endif; ?>
                <?php if (is_string($passwordSuccess) && $passwordSuccess !== ''): ?><div class="profile-success profile-password-alert" role="status"><?= e($passwordSuccess) ?></div><?php endif; ?>
                <form method="post" action="<?= e(url('/tai-khoan/doi-mat-khau')) ?>" class="profile-settings-form">
                    <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                    <label>Mật khẩu hiện tại<span class="password-input-wrap"><input id="profile-current-password" type="password" name="current_password" autocomplete="current-password" required><button class="password-toggle" type="button" data-password-toggle="profile-current-password" aria-label="Hiển thị mật khẩu" aria-pressed="false"><svg data-eye-icon viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg></button></span></label>
                    <label>Mật khẩu mới<span class="password-input-wrap"><input id="profile-new-password" type="password" name="new_password" autocomplete="new-password" minlength="8" maxlength="200" required><button class="password-toggle" type="button" data-password-toggle="profile-new-password" aria-label="Hiển thị mật khẩu" aria-pressed="false"><svg data-eye-icon viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg></button></span><small>Mật khẩu cần có ít nhất 8 ký tự.</small></label>
                    <label>Nhập lại mật khẩu mới<span class="password-input-wrap"><input id="profile-confirm-password" type="password" name="confirm_password" autocomplete="new-password" minlength="8" maxlength="200" required><button class="password-toggle" type="button" data-password-toggle="profile-confirm-password" aria-label="Hiển thị mật khẩu" aria-pressed="false"><svg data-eye-icon viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg></button></span></label>
                    <div class="profile-settings-actions"><button class="button button-dark" type="submit">Cập nhật mật khẩu</button></div>
                </form>
            </section>
        </div>
    </div>
</section>
<?php $content = ob_get_clean(); require dirname(__DIR__) . '/layouts/main.php'; ?>
