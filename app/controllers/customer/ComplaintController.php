<?php

class ComplaintController extends Controller
{
    private const CATEGORIES = ['Order issue', 'Payment issue', 'Product quality', 'Delivery', 'Other'];

    private Feedback $f;
    private int $uid;

    public function __construct()
    {
        if (empty($_SESSION['user_id'])) {
            flash('error', 'Please login to submit a complaint.');
            redirect('login');
        }
        $this->uid = (int) $_SESSION['user_id'];
        $this->f   = new Feedback();
    }

    public function index(): void
    {
        $this->screen('list', ['rows' => $this->f->myComplaints($this->uid), 'old' => [], 'errors' => []]);
    }

    public function store(): void
    {
        csrf_verify();

        $user = (new Customer())->find($this->uid) ?: [];
        $d = [
            'name'        => (string) ($user['name'] ?? ''),
            'email'       => (string) ($user['email'] ?? ''),
            'phone'       => $this->clean($_POST['phone'] ?? '', 20),
            'subject'     => $this->clean($_POST['subject'] ?? '', 200),
            'category'    => $this->clean($_POST['category'] ?? '', 40),
            'order'       => strtoupper($this->clean($_POST['order'] ?? '', 40)),
            'description' => $this->clean($_POST['description'] ?? '', 3000),
        ];
        $errors  = [];
        $orderId = null;

        if (mb_strlen($d['subject']) < 3) {
            $errors['subject'] = 'Please enter a subject.';
        }
        if (!in_array($d['category'], self::CATEGORIES, true)) {
            $errors['category'] = 'Please choose a category.';
        }
        if ($d['phone'] !== '' && !preg_match('/^[0-9+\-\s()]{7,20}$/', $d['phone'])) {
            $errors['phone'] = 'Please enter a valid phone number.';
        }
        if (mb_strlen($d['description']) < 10) {
            $errors['description'] = 'Please describe the problem (at least 10 characters).';
        }
        if ($d['order'] !== '') {
            $orderId = $this->f->orderIdFor($this->uid, $d['order']);
            if ($orderId === null) {
                $errors['order'] = 'We could not find this order number in your account.';
            }
        }

        $file = null;
        if (!$errors) {
            try {
                $up   = Upload::receipt($_FILES['attachment'] ?? []);
                $file = $up['name'] ?? null;
            } catch (RuntimeException $e) {
                $errors['attachment'] = $e->getMessage();
            }
        }

        if ($errors) {
            $this->screen('list', ['rows' => $this->f->myComplaints($this->uid), 'old' => $d, 'errors' => $errors], 422);
            return;
        }

        $ticket = $this->f->createComplaint($this->uid, $orderId, $d, $file);
        flash('success', 'Your complaint has been submitted. Your ticket number is ' . $ticket . '.');
        redirect('complaints/' . $ticket);
    }

    public function show(string $ticket): void
    {
        $c = preg_match('/^TKT-[A-Z0-9-]{6,30}$/', $ticket) ? $this->f->myComplaint($ticket, $this->uid) : null;

        if (!$c) {
            http_response_code(404);
            exit('404 - Page not found');
        }

        $this->screen('detail', ['c' => $c, 'replies' => $this->f->publicReplies((int) $c['id'])]);
    }

    private function screen(string $mode, array $data, int $status = 200): void
    {
        http_response_code($status);
        $this->view('complaints', $data + ['mode' => $mode, 'title' => 'Complaints', 'categories' => self::CATEGORIES]);
    }

    private function clean($value, int $max): string
    {
        return is_string($value) ? mb_substr(trim($value), 0, $max) : '';
    }
}