<?php
declare(strict_types=1);

class Mailer
{
    private string $outbox;

    public function __construct(string $outbox)
    {
        $this->outbox = rtrim($outbox, '/\\');
    }

    public function send(string $to, string $subject, string $body): bool
    {
        if (!is_dir($this->outbox) && !mkdir($this->outbox, 0770, true) && !is_dir($this->outbox)) {
            error_log('Mailer: outbox folder could not be created.');
            return false;
        }

        $message = 'To: ' . $this->singleLine($to) . "\r\n"
            . 'Subject: ' . $this->singleLine($subject) . "\r\n"
            . 'Date: ' . date(DATE_RFC2822) . "\r\n\r\n"
            . $body . "\r\n";

        $file = $this->outbox . DIRECTORY_SEPARATOR . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.txt';
        return file_put_contents($file, $message) !== false;
    }

    private function singleLine(string $value): string
    {
        return str_replace(["\r", "\n"], ' ', $value);
    }
}
