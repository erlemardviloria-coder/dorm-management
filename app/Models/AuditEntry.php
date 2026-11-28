<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AuditEntry extends Model { protected $fillable=['user_id','action','subject_type','subject_id','occurred_at']; protected $casts=['occurred_at'=>'datetime']; public function describe():string{return "{$this->action} {$this->subject_type} #{$this->subject_id}";} }
