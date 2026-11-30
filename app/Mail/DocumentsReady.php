<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class DocumentsReady extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public array $files)
    {
    }

    public function build(): self
    {
        $message = $this
            ->subject('Arquivos .docx solicitados')
            ->text('emails.documents-ready');

        foreach ($this->files as $file) {
            if (is_file($file)) {
                $message->attach($file);
            }
        }

        return $message;
    }
}
