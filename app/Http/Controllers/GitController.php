<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GitController extends Controller
{
    /**
     * Git pull
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function pull(Request $request):JsonResponse
    {
        if ($request->has('secret_key') && $request->get('secret_key') === 'woesZOLG2mqKY2P3658u') {
            exec('cd ../../../ && git reset --hard && git pull --rebase && php artisan migrate --force && php artisan optimize');

            return response()->json([
                'status' => 'Success'
            ]);
        }
        else {
            return response()->json([
                'status' => 'Error',
                'message' => 'Incorrect credentials'
            ], 403);
        }
    }
}
