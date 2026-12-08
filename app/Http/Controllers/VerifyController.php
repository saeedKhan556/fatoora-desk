<?php

namespace App\Http\Controllers;

use App\Services\ZatcaQr;
use Illuminate\Http\Request;

class VerifyController extends Controller
{
    public function __invoke(Request $request)
    {
        // A "+" in a URL can arrive as a space, so restore it
        $code = str_replace(' ', '+', trim((string) $request->query('code')));

        $fields = null;
        $invalid = false;
        $vatOk = null;

        if ($code !== '') {
            $fields = ZatcaQr::decode($code);

            if ($fields === null) {
                $invalid = true;
            } elseif (isset($fields[4], $fields[5]) && is_numeric($fields[4]) && is_numeric($fields[5])) {
                $base = (float) $fields[4] - (float) $fields[5];
                $vatOk = $base > 0 && abs(round($base * 0.15, 2) - (float) $fields[5]) <= 0.01;
            }
        }

        return view('verify', compact('code', 'fields', 'invalid', 'vatOk'));
    }
}