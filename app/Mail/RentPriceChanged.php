<?php
namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class RentPriceChanged extends Mailable
{
    use Queueable, SerializesModels;

    public $mlsNumber, $oldRent, $newRent, $url;

    public function __construct($mlsNumber, $oldRent, $newRent, $url)
    {
        $this->mlsNumber = $mlsNumber;
        $this->oldRent = $oldRent;
        $this->newRent = $newRent;
        $this->url = $url;
    }

    public function build()
    {
        return $this->subject("Rent Changed for MLS #$this->mlsNumber")
            ->view('emails.rent_changed');
    }
}
