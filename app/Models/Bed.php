<?php
namespace App\Models;
use DateTimeInterface; use Illuminate\Database\Eloquent\Model;
class Bed extends Model { protected $fillable=['room_id','label','enabled']; protected $casts=['enabled'=>'boolean']; public function room(){return $this->belongsTo(Room::class);} public function stays(){return $this->hasMany(Stay::class);} public function isAvailable(DateTimeInterface $at):bool{return $this->enabled&&!$this->stays()->whereNull('checked_out_at')->exists();} public function setEnabled(bool $enabled):void{$this->update(['enabled'=>$enabled]);} }
