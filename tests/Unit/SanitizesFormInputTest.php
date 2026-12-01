<?php

namespace Tests\Unit;

use App\Http\Traits\SanitizesFormInput;
use Illuminate\Http\Request;
use Tests\TestCase;

class SanitizesFormInputTest extends TestCase
{
    private object $dummyClass;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dummyClass = new class {
            use SanitizesFormInput;

            public function run(Request $request, array $amounts = [], array $phones = []): void
            {
                $this->sanitizeCommonInputs($request, $amounts, $phones);
            }
        };
    }

    public function test_currency_and_amounts_with_commas_and_peso_sign_are_sanitized_to_float(): void
    {
        $request = new Request([
            'amount'         => '₱1,500.50',
            'tuition_amount' => ' 25,000 ',
            'misc_fee'       => '3,750.25',
        ]);

        $this->dummyClass->run($request, ['amount', 'tuition_amount', 'misc_fee']);

        $this->assertEquals(1500.50, $request->input('amount'));
        $this->assertEquals(25000.0, $request->input('tuition_amount'));
        $this->assertEquals(3750.25, $request->input('misc_fee'));
    }

    public function test_phone_numbers_with_spaces_dashes_and_plus_63_are_normalized(): void
    {
        $request = new Request([
            'phone'  => '+63 917 123 4567',
            'mobile' => '0917-888-9999',
            'raw_ph' => '639201234567',
        ]);

        $this->dummyClass->run($request, [], ['phone', 'mobile', 'raw_ph']);

        $this->assertEquals('09171234567', $request->input('phone'));
        $this->assertEquals('09178889999', $request->input('mobile'));
        $this->assertEquals('09201234567', $request->input('raw_ph'));
    }
}

