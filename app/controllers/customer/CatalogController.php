<?php

class CatalogController extends Controller
{
    private const PER_PAGE = 12;

    public function index(): void
    {
        $filters = $this->filters();
        $catalog = new Catalog();

        $p    = $_GET['page'] ?? '';
        $page = (is_string($p) && ctype_digit($p)) ? max(1, min(100000, (int) $p)) : 1;

        [$rows, $total] = $catalog->search($filters, $page, self::PER_PAGE);

        // Itna aage ka page maanga ho to aakhri page par le jao
        if (!$rows && $total > 0) {
            $page = (int) ceil($total / self::PER_PAGE);
            [$rows, $total] = $catalog->search($filters, $page, self::PER_PAGE);
        }

        $this->view('products', [
            'title'      => 'Products',
            'filters'    => $filters,
            'rows'       => $rows,
            'total'      => $total,
            'page'       => $page,
            'perPage'    => self::PER_PAGE,
            'pages'      => max(1, (int) ceil($total / self::PER_PAGE)),
            'categories' => $catalog->categoriesWithCount(),
        ]);
    }

    public function show(string $slug): void
    {
        $catalog = new Catalog();
        $product = preg_match('/^[a-z0-9-]{1,220}$/', $slug) ? $catalog->findBySlug($slug) : null;

        if (!$product) {
            http_response_code(404);
            exit('404 - Page not found');
        }

        $id = (int) $product['id'];
        $catalog->addView($id);

        $this->view('product', [
            'title'   => $product['name'],
            'product' => $product,
            'images'  => $catalog->images($id),
            'specs'   => $catalog->specs($id),
            'summary' => $catalog->ratingSummary($id),
            'reviews' => $catalog->reviews($id),
            'related' => $catalog->related($id, (int) $product['category_id']),
        ]);
    }

    // Address se aaye filters ko saaf aur tay shuda shakal mein badalna
    private function filters(): array
    {
        $sort     = $this->str('sort', 20);
        $rating   = $this->str('rating', 1);
        $category = strtolower($this->str('category', 120));
        $min      = $this->money('min');
        $max      = $this->money('max');

        if ($min !== null && $max !== null && $min > $max) {
            [$min, $max] = [$max, $min];
        }

        return [
            'q'        => $this->str('q', 100),
            'category' => preg_match('/^[a-z0-9-]+$/', $category) ? $category : '',
            'min'      => $min,
            'max'      => $max,
            'rating'   => in_array($rating, ['2', '3', '4'], true) ? (int) $rating : 0,
            'stock'    => $this->str('stock', 1) === '1',
            'discount' => $this->str('discount', 1) === '1',
            'sort'     => in_array($sort, ['newest', 'popular', 'bestselling', 'price_asc', 'price_desc'], true) ? $sort : 'newest',
        ];
    }

    // Sirf text lena (koi array bhej kar code ko na tode)
    private function str(string $key, int $max): string
    {
        $value = $_GET[$key] ?? '';

        return is_string($value) ? mb_substr(trim($value), 0, $max) : '';
    }

    private function money(string $key): ?float
    {
        $value = $this->str($key, 12);

        return ($value !== '' && is_numeric($value) && (float) $value >= 0) ? round((float) $value, 2) : null;
    }
}