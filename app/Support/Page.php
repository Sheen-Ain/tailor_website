<?php

namespace App\Support;

use Illuminate\Http\Response;

class Page
{
    public static function render(string $view, array $data = []): Response
    {
        $page = view($view, $data);

        if (! request()->ajax()) {
            return response($page->render())->header('Vary', 'X-Requested-With');
        }

        $sections = $page->renderSections();

        return response($sections['content'] ?? '')
            ->header('X-Page-Title', rawurlencode(trim($sections['title'] ?? '')))
            ->header('Vary', 'X-Requested-With');
    }
}