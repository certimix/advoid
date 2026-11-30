<?php

namespace App\Http\Controllers;

use App\Models\Documento;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class BaixarDocumento
{
    /** Sempre como anexo: o navegador não executa nem exibe o que foi enviado. */
    public function __invoke(Request $request, Documento $documento)
    {
        abort_unless($documento->escritorio_id === $request->user()->escritorio_id, 403);

        $disco = Storage::disk('local');
        abort_unless($disco->exists($documento->arquivo_path), 404);

        $extensao = pathinfo($documento->arquivo_path, PATHINFO_EXTENSION);
        $nome = str_replace(['/', '\\', '%'], '-', $documento->nome);
        if ($extensao !== '' && ! str_ends_with(mb_strtolower($nome), '.'.$extensao)) {
            $nome .= '.'.$extensao;
        }

        return $disco->download($documento->arquivo_path, $nome, ['X-Content-Type-Options' => 'nosniff']);
    }
}
