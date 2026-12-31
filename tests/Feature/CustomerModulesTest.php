<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

/** The web panel's customer calls, signed in with a session as the browser does it. */
class CustomerModulesTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        // Noon in India, so "today" does not change during a test.
        $this->travelTo('2027-01-15 06:30:00');
        $this->withHeaders(['Referer' => 'http://localhost:5173']);

        $this->postJson('/api/v1/auth/register', [
            'name' => 'Asha', 'email' => 'asha@example.com', 'phone' => '9000012345', 'password' => 'secret123', 'consent' => true,
        ])->assertCreated()->assertJsonPath('trialEndsAt', '2027-01-29T06:30:00.000Z');
        $this->postJson('/api/v1/auth/login', ['email' => 'asha@example.com', 'password' => 'secret123'])
            ->assertOk()->assertJsonPath('phone', '+91 90000 12345')->assertJsonPath('emailVerified', false);
        $this->user = User::sole();
    }

    public function test_medicine_doses_follow_the_customers_clock_and_stock(): void
    {
        $id = (string) Str::uuid();
        $medicine = ['id' => $id, 'name' => 'Metformin', 'amount' => 1, 'unit' => 'tablet', 'note' => '', 'repeat' => 'daily', 'weekdays' => [], 'monthDay' => null, 'times' => ['12:00', '20:00'], 'stock' => 3];
        $this->postJson('/api/v1/medicines', $medicine)->assertOk()->assertJsonPath('refill.low', true);
        // Sending the same record again adds nothing.
        $this->postJson('/api/v1/medicines', $medicine)->assertOk();
        $this->getJson('/api/v1/medicines')->assertJsonPath('total', 1);

        $due = '2027-01-15T06:30:00.000Z';
        $this->getJson('/api/v1/medicines/doses')->assertOk()->assertJsonPath('0.dueAt', $due)->assertJsonPath('0.status', 'due')->assertJsonPath('1.status', 'upcoming');
        $this->postJson("/api/v1/medicines/{$id}/logs", ['dueAt' => $due, 'status' => 'taken'])->assertOk()->assertJsonPath('status', 'taken');
        $this->postJson("/api/v1/medicines/{$id}/logs", ['dueAt' => $due, 'status' => 'taken'])->assertOk();
        $this->getJson('/api/v1/medicines')->assertJsonPath('data.0.stock', 2);
        $this->postJson("/api/v1/medicines/{$id}/logs", ['dueAt' => $due, 'status' => 'undone'])->assertJsonPath('status', 'due');
        $this->getJson('/api/v1/medicines')->assertJsonPath('data.0.stock', 3);
        $this->postJson("/api/v1/medicines/{$id}/refill", ['amount' => 2.5])->assertJsonPath('stock', 5.5);
        $this->travel(1)->minutes();
        $this->getJson("/api/v1/medicines/{$id}/doses")->assertOk()->assertJsonCount(1);
    }

    public function test_paying_a_bill_makes_the_next_one_and_can_be_undone(): void
    {
        $id = (string) Str::uuid();
        $this->postJson('/api/v1/bills', ['id' => $id, 'name' => 'Rent', 'amountPaise' => 1500000, 'dueOn' => '2027-01-31', 'repeat' => 'monthly', 'autoPay' => false, 'note' => ''])
            ->assertOk()->assertJsonPath('status', 'upcoming');
        $this->postJson("/api/v1/bills/{$id}/pay", ['amountPaise' => 1500000, 'paidOn' => '2027-01-15'])
            ->assertOk()->assertJsonPath('bill.status', 'paid')->assertJsonPath('next.dueOn', '2027-02-28');
        $this->getJson('/api/v1/bills/summary')->assertJsonPath('paidThisMonth.amountPaise', 1500000)->assertJsonPath('unpaidCount', 1);
        $this->deleteJson("/api/v1/bills/{$id}")->assertStatus(409)->assertJsonPath('code', 'paid');
        $this->postJson("/api/v1/bills/{$id}/unpay")->assertOk()->assertJsonPath('status', 'upcoming');
        $this->getJson('/api/v1/bills')->assertJsonPath('total', 1);
    }

    public function test_a_loan_schedule_matches_the_contract_example(): void
    {
        $id = (string) Str::uuid();
        $this->postJson('/api/v1/loans', ['id' => $id, 'name' => 'Car', 'amountPaise' => 72000000, 'ratePercent' => 9, 'months' => 60, 'firstDueOn' => '2027-02-05', 'emiPaise' => null, 'autoPay' => true, 'note' => ''])
            ->assertOk()->assertJsonPath('current.emiPaise', 1494600)->assertJsonPath('emisTotal', 60);
        $this->postJson("/api/v1/loans/{$id}/pay", ['no' => 2, 'paidOn' => '2027-01-15'])->assertStatus(409)->assertJsonPath('code', 'order');
        $this->postJson("/api/v1/loans/{$id}/pay", ['no' => 1, 'paidOn' => '2027-01-15'])->assertOk()->assertJsonPath('loan.emisPaid', 1)->assertJsonPath('emis.59.balancePaise', 0);
        $this->postJson("/api/v1/loans/{$id}/correct", ['balancePaise' => 0, 'ratePercent' => 9, 'emiPaise' => 1494600])->assertJsonPath('loan.status', 'closed');
        $this->postJson("/api/v1/loans/{$id}/unpay", ['no' => 1])->assertJsonPath('loan.emisPaid', 0)->assertJsonPath('loan.corrected', false);
        $this->getJson('/api/v1/loans/summary')->assertJsonPath('monthlyPaise', 1494600);
    }

    public function test_meetings_tasks_reminders_show_on_the_calendar_and_notifications(): void
    {
        $meeting = (string) Str::uuid();
        $this->postJson('/api/v1/meetings', ['id' => $meeting, 'title' => 'Review', 'startsAt' => '2027-01-15T07:00:00.000Z', 'endsAt' => '2027-01-15T08:00:00.000Z', 'link' => '', 'agenda' => '', 'attendees' => ['Ravi'], 'remindMinutes' => 60])
            ->assertOk()->assertJsonPath('status', 'upcoming');
        $this->getJson('/api/v1/meetings/overlaps?startsAt=2027-01-15T07:30:00.000Z&endsAt=2027-01-15T09:00:00.000Z')->assertJsonCount(1);
        $this->putJson("/api/v1/meetings/{$meeting}/notes", ['notes' => 'Agreed'])->assertJsonPath('notes', 'Agreed');

        $this->postJson('/api/v1/tasks', ['id' => (string) Str::uuid(), 'title' => 'Send minutes', 'dueOn' => '2027-01-14', 'meetingId' => $meeting])
            ->assertOk()->assertJsonPath('meeting.title', 'Review');
        $this->getJson("/api/v1/meetings/{$meeting}")->assertJsonPath('openFollowUps', 1)->assertJsonCount(1, 'followUps');

        $reminder = (string) Str::uuid();
        $this->postJson('/api/v1/reminders', ['id' => $reminder, 'title' => 'Call home', 'note' => '', 'category' => 'personal', 'startsOn' => '2027-01-15', 'time' => '13:00', 'repeat' => 'daily', 'every' => 1, 'important' => false])
            ->assertOk()->assertJsonPath('nextAt', '2027-01-15T07:30:00.000Z');
        $this->getJson('/api/v1/reminders/today')->assertJsonPath('0.status', 'upcoming');
        $this->postJson("/api/v1/reminders/{$reminder}/logs", ['dueAt' => '2027-01-15T07:30:00.000Z', 'status' => 'done'])->assertJsonPath('nextAt', '2027-01-16T07:30:00.000Z');
        $this->putJson("/api/v1/reminders/{$reminder}/on", ['on' => false])->assertJsonPath('status', 'off');

        $this->getJson('/api/v1/calendar?from=2027-01-15&to=2027-01-15')->assertOk()->assertJsonCount(3);
        $this->getJson('/api/v1/notifications?view=missed')->assertJsonPath('missed', 1)->assertJsonPath('data.0.originalDate', '2027-01-14');
        $this->getJson('/api/v1/notifications/alerts')->assertJsonPath('now.0.kind', 'meeting');
        $this->postJson('/api/v1/notifications/seen')->assertNoContent();
    }

    public function test_billing_from_trial_to_paid_and_cancelled(): void
    {
        $this->getJson('/api/v1/plans')->assertOk()->assertJsonCount(3);
        $this->getJson('/api/v1/billing/quote?plan=personal&cycle=monthly')->assertJsonPath('when', 'now')->assertJsonPath('amountPaise', 19900);
        $this->postJson('/api/v1/billing/checkout', ['planId' => 'personal', 'cycle' => 'monthly'])->assertOk()->assertJsonPath('checkoutUrl', null);
        $this->getJson('/api/v1/billing/invoices')->assertJsonPath('data.0.invoiceNumber', 'LS-2027-00001');
        $this->postJson('/api/v1/billing/change', ['planId' => 'family', 'cycle' => 'monthly'])->assertStatus(409)->assertJsonPath('code', 'pay_first');

        $this->travel(1)->months();
        $this->getJson('/api/v1/plan')->assertJsonPath('plan.status', 'active');
        $this->assertSame(2, Payment::count());
        $this->postJson('/api/v1/billing/cancel')->assertNoContent();
        $this->travel(1)->months();
        $this->getJson('/api/v1/plan')->assertJsonPath('plan.status', 'free');
    }

    public function test_nothing_is_sold_without_a_payment_provider(): void
    {
        config(['lifesync.payments' => 'none']);
        $this->postJson('/api/v1/billing/checkout', ['planId' => 'personal', 'cycle' => 'monthly'])->assertStatus(503);
        $this->assertSame(0, Payment::count());
    }

    public function test_the_plan_limits_modules_and_records(): void
    {
        $this->user->customerPlan->update(['plan_id' => 'free', 'status' => 'free', 'trial_ends_at' => null]);
        $bill = fn () => ['id' => (string) Str::uuid(), 'name' => 'Bill', 'amountPaise' => 100, 'dueOn' => '2027-02-01', 'repeat' => 'once', 'autoPay' => false, 'note' => ''];
        foreach (range(1, 5) as $n) {
            $this->postJson('/api/v1/bills', $bill())->assertOk();
        }
        $this->postJson('/api/v1/bills', $bill())->assertStatus(403)->assertJsonPath('code', 'plan_limit');

        $this->user->customerPlan->plan->update(['modules' => [2, 22, 26, 27, 28, 33]]);
        $this->getJson('/api/v1/bills')->assertStatus(403)->assertJsonPath('code', 'not_in_plan');
    }

    public function test_one_customer_cannot_reach_anothers_records(): void
    {
        $other = User::factory()->create();
        $task = $other->tasks()->create(['title' => 'Theirs']);
        $this->putJson("/api/v1/tasks/{$task->id}", ['done' => true])->assertStatus(404);
        $this->postJson('/api/v1/tasks', ['id' => $task->id, 'title' => 'Mine'])->assertStatus(422)->assertJsonPath('field', 'id');
    }

    public function test_support_profile_devices_export_and_deletion(): void
    {
        $id = (string) Str::uuid();
        $this->postJson('/api/v1/support-requests', ['id' => $id, 'subject' => 'Help', 'message' => 'Please', 'shared' => []])->assertOk()->assertJsonPath('status', 'open');
        $this->postJson("/api/v1/support-requests/{$id}/replies", ['body' => 'Again'])->assertJsonCount(2, 'messages');
        $this->getJson('/api/v1/announcements')->assertOk()->assertJsonPath('unread', 0);

        $this->putJson('/api/v1/account', ['name' => 'Asha K', 'phone' => '+447700900123'])->assertJsonPath('name', 'Asha K');
        $this->putJson('/api/v1/account/quiet-hours', ['from' => '23:00', 'to' => '06:00'])->assertJsonPath('quietHours.to', '06:00');
        $this->putJson('/api/v1/account/email', ['email' => 'new@example.com', 'currentPassword' => 'wrong'])->assertStatus(422)->assertJsonPath('field', 'currentPassword');
        $this->putJson('/api/v1/account/email', ['email' => 'new@example.com', 'currentPassword' => 'secret123'])->assertJsonPath('newEmail', 'new@example.com');
        $this->deleteJson('/api/v1/account/email')->assertJsonPath('newEmail', null);
        $this->putJson('/api/v1/account/password', ['currentPassword' => 'secret123', 'password' => 'secret456'])->assertNoContent();
        $this->getJson('/api/v1/account/devices')->assertJsonCount(1)->assertJsonPath('0.current', true);
        $this->postJson('/api/v1/account/export')->assertOk()->assertJsonCount(1, 'supportRequests')->assertJsonMissingPath('account.password');
        $this->deleteJson('/api/v1/account', ['currentPassword' => 'secret456'])->assertOk()->assertJsonPath('deletionRequestedAt', '2027-01-15T06:30:00.000Z');
        $this->postJson('/api/v1/account/keep')->assertJsonPath('deletionRequestedAt', null);
        $this->postJson('/api/v1/auth/logout')->assertNoContent();
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/account')->assertStatus(401)->assertJsonPath('code', 'signed_out');
    }
}
