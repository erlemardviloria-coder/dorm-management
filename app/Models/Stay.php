<?php
namespace App\Models;
use DateTimeInterface; use Illuminate\Database\Eloquent\Model;
class Stay extends Model { protected $fillable=['tenant_id','bed_id','checked_in_at','checked_out_at','monthly_rate_cents']; protected $casts=['checked_in_at'=>'datetime','checked_out_at'=>'datetime']; public function tenant(){return $this->belongsTo(Tenant::class);} public function bed(){return $this->belongsTo(Bed::class);} public function invoices(){return $this->hasMany(Invoice::class);} public function checkOut(DateTimeInterface $at):void{$this->update(['checked_out_at'=>$at]);} public function isActive():bool{return $this->checked_out_at===null;} }
