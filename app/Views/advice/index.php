<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/Helpers/view.php';
$title = 'Đặt lịch tư vấn';
$success = $success ?? null;
$error = $error ?? null;
ob_start();
?>
<section class="section advice-page">
    <div class="container advice-container">
        <?php if ($success): ?><div class="profile-success advice-alert" role="status"><?= e($success) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="auth-alert advice-alert" role="alert"><?= e($error) ?></div><?php endif; ?>

        <div class="advice-layout">
            <aside class="advice-intro-panel">
                <span class="eyebrow"><span></span> TƯ VẤN CÙNG TU TRU AUTO</span>
                <h1>Chọn chiếc xe phù hợp với <em>bạn</em></h1>
                <p class="advice-lead">Để lại nhu cầu của bạn. Chuyên viên sẽ liên hệ trong giờ làm việc để cùng trao đổi về mẫu xe, lịch lái thử và phương án tài chính.</p>
                <div class="advice-benefit-list">
                    <div><span aria-hidden="true">01</span><p><strong>Tư vấn theo nhu cầu</strong><small>Chọn dòng xe phù hợp với mục đích sử dụng và ngân sách.</small></p></div>
                    <div><span aria-hidden="true">02</span><p><strong>Hẹn lịch lái thử</strong><small>Trao đổi thời gian thuận tiện để trải nghiệm xe.</small></p></div>
                    <div><span aria-hidden="true">03</span><p><strong>Hỗ trợ phương án mua</strong><small>Giải đáp về đặt cọc, trả góp và các bước mua xe.</small></p></div>
                </div>
                <div class="advice-response-note"><span aria-hidden="true">✓</span><span><strong>Thông tin của bạn được tiếp nhận</strong><small>Vui lòng để lại số điện thoại chính xác để chúng tôi liên hệ.</small></span></div>
            </aside>

            <section class="advice-form-card">
                <header class="advice-form-heading"><span>GỬI YÊU CẦU</span><h2>Đặt lịch tư vấn</h2><p>Các mục có dấu * là bắt buộc.</p></header>
                <form method="post" action="<?= e(url('/tu-van')) ?>" class="advice-form">
                    <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                    <label>Họ và tên <span>*</span><input name="customer_name" autocomplete="name" maxlength="120" required value="<?= e($_SESSION['user']['name'] ?? '') ?>" placeholder="Nguyễn Văn An"></label>
                    <label>Số điện thoại <span>*</span><input name="phone" type="tel" autocomplete="tel" maxlength="30" required value="<?= e($_SESSION['user']['phone'] ?? '') ?>" placeholder="0901 234 567"></label>
                    <label>Email <small>Không bắt buộc</small><input name="email" type="email" autocomplete="email" maxlength="190" value="<?= e($_SESSION['user']['email'] ?? '') ?>" placeholder="ban@email.com"></label>
                    <label>Dòng xe quan tâm <small>Không bắt buộc</small><input name="car_interest" maxlength="180" placeholder="Ví dụ: SUV 7 chỗ, Toyota Alphard"></label>
                    <label class="advice-message-field">Nội dung cần tư vấn <span>*</span><textarea name="message" rows="5" maxlength="2000" required placeholder="Nhu cầu sử dụng, ngân sách, thời gian dự kiến mua xe, yêu cầu lái thử hoặc trả góp..."></textarea></label>
                    <button class="button button-dark" type="submit">Gửi yêu cầu tư vấn <span aria-hidden="true">→</span></button>
                    <small class="advice-form-footnote">Bằng việc gửi biểu mẫu, bạn đồng ý để Tu Tru Auto liên hệ về yêu cầu này.</small>
                </form>
            </section>
        </div>
    </div>
</section>
<?php $content = ob_get_clean(); require dirname(__DIR__) . '/layouts/main.php'; ?>
