<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Subscription extends Model
{
    use HasFactory;
    protected $fillable = [
        'user_id',
        'stripe_subscription_id',
        'status' ,
        'plan'  ,
        'site_url' ,
        'current_period_end' ,
    ];
}
