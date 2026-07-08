<?php

namespace App\Notifications\Messages;

use LaravelFCM\Message\PayloadNotificationBuilder;
use App\Notifications\Messages\CustomPayloadNotification;

class CustomPayloadNotificationBuilder extends PayloadNotificationBuilder // Extends vendor script
{
    protected $image; // New variable

    /**
     * Set image
     *
     * @param string $image
     *
     * @return CustomPayloadNotificationBuilder
     */
    public function setImage($image)
    {
        $this->image = $image;

        return $this;
    }
    /**
     * Get image.
     *
     * @return null|string
     */
    public function getImage()
    {
        return $this->image;
    }
    /**
     * Build an CustomPayloadNotification
     * 
     * @return CustomPayloadNotification
     */
    public function build()
    {
        return new CustomPayloadNotification($this); // Change the object returned
    }
}