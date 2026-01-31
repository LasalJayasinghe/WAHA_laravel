<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Message extends Model
{

    protected $fillable = [
        'chat_id',
        'sender_id',
        'receiver_id',
        'type',
        'status',
        'waha_message_id',
        'sent_at',
    ];

    protected $dates = [
        'read_at',
        'created_at',
        'updated_at',
    ];

    const MESSAGE_STATUS_SENT = 'sent';
    const MESSAGE_STATUS_READ = 'read';    
    const MESSAGE_STATUS_FAILED = 'failed';

    const MESSAGE_TYPE_TEXT = 'text';
    const MESSAGE_TYPE_MEDIA = 'media';
}
