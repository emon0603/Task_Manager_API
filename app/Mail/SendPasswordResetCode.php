<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class SendPasswordResetCode extends Mailable
{
    use Queueable, SerializesModels;

    public $code;
    public $expiresAt;

    public function __construct($code, $expiresAt)
    {
        $this->code = $code;
        $this->expiresAt = $expiresAt;
    }

    public function build()
    {
        return $this->subject('Your Password Recovery Verification Code')
                    ->view('emails.password_code')
                    ->with(['code' => $this->code]);
    }
}
