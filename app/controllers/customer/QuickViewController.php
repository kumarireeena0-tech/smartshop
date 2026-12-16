<?php

class QuickViewController extends Controller
{
    public function show(string $slug): void
    {
        $c = new Catalog();
        $p = preg_match('/^[a-z0-9-]{1,220}$/', $slug) ? $c->findBySlug($slug) : null;

        if (!$p) {
            $this->json(['error' => 'Not found'], 404);
        }

        $price  = (float) $p['price'];
        $sale   = $p['discount_price'] !== null ? (float) $p['discount_price'] : null;
        $onSale = $sale !== null && $sale > 0 && $sale < $price;
        $stock  = (int) $p['stock_quantity'];
        $images = array_map(fn($i) => url('uploads/products/' . $i['image_path']), $c->images((int) $p['id']));
        $sum    = $c->ratingSummary((int) $p['id']);

        $this->json([
            'id'     => (int) $p['id'],
            'name'   => $p['name'],
            'price'  => money($onSale ? $sale : $price),
            'old'    => $onSale ? money($price) : '',
            'images' => $images ?: [asset('customer/images/placeholder.svg')],
            'short'  => (string) ($p['short_description'] ?: mb_substr((string) $p['description'], 0, 200)),
            'stock'  => $stock > 0 ? 'In stock' : 'Out of stock',
            'max'    => max(1, min($stock, 20)),
            'canBuy' => $stock > 0,
            'rating' => $sum['average'] !== null ? $sum['average'] . ' (' . (int) $sum['total'] . ' reviews)' : '',
            'link'   => url('/product/' . $p['slug']),
        ]);
    }
}