<?php

namespace App\Events;

use Illuminate\Queue\SerializesModels;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;

class NewMessage implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $username;
    public $message;
    public $userid;
    public $conversationid;
    public $image;
    public $count;
    public $reciever_id;
    public $total_count;

    /**
     * Create a new event instance.
     *
     * @return void
    */

    public function __construct($username)
    {
        $this->username = $username['name'];
        $this->message  = $username['message'];
        $this->userid  = $username['userid'];
        $this->conversationid  = $username['conversationid'];
        $this->image  = $username['image'];
        $this->count  = $username['count'];
        $this->reciever_id  = $username['reciever_id'];
        $this->total_count  = $username['total_count'];
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return Channel|array
    */

    public function broadcastOn()
    {
       //return ['private-message-'.$this->conversationid];
        return new PrivateChannel('message-'.$this->conversationid);
    }

     public function broadcastAs()
    {
        return 'messages';
    }
}