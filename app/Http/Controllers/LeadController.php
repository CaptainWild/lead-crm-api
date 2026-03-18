<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use Illuminate\Http\JsonResponse;

class LeadController extends Controller
{
    public function index(): JsonResponse
    {
        $leads = Lead::with([
            'user',
            'notes' => function ($query) {
                $query->latest()->limit(1);
            },
        ])->paginate(50);

        return response()->json($leads);
    }
}

