<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TransactionIdempotency extends Model
{
    use HasFactory;
    
    public $timestamps = false;
    
    protected $tableName = 'transaction_idempotency';

    protected $fillable = ['transaction_id', 'key'];

}
