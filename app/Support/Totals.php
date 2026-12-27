<?php

namespace App\Support;

use App\Models\Contact;
use App\Models\Helper;
use App\Models\Report;
use App\Models\User;

class Totals
{
    /**
     * Numbers for the admin page.
     *
     * @return array<string, int>
     */
    public static function all(): array
    {
        return [
            'Letters to check' => Helper::where('letter_status', 'pending')->count(),
            'Helpers listed' => Helper::listed()->count(),
            'Households' => User::where('role', 'employer')->count(),
            'Numbers opened' => Contact::count(),
            'Reports' => Report::count(),
        ];
    }
}
