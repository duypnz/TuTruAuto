<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Csrf;
use App\Models\Car;

final class ReviewController extends Controller
{
    public function index(): void
    {
        $this->requireAdmin();
        $cars = new Car();
        $perPage = 20;
        $totalReviews = $cars->reviewCount();
        $totalPages = max(1, (int) ceil($totalReviews / $perPage));
        $requestedPage = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
        $page = max(1, min($totalPages, $requestedPage === false ? 1 : $requestedPage));
        $this->render('admin/reviews/index', [
            'title' => 'Quản lý bình luận',
            'reviews' => $cars->allReviews($perPage, ($page - 1) * $perPage),
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'totalReviews' => $totalReviews,
            'flash' => $this->takeFlash(),
            'csrf' => Csrf::token(),
        ]);
    }

    public function delete(array $params): void
    {
        $this->requireAdmin();
        if (!Csrf::valid($_POST['_csrf'] ?? null)) {
            http_response_code(419);
            echo 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang.';
            return;
        }

        $id = (int) ($params['id'] ?? 0);
        $_SESSION['_flash'] = (new Car())->deleteReview($id)
            ? 'Đã xóa bình luận.'
            : 'Không tìm thấy bình luận cần xóa.';
        $this->redirect('/admin/binh-luan');
    }

    private function takeFlash(): ?string
    {
        $message = $_SESSION['_flash'] ?? null;
        unset($_SESSION['_flash']);

        return is_string($message) ? $message : null;
    }
}
