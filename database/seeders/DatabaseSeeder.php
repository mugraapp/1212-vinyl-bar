<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Base data that is safe to run in production: the admin account and
     * the DJ school programs from the concept. Prices are left empty until
     * the owners decide them.
     */
    public function run(): void
    {
        $email = env('ADMIN_EMAIL', 'admin@1212.local');

        if (! User::where('email', $email)->exists()) {
            $password = env('ADMIN_PASSWORD') ?: Str::password(16);
            User::create(['name' => 'Админ', 'email' => $email, 'password' => $password]);
            if (! env('ADMIN_PASSWORD')) {
                $this->command?->warn("Admin {$email} created with password: {$password}");
            }
        }

        $courses = [
            [
                'name' => 'Почетен курс',
                'format' => 'course',
                'summary' => 'Од првото поставување плоча до цел микс. Мала група до 3 ученици.',
                'description' => "Основи на грамофон и миксер, бројање тактови, beatmatching на уво, EQ и транзиции. На крајот секој ученик снима свој сет за нашата серија.",
                'max_students' => 3,
                'sort' => 1,
            ],
            [
                'name' => 'Приватни часови',
                'format' => 'private',
                'summary' => 'Еден на еден, по термин, со темпо што ти одговара.',
                'description' => 'За почетници кои сакаат побрзо, или за DJ-еви кои сакаат да преминат на винил.',
                'price_unit' => 'час',
                'sort' => 2,
            ],
            [
                'name' => 'Викенд работилници',
                'format' => 'workshop',
                'summary' => 'Селекција, продукција и digging. Една тема, едно попладне.',
                'description' => 'Кратки работилници со локални и гостински DJ-еви.',
                'sort' => 3,
            ],
        ];

        foreach ($courses as $course) {
            Course::firstOrCreate(['name' => $course['name']], $course);
        }
    }
}
