<?php

namespace App\Http\Controllers;

use App\Support\Page;
use Illuminate\Http\Response;

class PageController extends Controller
{
    public function home(): Response
    {
        return Page::render('modules.home.index');
    }

    public function soon(string $page): Response
    {
        return Page::render('modules.soon', ['page' => $page]);
    }
}