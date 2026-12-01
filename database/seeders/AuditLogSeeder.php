<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class AuditLogSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('role', 'admin')->first();
        $teachers = User::where('role', 'teacher')->take(3)->get();
        $students = User::where('role', 'student')->take(5)->get();
        $parents = User::where('role', 'parent')->take(3)->get();

        $ips = ['192.168.1.15', '192.168.1.42', '112.204.56.78', '180.191.22.105', '124.106.88.94'];
        $userAgents = [
            'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36',
            'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.4.1 Safari/605.1.15',
            'Mozilla/5.0 (iPhone; CPU iPhone OS 17_4_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.4.1 Mobile/15E148 Safari/604.1'
        ];

        $actions = [
            // Today's logs
            [
                'hours_ago' => 0.2,
                'user' => $admin,
                'action' => 'SYSTEM_CONFIG',
                'description' => 'System settings updated: configured grading parameters for 4th Quarter.',
                'payload' => ['setting_key' => 'grading_parameters', 'updated_by' => 'Admin User']
            ],
            [
                'hours_ago' => 0.5,
                'user' => $admin,
                'action' => 'LOGIN',
                'description' => 'Administrator logged in successfully from Lipa City, Batangas.',
                'payload' => []
            ],
            [
                'hours_ago' => 1.2,
                'user' => $teachers[0] ?? null,
                'action' => 'UPDATE_GRADE',
                'description' => 'Ms. Ana Reyes updated final 3rd Quarter grades for Grade 4.',
                'payload' => ['grade_level' => 'Grade 4', 'quarter' => 3, 'subject' => 'Mathematics']
            ],
            [
                'hours_ago' => 2.5,
                'user' => $parents[0] ?? null,
                'action' => 'VIEW_PORTAL',
                'description' => 'Parent account logged in to view student grades and outstanding balances.',
                'payload' => []
            ],
            [
                'hours_ago' => 4.1,
                'user' => $admin,
                'action' => 'EXPORT_REPORT',
                'description' => 'System reports generated and exported: 2024-2025 Financial Summary Excel Sheet.',
                'payload' => ['report_type' => 'financial', 'format' => 'xlsx']
            ],
            [
                'hours_ago' => 6.0,
                'user' => null, // Guest security event
                'action' => 'SECURITY_ALERT',
                'description' => 'Rate limit warning triggered on public login endpoint (IP blocked for 1 minute).',
                'payload' => ['attempts' => 5, 'endpoint' => '/login']
            ],

            // Yesterday's logs
            [
                'hours_ago' => 25,
                'user' => $admin,
                'action' => 'BULK_IMPORT',
                'description' => 'Bulk imported 85 student accounts successfully via registrar enrollment spreadsheet.',
                'payload' => ['filename' => 'enrolled_students_final.csv', 'records' => 85]
            ],
            [
                'hours_ago' => 27,
                'user' => $teachers[1] ?? null,
                'action' => 'LOGIN',
                'description' => 'Teacher Mr. Carlo Santos logged in successfully via web desktop app.',
                'payload' => []
            ],
            [
                'hours_ago' => 29,
                'user' => $parents[1] ?? null,
                'action' => 'DOCUMENT_REQUEST',
                'description' => 'Requested official document certification: Good Moral Character Certificate.',
                'payload' => ['document_type' => 'Good Moral Character']
            ],
            [
                'hours_ago' => 34,
                'user' => $admin,
                'action' => 'DELETE_RECORD',
                'description' => 'Deleted corrupted chatbot log entry (ID: #405) from system backend database.',
                'payload' => ['target_table' => 'chatbot_logs', 'id' => 405]
            ],

            // 3 days ago
            [
                'hours_ago' => 50,
                'user' => $teachers[2] ?? null,
                'action' => 'UPDATE_GRADE',
                'description' => 'Ms. Liza Gomez encoded initial 3rd Quarter performance grades for Science Grade 5.',
                'payload' => ['subject' => 'Science', 'grade_level' => 'Grade 5', 'quarter' => 3]
            ],
            [
                'hours_ago' => 54,
                'user' => $students[0] ?? null,
                'action' => 'LOGIN',
                'description' => 'Student logged in successfully to view the class schedules page.',
                'payload' => []
            ],
            [
                'hours_ago' => 56,
                'user' => $admin,
                'action' => 'CREATE_FEE',
                'description' => 'Assessed new student tuition fees for upcoming Academic Year 2024-2025.',
                'payload' => ['fee_category' => 'Tuition', 'amount' => 15000]
            ],

            // 4 days ago
            [
                'hours_ago' => 74,
                'user' => $admin,
                'action' => 'SECURITY_ALERT',
                'description' => 'Failed login attempt detected for user: unknown_admin@ccalipacity.edu.ph.',
                'payload' => ['input_email' => 'unknown_admin@ccalipacity.edu.ph']
            ],
            [
                'hours_ago' => 78,
                'user' => $parents[2] ?? null,
                'action' => 'CREATE_PAYMENT',
                'description' => 'Recorded tuition payment transaction: PHP 5,000 for student billing.',
                'payload' => ['amount' => 5000, 'payment_method' => 'Bank Transfer']
            ]
        ];

        foreach ($actions as $act) {
            AuditLog::create([
                'user_id' => $act['user'] ? $act['user']->id : null,
                'user_name' => $act['user'] ? $act['user']->name : 'Guest User',
                'user_role' => $act['user'] ? $act['user']->role : 'guest',
                'action' => $act['action'],
                'description' => $act['description'],
                'ip_address' => $ips[array_rand($ips)],
                'user_agent' => $userAgents[array_rand($userAgents)],
                'payload' => $act['payload'],
                'created_at' => Carbon::now()->subRealHours($act['hours_ago'])
            ]);
        }
    }
}
