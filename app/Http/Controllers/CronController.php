<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Webklex\IMAP\Facades\Client;
use Illuminate\Support\Facades\File;

class CronController extends Controller
{
    public function fetchDailyCsvEmails()
    {
        Artisan::call('mail:fetch-daily');
        return response()->json([
            'status'  => 'success',
            'message' => 'Daily CSV emails fetched successfully.'
        ]);
    }
}
