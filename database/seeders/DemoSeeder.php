<?php

namespace Database\Seeders;

use App\Models\Helper;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Example helpers for trying the app on a computer. Never run it on the real website.
 * Sign in as a household with 0700000001, as a helper with 0700000002; the password is demo1234.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        User::create(['name' => 'Mama Baraka', 'phone' => '0700000001', 'role' => 'employer', 'password' => 'demo1234']);
        Storage::disk('local')->put('letters/demo.pdf', "%PDF-1.4\n% Barua ya mfano\n");

        $helpers = [
            ['Neema Juma', 'Dar es Salaam', 'Kinondoni, Mwananyamala', ['cooking', 'children', 'cleaning'], 'live_in', 150000, 4, 1998],
            ['Rehema Said', 'Dodoma', 'Dodoma Mjini, Makole', ['babies', 'laundry', 'cleaning'], 'day', 120000, 2, 2001],
            ['Upendo Mollel', 'Arusha', 'Arumeru, Usa River', ['elderly', 'cooking', 'errands'], 'either', null, 6, 1992],
            ['Zawadi Komba', 'Mwanza', 'Ilemela, Kirumba', ['children', 'cooking', 'laundry', 'garden'], 'live_in', 130000, 0, 2005],
        ];

        foreach ($helpers as $index => [$name, $region, $area, $skills, $stay, $salary, $experience, $year]) {
            $user = User::create(['name' => $name, 'phone' => '070000000'.($index + 2), 'role' => 'helper', 'password' => 'demo1234']);
            $helper = new Helper(['birth_year' => $year, 'region' => $region, 'area' => $area, 'skills' => $skills, 'experience' => $experience, 'education' => 'primary', 'stay' => $stay, 'salary' => $salary, 'about' => 'Mimi ni mwaminifu na ninapenda kazi yangu.']);
            $helper->forceFill(['letter' => 'letters/demo.pdf', 'letter_status' => 'approved', 'checked_at' => now()]);
            $user->helper()->save($helper);
        }
    }
}
