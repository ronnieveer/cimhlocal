<?php

namespace Database\Seeders;

use App\Models\Center;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CenterSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Demo centers referenced from the read-only chaitanyadb.center_master.
     */
    public function run(): void
    {
        $centers = [
            ['centerName' => 'Khadi Machine 1', 'maxCapacity' => 270, 'centerAddr' => 'Bhagat Puram, Srv. No 31/A, Near Khadi Machine Chowk Kondhwa Bk, Pune', 'centerPincode' => 411048],
            ['centerName' => 'Wondercity', 'maxCapacity' => 125, 'centerAddr' => 'Anand Chaya, Srv. No 74, House No 3, Plot No 6, Near Prathamesh Appt Behind Wonder City, Katraj', 'centerPincode' => 411046],
            ['centerName' => 'Warje', 'maxCapacity' => 100, 'centerAddr' => 'Popular Prestige commercial complex Srv. No 141/142, Next to flyover, warje, pune', 'centerPincode' => 411052],
            ['centerName' => 'Thivim', 'maxCapacity' => 100, 'centerAddr' => 'Vaishya Bhavan - 5 (Dr. Kedar Hospital), Thivim, Madel, Bardez, Goa', 'centerPincode' => 403502],
            ['centerName' => 'Kakkanad', 'maxCapacity' => 50, 'centerAddr' => 'Building No 1/554, A, B, Srv. No 108/1,2 Koikkara Road, Near Vyasa Vidhyalaya, Palachuvad Padamugal, Kakkanad, cochin', 'centerPincode' => 682030],
        ];

        foreach ($centers as $center) {
            Center::updateOrCreate(
                ['centerName' => $center['centerName']],
                $center + ['status' => 1],
            );
        }
    }
}