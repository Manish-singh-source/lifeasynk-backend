<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\CustomerPlan;
use App\Models\MasterListItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Money, subscriptions, insurance, savings, notes, dates, learning, goals and habits, as the web panel calls them. */
class PersonalModulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        // Friday noon in India.
        $this->travelTo('2027-01-15 06:30:00');
        $this->withHeaders(['Referer' => 'http://localhost:5173']);
        $this->signUp('asha@example.com');
        // Some tests jump past the trial, so the customer is on a paid plan with every module.
        $this->getJson('/api/v1/plan')->assertOk();
        CustomerPlan::query()->update(['plan_id' => 'family', 'status' => 'active', 'trial_ends_at' => null, 'renews_at' => '2028-01-15 06:30:00']);
    }

    private function signUp(string $email): void
    {
        $this->postJson('/api/v1/auth/register', ['name' => 'Asha', 'email' => $email, 'phone' => '900001'.random_int(1000, 9999), 'password' => 'secret123', 'consent' => true])->assertCreated();
        $this->signIn($email);
    }

    /** Also after a jump in time, which ends the session. */
    private function signIn(string $email): void
    {
        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->postJson('/api/v1/auth/login', ['email' => $email, 'password' => 'secret123'])->assertOk();
    }

    private function id(): string
    {
        return (string) Str::uuid();
    }

    private function category(string $name): string
    {
        return MasterListItem::query()->where('name', $name)->value('id');
    }

    public function test_money_counts_entries_and_payments_from_other_modules_once(): void
    {
        $this->getJson('/api/v1/money/categories')->assertOk()->assertJsonPath('income.0.id', 'salary')->assertJsonCount(9, 'expense');
        $entry = ['id' => $this->id(), 'kind' => 'income', 'amountPaise' => 5000000, 'categoryId' => 'salary', 'date' => '2027-01-01', 'note' => 'January'];
        $this->postJson('/api/v1/money/entries', $entry)->assertOk()->assertJsonPath('category', 'Salary');
        $this->postJson('/api/v1/money/entries', $entry)->assertOk();
        $this->postJson('/api/v1/money/entries', ['id' => $this->id(), 'date' => '2027-01-16'] + $entry)->assertStatus(422)->assertJsonPath('field', 'date');

        $bill = $this->id();
        $this->postJson('/api/v1/bills', ['id' => $bill, 'name' => 'Power', 'amountPaise' => 120000, 'dueOn' => '2027-01-20', 'repeat' => 'once', 'autoPay' => false, 'note' => ''])
            ->assertOk()->assertJsonPath('categoryId', null);
        $this->postJson("/api/v1/bills/{$bill}/pay", ['amountPaise' => 120000, 'paidOn' => '2027-01-15'])->assertOk();

        $food = $this->category('Food');
        $this->putJson('/api/v1/money/budgets', ['budgets' => [['categoryId' => $food, 'amountPaise' => 800000]]])->assertNoContent();
        $this->getJson('/api/v1/money/summary')->assertOk()
            ->assertJsonPath('incomePaise', 5000000)->assertJsonPath('spentPaise', 120000)
            ->assertJsonPath('categories.0.name', 'Bills')->assertJsonPath('categories.1.budgetPaise', 800000)
            ->assertJsonPath('months.5.month', '2027-01');
        $this->getJson('/api/v1/money/entries?kind=expense')->assertJsonPath('total', 1)->assertJsonPath('data.0.source', 'bill');
        $this->getJson('/api/v1/money/summary?month=2027-02')->assertStatus(422);
    }

    public function test_subscriptions_renew_by_themselves(): void
    {
        $id = $this->id();
        $netflix = ['id' => $id, 'name' => 'Netflix', 'amountPaise' => 64900, 'repeat' => 'monthly', 'nextOn' => '2027-01-17', 'remindDays' => 3, 'note' => '', 'categoryId' => null];
        $this->postJson('/api/v1/subscriptions', $netflix)->assertOk()->assertJsonPath('cancelledOn', null);
        $this->getJson('/api/v1/subscriptions/summary')->assertJsonPath('yearTotalPaise', 64900 * 12);
        $this->getJson('/api/v1/notifications')->assertOk()->assertJsonPath('data.0.kind', 'subscription');

        $this->travelTo('2027-03-01 06:30:00');
        $this->signIn('asha@example.com');
        $this->getJson('/api/v1/subscriptions/renewals')->assertOk()->assertJsonPath('total', 2)->assertJsonPath('data.0.date', '2027-02-17');
        $this->getJson('/api/v1/subscriptions')->assertJsonPath('data.0.nextOn', '2027-03-17');
        $this->postJson("/api/v1/subscriptions/{$id}/cancel")->assertJsonPath('cancelledOn', '2027-03-01');
        $this->putJson("/api/v1/subscriptions/{$id}", $netflix)->assertStatus(409)->assertJsonPath('code', 'cancelled');
        $this->postJson("/api/v1/subscriptions/{$id}/resume", ['nextOn' => '2027-03-05'])->assertJsonPath('nextOn', '2027-03-05');
        $this->deleteJson("/api/v1/subscriptions/{$id}")->assertNoContent();
        $this->getJson('/api/v1/subscriptions/renewals')->assertJsonPath('total', 2);
    }

    public function test_paying_a_premium_moves_the_due_date_and_can_be_undone(): void
    {
        $id = $this->id();
        $policy = ['id' => $id, 'name' => 'Health', 'kind' => 'health', 'insurer' => 'Star', 'policyNumber' => 'S1', 'coverPaise' => 50000000, 'premiumPaise' => 1200000,
            'repeat' => 'quarterly', 'dueOn' => '2027-01-20', 'endsOn' => null, 'helpline' => '1800 425 2255', 'note' => '', 'documentId' => null, 'categoryId' => null];
        $this->postJson('/api/v1/insurance', $policy)->assertOk()->assertJsonPath('document', null);
        $this->postJson('/api/v1/insurance', ['id' => $this->id(), 'helpline' => 'call me'] + $policy)->assertStatus(422)->assertJsonPath('field', 'helpline');
        $payment = ['id' => $this->id(), 'amountPaise' => 1200000, 'paidOn' => '2027-01-15'];
        $this->postJson("/api/v1/insurance/{$id}/pay", $payment)->assertOk()->assertJsonPath('dueOn', '2027-04-20');
        $this->postJson("/api/v1/insurance/{$id}/pay", $payment)->assertOk()->assertJsonPath('dueOn', '2027-04-20');
        $this->getJson('/api/v1/insurance/payments')->assertJsonPath('total', 1);
        $this->getJson('/api/v1/calendar?from=2027-01-01&to=2027-01-31')->assertOk()->assertJsonFragment(['kind' => 'insurance']);
        $this->deleteJson("/api/v1/insurance/payments/{$payment['id']}")->assertNoContent();
        $this->getJson('/api/v1/insurance')->assertJsonPath('0.dueOn', '2027-01-20');
    }

    public function test_savings_add_up_without_goals(): void
    {
        $saving = fn (array $with) => $with + ['id' => $this->id(), 'name' => 'FD', 'kind' => 'deposit', 'valuePaise' => 1000000, 'targetPaise' => null, 'maturesOn' => '2027-01-23', 'monthlyPaise' => null, 'monthlyDay' => null, 'note' => ''];
        $this->postJson('/api/v1/savings', $saving([]))->assertOk()->assertJsonPath('valueOn', '2027-01-15');
        $goal = $saving(['name' => 'Trip', 'kind' => 'goal', 'valuePaise' => 0, 'targetPaise' => 4000000]);
        $this->postJson('/api/v1/savings', $goal)->assertOk()->assertJsonPath('maturesOn', null);
        $this->travel(1)->days();
        $this->putJson("/api/v1/savings/{$goal['id']}/value", ['valuePaise' => 250000])->assertJsonPath('valueOn', '2027-01-16');
        $this->getJson('/api/v1/savings')->assertJsonPath('totalPaise', 1000000)->assertJsonPath('items.0.name', 'FD');
        $this->getJson('/api/v1/notifications/alerts')->assertOk()->assertJsonPath('unseen', 1);
    }

    public function test_notes_are_private_and_the_journal_has_one_entry_a_day(): void
    {
        $id = $this->id();
        $this->postJson('/api/v1/notes', ['id' => $id, 'kind' => 'journal', 'title' => '', 'body' => str_repeat('word ', 60), 'date' => '2027-01-15', 'pinned' => true])
            ->assertOk()->assertJsonPath('pinned', false);
        $this->postJson('/api/v1/notes', ['id' => $this->id(), 'kind' => 'journal', 'title' => 'Again', 'body' => '', 'date' => '2027-01-15'])->assertStatus(422)->assertJsonPath('field', 'date');
        $row = $this->getJson('/api/v1/notes?kind=journal')->assertJsonPath('total', 1)->json('data.0');
        $this->assertArrayNotHasKey('body', $row);
        $this->assertStringEndsWith('…', $row['preview']);

        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->signUp('ravi@example.com');
        $this->getJson("/api/v1/notes/{$id}")->assertNotFound();
        $this->putJson("/api/v1/notes/{$id}", ['title' => 'x'])->assertNotFound();
        $this->postJson('/api/v1/notes', ['id' => $id, 'kind' => 'note', 'title' => 'x', 'body' => ''])->assertStatus(422)->assertJsonPath('field', 'id');
    }

    public function test_important_dates_come_back_every_year(): void
    {
        $date = ['id' => $this->id(), 'name' => 'Maa', 'kind' => 'birthday', 'day' => 29, 'month' => 2, 'year' => 1968, 'remindDays' => 30, 'remindOnDay' => true, 'note' => ''];
        $this->postJson('/api/v1/important-dates', $date)->assertOk()->assertJsonPath('nextOn', '2027-02-28');
        $this->postJson('/api/v1/important-dates', ['id' => $this->id(), 'day' => 31, 'month' => 4] + $date)->assertStatus(422)->assertJsonPath('field', 'day');
        $this->travelTo('2027-02-28 06:30:00');
        $this->signIn('asha@example.com');
        $this->getJson('/api/v1/notifications')->assertOk()->assertJsonPath('data.0.title', 'Maa turns 59')->assertJsonPath('data.0.status', 'due');
    }

    public function test_three_things_to_learn(): void
    {
        $id = $this->id();
        $item = ['id' => $id, 'date' => '2027-01-15', 'slot' => 1, 'title' => 'Dart', 'link' => 'https://dart.dev/learn', 'note' => ''];
        $this->postJson('/api/v1/learning/items', $item)->assertOk()->assertJsonPath('doneAt', null);
        $this->postJson('/api/v1/learning/items', ['id' => $this->id()] + $item)->assertStatus(422)->assertJsonPath('field', 'slot');
        $this->putJson("/api/v1/learning/items/{$id}/done", ['done' => true, 'minutes' => 25])->assertJsonPath('minutes', 25);
        $this->putJson('/api/v1/learning/notes/2027-01-15', ['note' => 'Futures'])->assertOk();
        $this->getJson('/api/v1/learning')->assertJsonPath('note', 'Futures')->assertJsonPath('days.6.done', 1)->assertJsonCount(1, 'items');
    }

    public function test_goals_and_habit_streaks(): void
    {
        $goal = $this->id();
        $this->postJson('/api/v1/goals', ['id' => $goal, 'title' => 'Run 5 km', 'target' => 5, 'unit' => 'km', 'dueOn' => null, 'note' => ''])->assertOk()->assertJsonPath('current', 0);
        $this->putJson("/api/v1/goals/{$goal}/progress", ['current' => 2.5, 'done' => false])->assertJsonPath('current', 2.5);
        $this->putJson("/api/v1/goals/{$goal}/progress", ['current' => 5, 'done' => true])->assertOk();
        $this->getJson('/api/v1/goals?view=done')->assertJsonPath('total', 1);

        $habit = $this->id();
        $this->postJson('/api/v1/habits', ['id' => $habit, 'name' => 'Read', 'weekdays' => [0, 1, 2, 3, 4, 5, 6]])->assertOk()->assertJsonPath('week.0.date', '2027-01-11');
        foreach (['2027-01-13', '2027-01-14', '2027-01-15'] as $day) {
            $this->postJson("/api/v1/habits/{$habit}/logs", ['date' => $day, 'done' => true])->assertOk();
        }
        $this->getJson('/api/v1/habits')->assertJsonPath('0.streak', 3)->assertJsonPath('0.longest', 3);
        $this->postJson("/api/v1/habits/{$habit}/logs", ['date' => '2027-01-16', 'done' => true])->assertStatus(422);
    }

    public function test_the_export_holds_the_new_records_and_a_switched_off_module_is_refused(): void
    {
        $this->postJson('/api/v1/notes', ['id' => $this->id(), 'kind' => 'idea', 'title' => 'Shop', 'body' => ''])->assertOk();
        $this->postJson('/api/v1/account/export', ['password' => 'secret123'])->assertOk()->assertJsonPath('notes.0.title', 'Shop')->assertJsonPath('goals', []);

        $settings = AppSetting::query()->firstOrFail();
        $settings->update(['modules' => array_map(fn (array $m) => $m['no'] === 23 ? ['no' => 23, 'enabled' => false] : $m, $settings->modules)]);
        $this->getJson('/api/v1/notes')->assertForbidden()->assertJsonPath('code', 'not_in_plan');
    }
}
