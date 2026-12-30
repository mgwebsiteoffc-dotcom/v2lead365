<?php

namespace Tests\Unit;

use App\Services\LeadFactCapture;
use PHPUnit\Framework\TestCase;

/**
 * Use cases for the AI qualification budget and timeline capture. Plain PHPUnit: no
 * application boot and no database. The expectations match the starter question options
 * (app/Support/AiQualificationSettingsStarter.php) and the sample chats in
 * docs/ai-qualification-use-cases.md.
 */
class LeadFactCaptureTest extends TestCase
{
    public function test_budget_from_the_real_estate_buttons(): void
    {
        $this->assertSame(5000000.0, LeadFactCapture::budget('Under 50L')['inr']);
        $this->assertSame(5000000.0, LeadFactCapture::budget('50L – 80L')['inr']);
        $this->assertSame(8000000.0, LeadFactCapture::budget('80L – 1.2 Cr')['inr']);
        $this->assertSame(12000000.0, LeadFactCapture::budget('1.2 Cr+')['inr']);
    }

    public function test_budget_from_free_text(): void
    {
        $this->assertSame(6000000.0, LeadFactCapture::budget('I have around 60 lakh budget, looking at 2BHK')['inr']);
        $this->assertSame(15000000.0, LeadFactCapture::budget('My budget is ₹1.5 cr')['inr']);
        $this->assertSame(75000.0, LeadFactCapture::budget('rs 75k per month')['inr']);
        $this->assertSame(500000.0, LeadFactCapture::budget('₹5,00,000 approx')['inr']);
        $this->assertSame(4500000.0, LeadFactCapture::budget('Shifting in 2 weeks, budget 45L')['inr']);
    }

    public function test_no_budget_in_plain_chat(): void
    {
        $this->assertNull(LeadFactCapture::budget('Looking for 3BHK in Andheri'));
        $this->assertNull(LeadFactCapture::budget('call me at 9876543210'));
        $this->assertNull(LeadFactCapture::budget('I want 2 BHK, 1 bathroom'));
        $this->assertNull(LeadFactCapture::budget('no budget for now'));
    }

    public function test_timeline_from_buttons_and_free_text(): void
    {
        $this->assertSame('this month', LeadFactCapture::timeline('This month'));
        $this->assertSame('immediately', LeadFactCapture::timeline('Immediately'));
        $this->assertSame('asap', LeadFactCapture::timeline('Need it asap'));
        $this->assertSame('in 2 weeks', LeadFactCapture::timeline('Shifting in 2 weeks'));
        $this->assertSame('next month', LeadFactCapture::timeline('by next month'));
        $this->assertNull(LeadFactCapture::timeline('there is a bus stop nearby'));
    }
}
