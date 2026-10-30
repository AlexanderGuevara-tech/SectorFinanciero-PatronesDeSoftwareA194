<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\View\View;

class ControladorTokensApi extends Controller
{
    public function __invoke(): View
    {
        /** @var User $usuario */
        $usuario = auth()->user();

        return view('api-tokens.index', [
            'title' => 'Token de API',
            'navegacion' => ControladorPanel::navegacion(),
            'usuario' => $usuario->load('roles'),
        ]);
    }
}
