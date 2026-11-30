<?php

namespace App\Services;

use RuntimeException;
use Throwable;
use Webklex\PHPIMAP\ClientManager;

/** Lê a caixa de e-mail por IMAP. Configure em PUSH_IMAP_* no .env. */
class CaixaImap implements CaixaDePush
{
    private mixed $pasta = null;

    public function naoLidas(int $limite): iterable
    {
        foreach ($this->pasta()->query()->unseen()->setFetchFlags(false)->limit($limite)->get() as $mensagem) {
            try {
                $corpo = (string) ($mensagem->getTextBody() ?: $mensagem->getHTMLBody());

                yield [
                    'id' => (string) $mensagem->getUid(),
                    'assunto' => (string) $mensagem->getSubject(),
                    'corpo' => $corpo,
                    'data' => $this->data($mensagem),
                ];
            } catch (Throwable $e) {
                // uma mensagem estranha não pode parar a importação das outras
                report($e);
            }
        }
    }

    public function marcarLida(string $id): void
    {
        try {
            $this->pasta()->query()->getMessageByUid($id)?->setFlag('Seen');
        } catch (Throwable $e) {
            report($e);
        }
    }

    private function data(mixed $mensagem): ?string
    {
        try {
            return $mensagem->getDate()?->first()?->format('Y-m-d');
        } catch (Throwable $e) {
            return null;
        }
    }

    private function pasta(): mixed
    {
        if ($this->pasta !== null) {
            return $this->pasta;
        }

        $config = config('services.push');

        if (empty($config['host']) || empty($config['username'])) {
            throw new RuntimeException('Caixa do push não configurada. Preencha PUSH_IMAP_HOST, PUSH_IMAP_USERNAME e PUSH_IMAP_PASSWORD no .env.');
        }

        try {
            $cliente = (new ClientManager)->make([
                'host' => $config['host'],
                'port' => (int) $config['port'],
                'encryption' => $config['encryption'] ?: false,
                'validate_cert' => (bool) $config['validar_certificado'],
                'username' => $config['username'],
                'password' => $config['password'],
                'protocol' => 'imap',
            ]);
            $cliente->connect();

            $pasta = $cliente->getFolderByPath($config['pasta']);
        } catch (Throwable $e) {
            report($e);
            throw new RuntimeException('Não foi possível entrar na caixa de e-mail do push: '.$e->getMessage());
        }

        if ($pasta === null) {
            throw new RuntimeException("A pasta \"{$config['pasta']}\" não existe nessa caixa de e-mail.");
        }

        return $this->pasta = $pasta;
    }
}
