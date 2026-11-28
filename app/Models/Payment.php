<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Payment extends Model { protected $fillable=['invoice_id','amount_cents','paid_at','method','reference']; protected $casts=['paid_at'=>'datetime']; public function invoice(){return $this->belongsTo(Invoice::class);} public function receiptDetails():array{return ['receipt'=>$this->id,'amount_cents'=>$this->amount_cents,'method'=>$this->method,'reference'=>$this->reference,'paid_at'=>$this->paid_at?->toDateTimeString()];} }
