<?php

namespace App\Http\Controllers;

use App\Models\Liga;
use App\Services\DatabaseSyncService;
use Illuminate\Http\Request;

class ApiSyncController extends Controller
{
    public function export(Request $request, DatabaseSyncService $sync)
    {
        $verification = $sync->verifyExportRequest($request);
        $headers = [
            'Cache-Control' => 'no-store, private',
            'X-Robots-Tag' => 'noindex, nofollow',
        ];

        if (!$verification['ok']) {
            return response()->json([
                'message' => $verification['reason'],
            ], $verification['status'], $headers);
        }

        return response()->json(
            $sync->buildExportPayload(Liga::current()),
            200,
            $headers,
            JSON_UNESCAPED_UNICODE
        );
    }
}
