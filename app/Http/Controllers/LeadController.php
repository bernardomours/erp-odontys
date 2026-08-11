<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use Illuminate\Http\Request;

class LeadController extends Controller
{
    /**
     * Recebe o formulário de interesse da landing. O modal já apontava pra cá, mas a rota
     * nunca existiu — quem preenchesse levava 404 e o contato se perdia.
     */
    public function store(Request $request)
    {
        $dados = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
            'plano' => ['nullable', 'string', 'max:50'],
            'periodo' => ['nullable', 'in:Mensal,Anual'],
        ], [
            'name.required' => 'Informe seu nome.',
            'email.required' => 'Informe um e-mail para contato.',
            'email.email' => 'Esse e-mail não parece válido.',
            'phone.required' => 'Informe um telefone ou WhatsApp.',
        ]);

        Lead::create($dados);

        return back()->with('success', 'Recebemos seu contato. Retornamos em breve!');
    }
}
