<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;

class UsersController extends Controller
{
    public function index(Request $request)
    {
        $busca = trim((string) $request->input('busca'));

        $usuarios = User::query()
            ->select(['id', 'name', 'email', 'is_master'])
            ->withCount('documentTemplates')
            ->when($busca !== '', function ($query) use ($busca) {
                $query->where(function ($query) use ($busca) {
                    $query->where('name', 'like', "%{$busca}%")
                        ->orWhere('email', 'like', "%{$busca}%");
                });
            })
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Pages/admin/Usuarios', [
            'usuarios' => $usuarios,
            'busca' => $busca,
        ]);
    }
}
