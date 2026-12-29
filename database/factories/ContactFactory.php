<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

class ContactFactory extends Factory
{
    public function definition(): array
    {
        $faker = \Faker\Factory::create('ja_JP');

        return [
            'category_id' => Category::inRandomOrder()->firstOrFail()->id,
            'first_name' => $faker->firstName(),
            'last_name' => $faker->lastName(),
            'gender' => $faker->numberBetween(1, 3),
            'email' => $faker->safeEmail(),
            'tel' => $faker->numerify('090########'),
            'address' => $faker->address(),
            'building' => $faker->optional()->secondaryAddress(),
            'detail' => $faker->randomElement([
                '商品の配送状況について教えてください。',
                '商品の交換をお願いしたいです。',
                '商品について確認したいことがあります。',
                '注文内容についてお問い合わせします。',
                '商品の使い方について教えてください。',
            ]),
        ];
    }
}
