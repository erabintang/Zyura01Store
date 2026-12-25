<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Satu mailable untuk seluruh notifikasi akun & pesanan.
 * Membuat 1 template konsisten (brand ZYURA01) tanpa banyak kelas duplikat.
 */
class ZyuraMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array<int, array{label: string, value: string}>  $rows
     * @param  array<int, string>  $files  path file absolut yang dilampirkan
     */
    public function __construct(
        public string $subjectLine,
        public string $heading,
        public array $lines = [],
        public array $rows = [],
        public ?string $actionUrl = null,
        public ?string $actionLabel = null,
        public array $files = [],
        public string $preheader = '',
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.zyura');
    }

    public function build(): static
    {
        foreach ($this->files as $path) {
            if ($path && is_file($path)) {
                $this->attach($path);
            }
        }

        return $this;
    }
}
