<?php

namespace App\Services;

use App\Models\ImapAccount;
use Carbon\Carbon;
use Webklex\PHPIMAP\ClientManager;

class ImapInboxService
{
    /**
     * @return array<int, array{uid: int, subject: string, from: string, date: string, seen: bool}>
     */
    public function recentMessages(ImapAccount $account): array
    {
        return $this->withInbox($account, function ($folder): array {
            $messages = $folder->messages()
                ->all()
                ->setFetchBody(false)
                ->setFetchFlags(true)
                ->setFetchOrderDesc()
                ->limit(30)
                ->get();

            $items = [];

            foreach ($messages as $message) {
                $from = $message->getFrom()->first();
                $date = $message->getDate()->toString();

                $items[] = [
                    'uid' => (int) $message->getUid(),
                    'subject' => $message->getSubject()->toString() ?: '(Sans objet)',
                    'from' => $from?->mail ?? (string) $from ?: 'Expéditeur inconnu',
                    'date' => $date !== '' ? Carbon::parse($date)->toDateTimeString() : '',
                    'seen' => $message->hasFlag('seen') || $message->hasFlag('answered'),
                ];
            }

            return $items;
        });
    }

    /**
     * @return array{subject: string, from: string, to: string, date: string, body: string}
     */
    public function message(ImapAccount $account, int $uid): array
    {
        return $this->withInbox($account, function ($folder) use ($uid): array {
            $message = $folder->messages()->getMessageByUid($uid);
            $from = $message->getFrom()->first();
            $to = $message->getTo()->first();
            $date = $message->getDate()->toString();
            $body = $message->getTextBody();

            if ($body === '') {
                $body = html_entity_decode(strip_tags($message->getHTMLBody()), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }

            if (! $message->hasFlag('seen') && ! $message->setFlag('Seen')) {
                throw new \RuntimeException('Impossible de marquer ce message comme lu sur le serveur IMAP.');
            }

            return [
                'subject' => $message->getSubject()->toString() ?: '(Sans objet)',
                'from' => $from?->mail ?? (string) $from ?: 'Expéditeur inconnu',
                'to' => $to?->mail ?? (string) $to ?: '',
                'date' => $date !== '' ? Carbon::parse($date)->toDateTimeString() : '',
                'body' => trim($body),
            ];
        });
    }

    private function withInbox(ImapAccount $account, callable $callback): mixed
    {
        $client = new ClientManager([
            'accounts' => [
                'default' => [
                    'host' => $account->host,
                    'port' => $account->port,
                    'protocol' => 'imap',
                    'encryption' => $account->encryption,
                    'validate_cert' => true,
                    'username' => $account->username,
                    'password' => $account->password,
                    'timeout' => 15,
                ],
            ],
        ])->account();

        $client->connect();

        try {
            $folder = $client->getFolder('INBOX');

            if ($folder === null) {
                throw new \RuntimeException('Le dossier INBOX est introuvable sur ce compte.');
            }

            return $callback($folder);
        } finally {
            if ($client->isConnected()) {
                $client->disconnect();
            }
        }
    }
}
