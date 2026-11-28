<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Room extends Model { protected $fillable=['room_number','monthly_rate_cents']; public function beds(){return $this->hasMany(Bed::class);} public function changeRate(int $cents):void{if($cents<0)throw new \InvalidArgumentException('Rate must be non-negative.');$this->update(['monthly_rate_cents'=>$cents]);} }
