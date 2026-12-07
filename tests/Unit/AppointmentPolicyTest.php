<?php

namespace Tests\Unit;

use App\Models\Appointment;
use App\Models\User;
use App\Policies\AppointmentPolicy;
use PHPUnit\Framework\TestCase;

class AppointmentPolicyTest extends TestCase
{
    private AppointmentPolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();
        $this->policy = new AppointmentPolicy;
    }

    public function test_owner_and_staff_can_manage_any_appointment(): void
    {
        $owner = new User(['role' => 'owner']);
        $owner->id = 1;

        $staff = new User(['role' => 'staff']);
        $staff->id = 2;

        $appointment = new Appointment([
            'user_id' => 99,
            'customer_phone' => '081234567890',
        ]);

        $this->assertTrue($this->policy->cancel($owner, $appointment));
        $this->assertTrue($this->policy->viewSensitiveDetails($owner, $appointment));
        $this->assertTrue($this->policy->cancel($staff, $appointment));
        $this->assertTrue($this->policy->viewSensitiveDetails($staff, $appointment));
    }

    public function test_customer_can_only_cancel_ticket_matching_user_id(): void
    {
        $ownerCustomer = new User(['role' => 'customer', 'phone' => '081234567890']);
        $ownerCustomer->id = 10;

        $otherCustomer = new User(['role' => 'customer', 'phone' => '081234567890']);
        $otherCustomer->id = 20;

        $appointment = new Appointment([
            'user_id' => 10,
            'customer_phone' => '081234567890',
        ]);

        $this->assertTrue($this->policy->cancel($ownerCustomer, $appointment));
        $this->assertFalse($this->policy->cancel($otherCustomer, $appointment));
    }

    public function test_legacy_appointment_matches_normalized_phone_number(): void
    {
        $customer = new User(['role' => 'customer', 'phone' => '+62 812-3456-7890']);
        $customer->id = 15;

        $noPhoneUser = new User(['role' => 'customer', 'phone' => null]);
        $noPhoneUser->id = 16;

        $legacyAppointment = new Appointment([
            'user_id' => null,
            'customer_phone' => '081234567890',
        ]);

        $this->assertTrue($this->policy->cancel($customer, $legacyAppointment));
        $this->assertFalse($this->policy->cancel($noPhoneUser, $legacyAppointment));
    }
}
