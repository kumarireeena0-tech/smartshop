<?php

class PageController extends Controller
{
    private const THANKS = 'Thank you! Your message has been sent. We will get back to you soon.';

    private Content $content;

    public function __construct()
    {
        $this->content = new Content();
    }

    public function about(): void
    {
        $doc = $this->content->page('about-us');
        $this->missing($doc);

        $this->view('page', [
            'title'   => $doc['title'],
            'doc'     => $doc,
            'isAbout' => true,
            'team'    => $this->content->team(),
        ]);
    }

    public function show(string $slug): void
    {
        $doc = preg_match('/^[a-z0-9-]{1,100}$/', $slug) ? $this->content->page($slug) : null;
        $this->missing($doc);

        $this->view('page', [
            'title'   => $doc['title'],
            'doc'     => $doc,
            'isAbout' => false,
            'team'    => [],
        ]);
    }

    public function contact(): void
    {
        $this->view('contact', ['title' => 'Contact Us', 'old' => [], 'errors' => []]);
    }

    public function send(): void
    {
        csrf_verify();

        // Bots ka jaal: insaan ko ye khana nazar hi nahi aata, bot bhar deta hai
        if ($this->text('website') !== '') {
            flash('success', self::THANKS);
            redirect('contact');
        }

        $old = [
            'name'    => $this->text('name'),
            'email'   => strtolower($this->text('email')),
            'phone'   => $this->text('phone'),
            'subject' => $this->text('subject'),
            'message' => $this->text('message'),
        ];
        $errors = [];

        if ($old['name'] === '' || mb_strlen($old['name']) > 100) {
            $errors['name'] = 'Please enter your name (up to 100 characters).';
        }
        if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($old['email']) > 150) {
            $errors['email'] = 'Please enter a valid email address.';
        }
        if ($old['phone'] !== '' && !preg_match('/^[0-9+\-\s()]{7,20}$/', $old['phone'])) {
            $errors['phone'] = 'Please enter a valid phone number.';
        }
        if ($old['subject'] === '' || mb_strlen($old['subject']) > 200) {
            $errors['subject'] = 'Please enter a subject (up to 200 characters).';
        }
        if (mb_strlen($old['message']) < 10 || mb_strlen($old['message']) > 3000) {
            $errors['message'] = 'Your message must be between 10 and 3000 characters.';
        }
        if (!$errors && time() - (int) ($_SESSION['contact_at'] ?? 0) < 30) {
            $errors['form'] = 'Please wait a few seconds before sending another message.';
        }

        if ($errors) {
            http_response_code(422);
            $this->view('contact', ['title' => 'Contact Us', 'old' => $old, 'errors' => $errors]);
            return;
        }

        $this->content->saveMessage($old);
        $_SESSION['contact_at'] = time();

        flash('success', self::THANKS);
        redirect('contact');
    }

    private function missing(?array $doc): void
    {
        if (!$doc) {
            http_response_code(404);
            exit('404 - Page not found');
        }
    }

    // Form se sirf text lena (koi array bhej kar code ko na tode)
    private function text(string $key): string
    {
        $value = $_POST[$key] ?? '';

        return is_string($value) ? mb_substr(trim($value), 0, 10000) : '';
    }
}