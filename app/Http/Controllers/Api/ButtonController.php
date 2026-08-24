<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FormButton;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ButtonController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(['buttons' => FormButton::query()->orderBy('formButtonID')->get()]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'formButtonName' => ['required', 'string', 'max:30'],
            'buttonIDName' => ['nullable', 'string', 'max:20'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        $button = FormButton::create($data + [
            'status' => $data['status'] ?? 1,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
        ]);

        ActivityLogger::record('CREATE', 'ACL_BUTTON', $request->user()->id, 'button', $button->formButtonID, 'Button created: '.$button->formButtonName);

        return response()->json(['button' => $button], 201);
    }

    public function update(Request $request, FormButton $button): JsonResponse
    {
        $data = $request->validate([
            'formButtonName' => ['required', 'string', 'max:30'],
            'buttonIDName' => ['nullable', 'string', 'max:20'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        $button->update($data + [
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('UPDATE', 'ACL_BUTTON', $request->user()->id, 'button', $button->formButtonID, 'Button updated: '.$button->formButtonName);

        return response()->json(['button' => $button->fresh()]);
    }

    public function destroy(Request $request, FormButton $button): JsonResponse
    {
        ActivityLogger::record('DELETE', 'ACL_BUTTON', $request->user()->id, 'button', $button->formButtonID, 'Button deleted: '.$button->formButtonName);

        $button->delete();

        return response()->json(['message' => 'Button deleted.']);
    }
}