<?php

class AdminSettingsController extends Controller
{
    private const IMAGES = ['site_logo' => 'Website logo', 'favicon' => 'Favicon'];
    private const GROUPS = [
        'General' => [
            'site_name' => ['Website name', 'text', 100], 'currency_symbol' => ['Currency symbol', 'text', 10],
            'low_stock_threshold' => ['Low-stock alert at (quantity)', 'number'], 'website_status' => ['Website is online', 'checkbox'],
        ],
        'Business' => [
            'business_email' => ['Business email', 'email', 150], 'business_phone' => ['Business phone', 'text', 30],
            'business_address' => ['Business address', 'text', 255], 'business_hours' => ['Business hours', 'text', 100],
            'map_embed_url' => ['Google Maps embed link', 'url', 500],
        ],
        'Social links' => [
            'facebook_url' => ['Facebook link', 'url', 255], 'instagram_url' => ['Instagram link', 'url', 255],
            'twitter_url' => ['X (Twitter) link', 'url', 255], 'whatsapp_number' => ['WhatsApp number', 'text', 20],
        ],
        'Footer' => [
            'footer_description' => ['Footer description', 'textarea', 500], 'copyright_text' => ['Copyright text', 'text', 200],
        ],
        'About page' => [
            'about_mission' => ['Mission', 'textarea', 1000], 'about_vision' => ['Vision', 'textarea', 1000],
            'about_history' => ['Company history', 'textarea', 3000],
        ],
    ];

    protected string $portal = 'admin';

    public function __construct()
    {
        require_admin();
    }

    public function index(): void
    {
        $this->screen((new Setting())->allKeyed(), []);
    }

    public function update(): void
    {
        csrf_verify();

        $s       = new Setting();
        $current = $s->allKeyed();
        $new     = [];
        $errors  = [];

        foreach (self::GROUPS as $items) {
            foreach ($items as $key => $meta) {
                [$label, $type] = $meta;
                $max = $meta[2] ?? 255;

                if ($type === 'checkbox') {
                    $new[$key] = isset($_POST[$key]) ? '1' : '0';
                    continue;
                }

                $raw = $_POST[$key] ?? '';
                $v   = is_string($raw) ? trim($raw) : '';

                if ($v === '') {
                    if ($key === 'site_name') {
                        $errors[$key] = 'Website name is required.';
                    }
                } elseif ($type === 'email' && !filter_var($v, FILTER_VALIDATE_EMAIL)) {
                    $errors[$key] = 'Enter a valid email address.';
                } elseif ($type === 'url' && !preg_match('#^https?://\S+$#i', $v)) {
                    $errors[$key] = 'Enter a link starting with http:// or https://.';
                } elseif ($type === 'number' && (!ctype_digit($v) || strlen($v) > 6)) {
                    $errors[$key] = 'Enter a whole number.';
                } elseif (mb_strlen($v) > $max) {
                    $errors[$key] = $label . ' is too long.';
                }
                $new[$key] = $v;
            }
        }

        $files = [];
        if (!$errors) {
            foreach (array_keys(self::IMAGES) as $key) {
                try {
                    $file = Upload::image($_FILES[$key] ?? [], 'settings');
                } catch (RuntimeException $e) {
                    $errors[$key] = $e->getMessage();
                    break;
                }
                if ($file !== null) {
                    $files[$key] = $file;
                } elseif (!empty($_POST['remove_' . $key])) {
                    $files[$key] = '';
                }
            }
        }

        if ($errors) {
            foreach ($files as $f) {
                Upload::delete('settings', $f !== '' ? $f : null);
            }
            $this->screen($current, $errors, $new, 422);
            return;
        }

        foreach ($new as $key => $v) {
            $s->save($key, $v);
        }
        foreach ($files as $key => $f) {
            Upload::delete('settings', $current[$key] ?? null);
            $s->save($key, $f);
        }

        flash('success', 'Settings saved.');
        redirect('admin/settings');
    }

    private function screen(array $values, array $errors, array $old = [], int $status = 200): void
    {
        http_response_code($status);
        $this->view('settings', [
            'title' => 'Settings', 'active' => 'settings', 'groups' => self::GROUPS, 'images' => self::IMAGES,
            'values' => $values, 'old' => $old, 'errors' => $errors,
        ], 'admin');
    }
}