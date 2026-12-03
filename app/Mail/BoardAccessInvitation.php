<?php

namespace App\Mail;

use App\Models\Board;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class BoardAccessInvitation extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Board $board,
        public string $recipientName,
        public string $recipientEmail,
        public string $loginUrl,
        public string $passwordSetupUrl,
        public string $roleLabel,
    ) {}

    public function build(): self
    {
        return $this->subject('Вам открыт доступ к доске «' . $this->board->title . '»')
            ->view('emails.board-access-invitation');
    }
}
