<?php

namespace App\Http\Controllers;

use App\Mail\ContactMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class ContactController extends Controller
{
    /**
     * Forwards a message from the contact form to the shop's inbox.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
        ], [
            'required' => 'Ce champ est requis.',
            'max' => 'Ce champ est trop long.',
            'email' => 'L’adresse email n’est pas valide.',
            'message.min' => 'Le message est trop court.',
        ]);

        Mail::to(config('mail.contact_address'))
            ->send(new ContactMessage($data['name'], $data['email'], $data['message']));

        return response()->json(['message' => 'Message envoyé.'], 201);
    }
}
