<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;

/**
 * 產品首頁：只介紹功能。網站是給個人記錄自己的戰績，不列出其他使用者的賽事。
 */
class HomeController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('public/Home');
    }
}
