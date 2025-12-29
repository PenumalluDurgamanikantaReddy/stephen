<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Message extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'conversation_id',
        'sender_type',
        'content',
        'timestamp',
    ];

    public function conversation()
    {
        return $this->belongsTo(Conversation::class);
    }
}
