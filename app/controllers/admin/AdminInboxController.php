<?php

class AdminInboxController extends Controller
{
    private const PER = 15;
    private const STATUS = [
        'reviews'    => ['pending', 'approved', 'rejected'],
        'messages'   => ['unread', 'read', 'responded'],
        'complaints' => ['submitted', 'under_review', 'in_progress', 'resolved', 'closed'],
    ];

    protected string $portal = 'admin';
    private Feedback $f;

    public function __construct()
    {
        require_admin();
        $this->f = new Feedback();
    }

    public function customers(): void
    {
        [$flt, $page] = $this->filters('customers');
        [$rows, $total] = $this->f->customers($flt['q'], $page, self::PER);
        $this->show('customers', $rows, $total, $page, $flt);
    }

    public function reviews(): void
    {
        [$flt, $page] = $this->filters('reviews');
        [$rows, $total] = $this->f->reviews($flt['status'], $flt['q'], $page, self::PER);
        $this->show('reviews', $rows, $total, $page, $flt);
    }

    public function messages(): void
    {
        [$flt, $page] = $this->filters('messages');
        [$rows, $total] = $this->f->messages($flt['status'], $flt['q'], $page, self::PER);
        $this->show('messages', $rows, $total, $page, $flt);
    }

    public function complaints(): void
    {
        [$flt, $page] = $this->filters('complaints');
        [$rows, $total] = $this->f->complaints($flt['status'], $flt['q'], $page, self::PER);
        $replies = $this->f->repliesFor(array_map('intval', array_column($rows, 'id')));
        $this->show('complaints', $rows, $total, $page, $flt, ['replies' => $replies]);
    }

    public function toggleCustomer(string $id): void
    {
        csrf_verify();
        $this->f->toggleCustomer($this->id($id));
        flash('success', 'Customer updated.');
        redirect('admin/customers');
    }

    public function reviewAction(string $id, string $action): void
    {
        csrf_verify();
        $id = $this->id($id);

        if ($action === 'delete') {
            $this->f->deleteReview($id);
        } elseif (in_array($action, ['approve', 'reject'], true)) {
            $this->f->setReview($id, $action === 'approve' ? 'approved' : 'rejected');
        } else {
            $this->gone();
        }

        flash('success', 'Review updated.');
        redirect('admin/reviews');
    }

    public function messageAction(string $id, string $action): void
    {
        csrf_verify();
        $id = $this->id($id);

        if ($action === 'delete') {
            $this->f->deleteMessage($id);
        } elseif (in_array($action, ['read', 'responded'], true)) {
            $this->f->setMessage($id, $action);
        } else {
            $this->gone();
        }

        flash('success', 'Message updated.');
        redirect('admin/messages');
    }

    public function complaintReply(string $id): void
    {
        csrf_verify();
        $message = $this->text($_POST['message'] ?? '', 3000);
        $type    = $this->text($_POST['type'] ?? '', 20);

        if (mb_strlen($message) < 2 || !in_array($type, ['reply', 'internal_note'], true)) {
            flash('error', 'Please write a message.');
        } else {
            $this->f->reply($this->id($id), (int) $_SESSION['admin_id'], $type, $message);
            flash('success', $type === 'reply' ? 'Reply saved. (Email is not enabled, so it is shown to the customer in their account.)' : 'Internal note saved.');
        }
        redirect('admin/complaints');
    }

    public function complaintStatus(string $id): void
    {
        csrf_verify();
        $status   = $this->text($_POST['status'] ?? '', 20);
        $priority = $this->text($_POST['priority'] ?? '', 10);

        if (!in_array($status, self::STATUS['complaints'], true) || !in_array($priority, ['low', 'medium', 'high'], true)) {
            $this->gone();
        }
        $this->f->setComplaint($this->id($id), $status, $priority);
        flash('success', 'Complaint updated.');
        redirect('admin/complaints');
    }

    // Attachment sirf admin ke login ke baad, storage se
    public function attachment(string $id): void
    {
        $name = ctype_digit($id) ? $this->f->attachment((int) $id) : null;
        $file = ROOT_PATH . '/storage/receipts/' . basename((string) $name);

        if (!$name || !preg_match('/^[a-f0-9]{32}\.(jpg|png|webp|pdf)$/', $name) || !is_file($file)) {
            $this->gone();
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file);
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'], true)) {
            $this->gone();
        }

        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($file));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        readfile($file);
        exit;
    }

    private function filters(string $kind): array
    {
        $status = $this->text($_GET['status'] ?? '', 20);
        if (!in_array($status, self::STATUS[$kind] ?? [], true)) {
            $status = '';
        }
        $p = $this->text($_GET['page'] ?? '', 6);

        return [
            ['q' => $this->text($_GET['q'] ?? '', 100), 'status' => $status],
            ctype_digit($p) ? max(1, min(100000, (int) $p)) : 1,
        ];
    }

    private function show(string $kind, array $rows, int $total, int $page, array $flt, array $extra = []): void
    {
        $this->view('inbox', $extra + [
            'kind' => $kind, 'title' => ucfirst($kind), 'active' => $kind, 'rows' => $rows, 'total' => $total,
            'pg' => $page, 'pages' => max(1, (int) ceil($total / self::PER)), 'flt' => $flt,
            'statuses' => self::STATUS[$kind] ?? [],
        ], 'admin');
    }

    private function id(string $id): int
    {
        if (!ctype_digit($id)) {
            $this->gone();
        }

        return (int) $id;
    }

    private function text($value, int $max): string
    {
        return is_string($value) ? mb_substr(trim($value), 0, $max) : '';
    }

    private function gone(): void
    {
        http_response_code(404);
        exit('404 - Page not found');
    }
}