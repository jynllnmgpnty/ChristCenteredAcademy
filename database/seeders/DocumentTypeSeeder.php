<?php

namespace Database\Seeders;

use App\Models\DocumentType;
use Illuminate\Database\Seeder;

class DocumentTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            [
                'name' => 'Form 137 / SF10',
                'description' => 'Permanent Record of the student.',
                'fee_amount' => 150.00,
                'processing_days' => 5,
                'is_active' => true,
            ],
            [
                'name' => 'Certificate of Good Moral Character',
                'description' => 'Certification of the student\'s behavior and character.',
                'fee_amount' => 50.00,
                'processing_days' => 2,
                'is_active' => true,
            ],
            [
                'name' => 'Certificate of Enrollment',
                'description' => 'Proof that the student is officially enrolled.',
                'fee_amount' => 50.00,
                'processing_days' => 1,
                'is_active' => true,
            ],
            [
                'name' => 'Report Card (Form 138)',
                'description' => 'Certified true copy of the student\'s report card.',
                'fee_amount' => 100.00,
                'processing_days' => 3,
                'is_active' => true,
            ],
        ];

        foreach ($types as $type) {
            DocumentType::updateOrCreate(['name' => $type['name']], $type);
        }
    }
}
