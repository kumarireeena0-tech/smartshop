<?php

class HomeController extends Controller
{
    public function index(): void
    {
        $catalog = new Catalog();

        $this->view('home', [
            'title'      => 'Home',
            'banners'    => (new Banner())->active(),
            'categories' => $catalog->categories(),
            'sections'   => [
                'Featured Products'   => $catalog->featured(),
                'Latest Products'     => $catalog->latest(),
                'Best Sellers'        => $catalog->bestSellers(),
                'Discounted Products' => $catalog->discounted(),
            ],
        ]);
    }
}