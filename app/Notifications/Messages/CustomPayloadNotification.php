<?php

namespace App\Notifications\Messages;

use LaravelFCM\Message\PayloadNotification;
use App\Notifications\Messages\CustomPayloadNotificationBuilder;

class CustomPayloadNotification extends PayloadNotification // Extends vendor script
{
    protected $image; // New variable

    /**
     * CustomPayloadNotificationBuilder constructor.
     *
     * @param CustomPayloadNotificationBuilder $builder
     */
    public function __construct(CustomPayloadNotificationBuilder $builder) // Change the type of parameter
    {
        $this->title = $builder->getTitle();
        $this->body = $builder->getBody();
        $this->icon = $builder->getIcon();
        $this->sound = $builder->getSound();
        $this->badge = $builder->getBadge();
        $this->tag = $builder->getTag();
        $this->color = $builder->getColor();
        $this->clickAction = $builder->getClickAction();
        $this->bodyLocationKey = $builder->getBodyLocationKey();
        $this->bodyLocationArgs = $builder->getBodyLocationArgs();
        $this->titleLocationKey = $builder->getTitleLocationKey();
        $this->titleLocationArgs = $builder->getTitleLocationArgs();
        $this->image = $builder->getImage(); // Set image
    }

    /**
     * convert CustomPayloadNotification to array
     *
     * @return array
     */
    function toArray()
    {
        $notification = [
            'title' => $this->title,
            'body' => $this->body,
            'icon' => $this->icon,
            'sound' => $this->sound,
            'badge' => $this->badge,
            'tag' => $this->tag,
            'color' => $this->color,
            'click_action' => $this->clickAction,
            'body_loc_key' => $this->bodyLocationKey,
            'body_loc_args' => $this->bodyLocationArgs,
            'title_loc_key' => $this->titleLocationKey,
            'title_loc_args' => $this->titleLocationArgs,
            'image' => $this->image, // Set property image with $image value
        ];

        // remove null values
        $notification = array_filter($notification, function($value) {
            return $value !== null;
        });

        return $notification;
    }
}