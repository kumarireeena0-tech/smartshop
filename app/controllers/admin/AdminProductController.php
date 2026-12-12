<?php

class AdminProductController extends Controller
{
    private const MAX_IMAGES = 8;

    protected string $portal = 'admin';
    private Product $products;

    public function __construct()
    {
        require_admin();
        $this->products = new Product();
    }

    public function index(): void
    {
        $search  = trim((string) ($_GET['q'] ?? ''));
        $page    = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 10;

        [$rows, $total] = $this->products->paginate($search, $page, $perPage);

        $this->view('products', [
            'title'  => 'Products',
            'active' => 'products',
            'rows'   => $rows,
            'total'  => $total,
            'search' => $search,
            'page'   => $page,
            'pages'  => max(1, (int) ceil($total / $perPage)),
        ], 'admin');
    }

    public function create(): void
    {
        $this->showForm(null, ['status' => 1, 'stock_quantity' => 0, 'specs_text' => ''], []);
    }

    public function store(): void
    {
        csrf_verify();

        [$data, $specs, $errors] = $this->collect(null);
        $files = $this->uploadedFiles();
        $saved = [];

        if (count($files) > self::MAX_IMAGES) {
            $errors['images'] = 'You can upload up to ' . self::MAX_IMAGES . ' images.';
        }

        // Pehle jaanch, phir tasveerein save
        if (!$errors) {
            try {
                foreach ($files as $file) {
                    $saved[] = Upload::image($file, 'products');
                }
            } catch (RuntimeException $e) {
                $errors['images'] = $e->getMessage();
                $this->discard($saved);
            }
        }

        if ($errors) {
            $this->showForm(null, $this->posted(), $errors, 422);
            return;
        }

        $data['slug'] = $this->products->makeSlug($data['name']);
        $productId    = $this->products->insert($data);

        $this->products->saveSpecs($productId, $specs);
        foreach ($saved as $file) {
            $this->products->addImage($productId, $file);
        }
        $this->products->fixPrimary($productId);

        flash('success', 'Product created successfully.');
        redirect('admin/products');
    }

    public function edit(string $id): void
    {
        $product = $this->find($id);
        $old     = $product + ['specs_text' => $this->products->specsText((int) $product['id'])];

        $this->showForm($product, $old, []);
    }

    public function update(string $id): void
    {
        csrf_verify();

        $product   = $this->find($id);
        $productId = (int) $product['id'];

        [$data, $specs, $errors] = $this->collect($productId);

        $existing = array_map('intval', array_column($this->products->images($productId), 'id'));
        $remove   = array_values(array_intersect($existing, array_map('intval', (array) ($_POST['remove_images'] ?? []))));
        $files    = $this->uploadedFiles();
        $saved    = [];

        if ((count($existing) - count($remove)) + count($files) > self::MAX_IMAGES) {
            $errors['images'] = 'A product can have up to ' . self::MAX_IMAGES . ' images.';
        }

        if (!$errors) {
            try {
                foreach ($files as $file) {
                    $saved[] = Upload::image($file, 'products');
                }
            } catch (RuntimeException $e) {
                $errors['images'] = $e->getMessage();
                $this->discard($saved);
            }
        }

        if ($errors) {
            $this->showForm($product, $this->posted(), $errors, 422);
            return;
        }

        foreach ($remove as $imageId) {
            Upload::delete('products', $this->products->removeImage($productId, $imageId));
        }
        foreach ($saved as $file) {
            $this->products->addImage($productId, $file);
        }
        $this->products->fixPrimary($productId, (int) ($_POST['primary_image'] ?? 0));

        $this->products->update($productId, $data);
        $this->products->saveSpecs($productId, $specs);

        flash('success', 'Product updated successfully.');
        redirect('admin/products');
    }

    public function destroy(string $id): void
    {
        csrf_verify();

        $product = $this->find($id);

        foreach ($this->products->images((int) $product['id']) as $image) {
            Upload::delete('products', $image['image_path']);
        }
        $this->products->delete((int) $product['id']);

        flash('success', 'Product deleted.');
        redirect('admin/products');
    }

    // Form ka data saaf karna aur jaanchna
    private function collect(?int $ignoreId): array
    {
        $name  = $this->post('name');
        $sku   = $this->post('sku');
        $catId = (int) $this->post('category_id');
        $price = $this->post('price');
        $disc  = $this->post('discount_price');
        $stock = $this->post('stock_quantity');
        $short = $this->post('short_description');
        $desc  = $this->post('description');
        $errors = [];

        if ($name === '' || mb_strlen($name) > 200) {
            $errors['name'] = 'Name is required and must be 200 characters or fewer.';
        }

        if (!preg_match('/^[A-Za-z0-9._-]{2,50}$/', $sku)) {
            $errors['sku'] = 'SKU must be 2-50 characters: letters, numbers, dot, dash or underscore.';
        } elseif ($this->products->skuExists($sku, $ignoreId)) {
            $errors['sku'] = 'This SKU is already used by another product.';
        }

        if ($catId < 1 || !(new Category())->find($catId)) {
            $errors['category_id'] = 'Please choose a category.';
        }

        $priceValue = round((float) $price, 2);
        if (!is_numeric($price) || $priceValue <= 0 || $priceValue > 99999999.99) {
            $errors['price'] = 'Enter a valid price greater than 0.';
        }

        $discountValue = null;
        if ($disc !== '') {
            $d = round((float) $disc, 2);
            if (!is_numeric($disc) || $d <= 0 || $d >= $priceValue) {
                $errors['discount_price'] = 'Discount price must be greater than 0 and lower than the price.';
            } else {
                $discountValue = $d;
            }
        }

        if (!ctype_digit($stock) || (int) $stock > 999999) {
            $errors['stock_quantity'] = 'Stock must be a whole number from 0 to 999999.';
        }
        if (mb_strlen($short) > 500) {
            $errors['short_description'] = 'Short description must be 500 characters or fewer.';
        }
        if (mb_strlen($desc) > 10000) {
            $errors['description'] = 'Description must be 10000 characters or fewer.';
        }

        [$specs, $specError] = $this->parseSpecs($this->post('specs'));
        if ($specError !== null) {
            $errors['specs'] = $specError;
        }

        $data = [
            'category_id'       => $catId,
            'name'              => $name,
            'sku'               => $sku,
            'short_description' => $short !== '' ? $short : null,
            'description'       => $desc !== '' ? $desc : null,
            'price'             => $priceValue,
            'discount_price'    => $discountValue,
            'stock_quantity'    => (int) $stock,
            'is_featured'       => isset($_POST['is_featured']) ? 1 : 0,
            'is_best_seller'    => isset($_POST['is_best_seller']) ? 1 : 0,
            'status'            => isset($_POST['status']) ? 1 : 0,
        ];

        return [$data, $specs, $errors];
    }

    // "Colour: Red" jaisi lines ko (naam, value) ke joron mein badalna
    private function parseSpecs(string $text): array
    {
        $pairs = [];

        foreach (preg_split('/\r\n|\r|\n/', $text) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            $parts = explode(':', $line, 2);
            $name  = trim($parts[0]);
            $value = trim($parts[1] ?? '');

            if ($name === '' || $value === '' || mb_strlen($name) > 100 || mb_strlen($value) > 255) {
                return [[], 'Each specification must look like "Name: Value" (name up to 100, value up to 255 characters).'];
            }
            $pairs[] = [$name, $value];
        }

        if (count($pairs) > 20) {
            return [[], 'You can add up to 20 specifications.'];
        }

        return [$pairs, null];
    }

    // $_FILES['images'] ka dhancha ek ek file ke hisaab se seedha karna
    private function uploadedFiles(): array
    {
        $f = $_FILES['images'] ?? null;
        if (!$f || !is_array($f['name'])) {
            return [];
        }

        $files = [];
        foreach ($f['name'] as $i => $name) {
            if ($f['error'][$i] === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $files[] = [
                'name'     => $name,
                'type'     => $f['type'][$i],
                'tmp_name' => $f['tmp_name'][$i],
                'error'    => $f['error'][$i],
                'size'     => $f['size'][$i],
            ];
        }

        return $files;
    }

    private function discard(array $names): void
    {
        foreach ($names as $name) {
            Upload::delete('products', $name);
        }
    }

    // Form se aaya hua text (sirf text, array nahi)
    private function post(string $key): string
    {
        $value = $_POST[$key] ?? '';

        return is_string($value) ? trim($value) : '';
    }

    // Galti hone par form mein wahi bhara hua wapas dikhane ke liye
    private function posted(): array
    {
        $old = [];
        foreach (['name', 'sku', 'category_id', 'price', 'discount_price', 'stock_quantity', 'short_description', 'description'] as $key) {
            $old[$key] = $this->post($key);
        }

        $old['specs_text']     = $this->post('specs');
        $old['is_featured']    = isset($_POST['is_featured']) ? 1 : 0;
        $old['is_best_seller'] = isset($_POST['is_best_seller']) ? 1 : 0;
        $old['status']         = isset($_POST['status']) ? 1 : 0;

        return $old;
    }

    private function find(string $id): array
    {
        $product = ctype_digit($id) ? $this->products->find((int) $id) : null;

        if (!$product) {
            http_response_code(404);
            exit('404 - Page not found');
        }

        return $product;
    }

    private function showForm(?array $product, array $old, array $errors, int $http = 200): void
    {
        http_response_code($http);

        $this->view('product_form', [
            'title'      => $product ? 'Edit Product' : 'New Product',
            'active'     => 'products',
            'product'    => $product,
            'old'        => $old,
            'errors'     => $errors,
            'images'     => $product ? $this->products->images((int) $product['id']) : [],
            'categories' => (new Category())->all('name ASC'),
        ], 'admin');
    }
}