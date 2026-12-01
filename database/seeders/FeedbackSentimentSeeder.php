<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ParentRecord;
use App\Models\Feedback;

class FeedbackSentimentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // First make sure we have parents in the database
        $parents = ParentRecord::all();
        
        if ($parents->isEmpty()) {
            // Run ParentDirectorySeeder if empty
            $this->call(ParentDirectorySeeder::class);
            $parents = ParentRecord::all();
        }

        if ($parents->isEmpty()) {
            return;
        }

        // Clean out existing feedbacks to avoid double seeding
        Feedback::truncate();

        // 24 Detailed Parent Feedbacks covering all operational departments and sentiment polarities
        $feedbacksData = [
            // Billing & Finance
            [
                'category' => 'Billing',
                'subject' => 'Appreciation for online payment channels',
                'message' => 'I really love the convenient online payment channels of the school! The statement updates are very smooth, helpful, and highly convenient.',
                'rating' => 5,
                'status' => 'pending',
            ],
            [
                'category' => 'Billing',
                'subject' => 'Extremely high fees and unresponsive support',
                'message' => 'The new tuition fee structure is extremely expensive and billing support is slow. I am very frustrated with the unresponsive office staff who ignored my emails.',
                'rating' => 1,
                'status' => 'pending',
            ],
            [
                'category' => 'Billing',
                'subject' => 'Request for structured installment choices',
                'message' => 'The current billing is structured well but we would appreciate more installment choices next semester. Overall, the system works fine.',
                'rating' => 4,
                'status' => 'reviewed',
            ],
            [
                'category' => 'Billing',
                'subject' => 'Delayed receipt processing concern',
                'message' => 'Receipt validation is highly delayed. It is stressful and bad when we pay on time but receive overdue warnings. Please resolve this delayed processing.',
                'rating' => 2,
                'status' => 'pending',
            ],

            // Academics
            [
                'category' => 'Academics',
                'subject' => 'Outstanding support from advisory faculty',
                'message' => 'Our grade 5 class adviser is amazing! Highly supportive, caring, and excellent teaching methods. We are blessed to have such dedicated teachers.',
                'rating' => 5,
                'status' => 'reviewed',
            ],
            [
                'category' => 'Academics',
                'subject' => 'Failing grades and poor teaching concern',
                'message' => 'My child is struggling and failing in multiple subjects because of the extremely poor academic support. The teacher is very unhelpful and ignores students.',
                'rating' => 1,
                'status' => 'pending',
            ],
            [
                'category' => 'Academics',
                'subject' => 'Curriculum review and pace',
                'message' => 'The current learning modules are comprehensive and okay, but the pace is slightly fast for some students. Standard academic quality is good.',
                'rating' => 4,
                'status' => 'resolved',
            ],
            [
                'category' => 'Academics',
                'subject' => 'Great online resource accessibility',
                'message' => 'Wonderful online modules and reading resources! The student portal makes submitting assignments very smooth and organized.',
                'rating' => 5,
                'status' => 'resolved',
            ],

            // Enrollment
            [
                'category' => 'Enrollment',
                'subject' => 'Outstandingly organized enrollment system',
                'message' => 'The enrollment is outstandingly organized! Super responsive staff, polite customer service, and perfect guidance throughout the admissions process.',
                'rating' => 5,
                'status' => 'resolved',
            ],
            [
                'category' => 'Enrollment',
                'subject' => 'Extremely late document checklist updates',
                'message' => 'The document checklist updates are extremely late. We are very disappointed and confused with this delayed and unorganized process.',
                'rating' => 2,
                'status' => 'pending',
            ],
            [
                'category' => 'Enrollment',
                'subject' => 'General registration portal feedback',
                'message' => 'The registration system is working fine but loading the profile page is somewhat slow. The interface is clean and organized though.',
                'rating' => 3,
                'status' => 'reviewed',
            ],
            [
                'category' => 'Enrollment',
                'subject' => 'Smooth transfer process experience',
                'message' => 'We transferred our child here and it was an amazing, positive experience. The registrar was kind, helpful, and extremely accommodating.',
                'rating' => 5,
                'status' => 'resolved',
            ],

            // Facilities
            [
                'category' => 'Facilities',
                'subject' => 'Desks and chair maintenance request',
                'message' => 'The classrooms are generally good, but some student desks are slightly damaged. Hope this minor issue gets resolved soon.',
                'rating' => 3,
                'status' => 'pending',
            ],
            [
                'category' => 'Facilities',
                'subject' => 'Rude staff at school canteen',
                'message' => 'The canteen staff was quite rude and neglected the students waiting in line. Terrible and stressful environment for children.',
                'rating' => 1,
                'status' => 'pending',
            ],
            [
                'category' => 'Facilities',
                'subject' => 'Superb school library atmosphere',
                'message' => 'The school library is wonderful! Highly clean, peaceful, and has excellent new books. My kids love reading here.',
                'rating' => 5,
                'status' => 'resolved',
            ],
            [
                'category' => 'Facilities',
                'subject' => 'Airconditioning maintenance in classrooms',
                'message' => 'A few classrooms feel too hot because the airconditioning is broken or dirty. Please schedule a cleaning problem resolution immediately.',
                'rating' => 2,
                'status' => 'pending',
            ],

            // General & Extra-Curricular
            [
                'category' => 'General',
                'subject' => 'Excellent portal communication',
                'message' => 'I love the clear and proactive communication from the school admins. Announcements are always polite, organized, and transparent.',
                'rating' => 5,
                'status' => 'resolved',
            ],
            [
                'category' => 'General',
                'subject' => 'Slow response from admin front desk',
                'message' => 'front desk response is very slow. I waited for hours just to ask a simple general question. Highly disappointing customer support.',
                'rating' => 2,
                'status' => 'pending',
            ],
            [
                'category' => 'General',
                'subject' => 'Satisfactory general services',
                'message' => 'The administrative operations are satisfactory. Routine requests are handled appropriately and response times are average.',
                'rating' => 3,
                'status' => 'reviewed',
            ],
            [
                'category' => 'General',
                'subject' => 'Extremely helpful school guidelines',
                'message' => 'We are very happy with the school guidelines and family handbook. It is outstanding, easy to read, and very detailed.',
                'rating' => 5,
                'status' => 'resolved',
            ],
            [
                'category' => 'Extra-Curricular',
                'subject' => 'Amazing sports and music clubs',
                'message' => 'The sports programs and music clubs are superb and excellent! Highly supportive coaches and a wonderful creative environment for kids.',
                'rating' => 5,
                'status' => 'resolved',
            ],
            [
                'category' => 'Extra-Curricular',
                'subject' => 'Limited clubs availability complaint',
                'message' => 'Extra-curricular programs are very poor and unorganized. There are not enough clubs for arts, and communication is late. Frustrated with the selection.',
                'rating' => 1,
                'status' => 'pending',
            ],
            [
                'category' => 'Extra-Curricular',
                'subject' => 'Sports day schedule observation',
                'message' => 'The recent sports festival was okay, but scheduling was slightly delayed. The activities were positive and fun for kids though.',
                'rating' => 4,
                'status' => 'reviewed',
            ],
            [
                'category' => 'Extra-Curricular',
                'subject' => 'Wonderful values formation projects',
                'message' => 'We highly appreciate the values formation and community reach programs. Incredible and positive activities that teach children compassion!',
                'rating' => 5,
                'status' => 'resolved',
            ]
        ];

        // Seed feedbacks cycling through available parents
        $parentCount = $parents->count();
        foreach ($feedbacksData as $index => $data) {
            $parent = $parents[$index % $parentCount];
            
            Feedback::create([
                'parent_id' => $parent->id,
                'category' => $data['category'],
                'subject' => $data['subject'],
                'message' => $data['message'],
                'rating' => $data['rating'] ?? 5,
                'status' => $data['status'],
                'admin_remarks' => $data['status'] === 'resolved' ? 'Acknowledged and resolved directly by department head.' : null
            ]);
        }
    }
}
