<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Headers;

abstract class TrackedMailable extends Mailable
{
    public function headers(): Headers
    {
        return new Headers(text: BackstageMailHeaders::forMailer());
    }
}
