<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WhatsappFlowResponse extends Model
{
    use HasFactory;

    protected $fillable = [
        'whatsapp_flow_id',
        'contact_id',
        'response_data',
    ];

    protected $casts = [
        'response_data' => 'array',
    ];

    public function flow()
    {
        return $this->belongsTo(WhatsappFlow::class, 'whatsapp_flow_id');
    }

    public function contact()
    {
        return $this->belongsTo(Contact::class);
    }
}