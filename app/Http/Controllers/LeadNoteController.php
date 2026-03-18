<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LeadNoteController extends Controller
{
    public function store(Request $request, Lead $lead): JsonResponse
    {
        $validated = $request->validate([
            'note' => 'required|string',
        ]);

        $note = $lead->notes()->create([
            'note' => $validated['note'],
            'user_id' => Auth::id(),
        ]);

        return response()->json($note, 201);
    }
}

