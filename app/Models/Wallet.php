<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Wallet extends Model
{
    use HasFactory;
    
    protected $tableName = 'wallets';

    public $timestamps = false;

    protected $fillable = ['user_id', 'balance', 'currency'];

}
