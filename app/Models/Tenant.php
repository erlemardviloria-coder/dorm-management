<?php
namespace App\Models;
use DateTimeInterface; use DomainException; use Illuminate\Database\Eloquent\Model;
class Tenant extends Model { protected $fillable=['user_id','full_name','phone']; public function user(){return $this->belongsTo(User::class);} public function stays(){return $this->hasMany(Stay::class);} public function updateContact(string $phone):void{$this->update(['phone'=>$phone]);} public function checkIn(Bed $bed,DateTimeInterface $at):Stay{if($this->stays()->whereNull('checked_out_at')->exists())throw new DomainException('Tenant already has an active stay.');if(!$bed->isAvailable($at))throw new DomainException('Bed is not available.');return $this->stays()->create(['bed_id'=>$bed->id,'checked_in_at'=>$at,'monthly_rate_cents'=>$bed->room->monthly_rate_cents]);} }
