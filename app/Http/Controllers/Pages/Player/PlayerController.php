<?php

namespace App\Http\Controllers\Pages\Player;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PlayerController extends Controller
{
    public function index()
    {
        return Inertia::render('Pages/player/indexPlayer');
    }
    public function search()
    {
        return Inertia::render('Pages/player/searchPlayer');
    }
}
