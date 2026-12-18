<?php

namespace App\Mail;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\MessageConverter;

/**
 * Sends mail through Brevo's web API instead of SMTP, because Render's free tier
 * blocks the usual email ports. Mail is sent during the request (no queue), so the
 * time limits are short: a slow Brevo must not keep a visitor waiting for long.
 */
class BrevoTransport extends AbstractTransport
{
    private const string ENDPOINT = 'https://api.brevo.com/v3/smtp/email';

    private const int CONNECT_TIMEOUT_SECONDS = 5;

    private const int TIMEOUT_SECONDS = 10;

    public function __construct(private readonly string $apiKey)
    {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        $email = MessageConverter::toEmail($message->getOriginalMessage());

        $payload = array_filter([
            'sender' => $this->formatAddress($email->getFrom()[0]),
            'to' => array_map($this->formatAddress(...), $email->getTo()),
            'replyTo' => isset($email->getReplyTo()[0]) ? $this->formatAddress($email->getReplyTo()[0]) : null,
            'subject' => $email->getSubject(),
            'htmlContent' => $email->getHtmlBody(),
            'textContent' => $email->getTextBody(),
        ]);

        try {
            Http::withHeaders(['api-key' => $this->apiKey])
                ->acceptJson()
                ->connectTimeout(self::CONNECT_TIMEOUT_SECONDS)
                ->timeout(self::TIMEOUT_SECONDS)
                ->post(self::ENDPOINT, $payload)
                ->throw();
        } catch (ConnectionException|RequestException $exception) {
            // Brevo's answer is kept for the log; the key is never part of it.
            throw new TransportException('Brevo did not accept the email: '.$exception->getMessage(), 0, $exception);
        }
    }

    /** @return array{email: string, name?: string} */
    private function formatAddress(Address $address): array
    {
        return array_filter([
            'email' => $address->getAddress(),
            'name' => $address->getName(),
        ]);
    }

    public function __toString(): string
    {
        return 'brevo';
    }
}
