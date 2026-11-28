<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $password = $this->command?->secret('Choose a manager password for the seeded account');
        if (! is_string($password) || strlen($password) < 12) {
            throw new \InvalidArgumentException('Enter a manager password of at least 12 characters.');
        }

        User::create(['email'=>'staff@dorm.test','password'=>$password,'role'=>'staff','active'=>true]);
        $tenantUser = User::create(['email'=>'tenant@dorm.test','password'=>Str::random(32),'role'=>'tenant','active'=>true]);
        $tenant = \App\Models\Tenant::create(['user_id'=>$tenantUser->id,'full_name'=>'Juan Dela Cruz','phone'=>'09170000000']);
        foreach (['101','102'] as $number) {
            $room = \App\Models\Room::create(['room_number'=>$number,'monthly_rate_cents'=>180000]);
            foreach (['A','B'] as $label) $room->beds()->create(['label'=>$label,'enabled'=>true]);
        }
        $stays = [];
        foreach ([['101','A'],['101','B'],['102','A']] as [$roomNo,$label]) {
            $bed = \App\Models\Bed::whereHas('room',fn($q)=>$q->where('room_number',$roomNo))->where('label',$label)->first();
            $stays[] = $tenant->stays()->create(['bed_id'=>$bed->id,'checked_in_at'=>'2026-11-01 08:00:00','monthly_rate_cents'=>180000]);
        }
        foreach ([$stays[0],$stays[1],$stays[2]] as $stay) { $stay->invoices()->create(['id'=>1000+$stay->id,'billing_month'=>'2026-11','due_date'=>'2026-11-10','total_cents'=>180000,'paid_cents'=>$stay->id===2?80000:($stay->id===3?180000:0)]); }
    }
}
