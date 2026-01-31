<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Chat extends Model
{
    // Chat model implementation

    protected $fillable = [
        'group_jid',
        'type',
        'last_message_at',
    ];

    const CHAT_TYPE_PRIVATE = 'private';
    const CHAT_TYPE_GROUP = 'group';
}