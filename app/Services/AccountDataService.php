<?php

namespace App\Services;

use App\Helpers\Api;
use App\Http\Controllers\Customer\GoalController;
use App\Http\Controllers\Customer\LearningController;
use App\Http\Controllers\Customer\NoteController;
use App\Models\Payment;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** The customer's copy of their data, and the erasing of a closed account. */
class AccountDataService
{
    public function __construct(
        private AccountService $accounts,
        private PlanService $plans,
        private MedicineService $medicines,
        private BillService $bills,
        private LoanService $loans,
        private MeetingService $meetings,
        private TaskService $tasks,
        private ReminderService $reminders,
        private MoneyService $money,
        private SubscriptionService $subscriptions,
        private InsuranceService $insurance,
        private SavingService $savings,
        private ImportantDateService $importantDates,
        private HabitService $habits,
    ) {}

    /** Everything the customer added and what we hold about them. No passwords, staff names or deleted records. */
    public function export(User $user): array
    {
        $zone = $user->timezone;
        $today = $this->bills->today($user);
        $logs = $this->medicines->logsOf($user);
        $followUps = $this->meetings->followUpCounts($user);

        return [
            'exportedAt' => Api::iso(now()),
            'account' => $this->accounts->toArray($user),
            'plan' => $this->plans->toArray($this->plans->of($user)),
            'payments' => $user->payments()->with('plan')->latest()->get()->map(fn (Payment $p) => [
                'id' => $p->id, 'createdAt' => Api::iso($p->created_at), 'planName' => $p->plan->name, 'amountPaise' => $p->amount_paise,
                'status' => $p->status, 'invoiceNumber' => $p->invoice_number,
            ])->all(),
            'medicines' => $user->medicines()->get()->map(fn ($m) => $this->medicines->toArray($m, $logs, $zone))->all(),
            'medicineLogs' => $logs->whereIn('medicine_id', $user->medicines()->pluck('id')->all())->map(fn ($l) => [
                'medicineId' => $l->medicine_id, 'dueAt' => Api::iso($l->due_at), 'status' => $l->status, 'at' => Api::iso($l->answered_at),
            ])->values()->all(),
            'bills' => $user->bills()->get()->map(fn ($b) => $this->bills->toArray($b, $today))->all(),
            'loans' => $user->loans()->get()->map(fn ($l) => $this->loans->toArray($l, $today) + ['payments' => $l->payments, 'corrections' => $l->corrections])->all(),
            'meetings' => $user->meetings()->get()->map(fn ($m) => $this->meetings->toArray($m, $followUps[$m->id] ?? 0))->all(),
            'tasks' => $user->tasks()->with('meeting')->get()->map(fn ($t) => $this->tasks->toArray($t))->all(),
            'reminders' => $user->reminders()->get()->map(fn ($r) => $this->reminders->toArray($r, $zone) + ['done' => $r->done])->all(),
            'moneyEntries' => $user->moneyEntries()->get()->map(fn ($e) => $this->money->toArray($e))->all(),
            'budgets' => $user->budgets()->get()->map(fn ($b) => ['categoryId' => $b->category_id, 'amountPaise' => (int) $b->amount_paise])->all(),
            'subscriptions' => $user->subscriptions()->get()->map(fn ($s) => $this->subscriptions->toArray($s))->all(),
            'renewals' => $user->renewals()->get()->map(fn ($r) => $this->subscriptions->renewalArray($r))->all(),
            'policies' => $user->policies()->get()->map(fn ($p) => $this->insurance->toArray($p))->all(),
            'premiumPayments' => $user->premiumPayments()->get()->map(fn ($p) => $this->insurance->paymentArray($p))->all(),
            'savings' => $user->savings()->get()->map(fn ($s) => $this->savings->toArray($s))->all(),
            'notes' => $user->notes()->get()->map(fn ($n) => app(NoteController::class)->toArray($n))->all(),
            'importantDates' => $user->importantDates()->get()->map(fn ($d) => $this->importantDates->toArray($d, $today))->all(),
            'learning' => $user->learningItems()->get()->map(fn ($i) => app(LearningController::class)->toArray($i))->all(),
            'learningNotes' => $user->learningNotes()->get()->map(fn ($n) => ['date' => $n->date, 'note' => $n->note])->all(),
            'goals' => $user->goals()->get()->map(fn ($g) => app(GoalController::class)->toArray($g))->all(),
            'habits' => $user->habits()->get()->map(fn ($h) => $this->habits->toArray($h, CarbonImmutable::now($zone)) + ['doneOn' => $h->done_on])->all(),
            'supportRequests' => $user->supportRequests()->with('messages')->get()->map(fn ($s) => [
                'id' => $s->id, 'subject' => $s->subject, 'status' => $s->status, 'shared' => $s->shared, 'createdAt' => Api::iso($s->created_at), 'updatedAt' => Api::iso($s->updated_at),
                'messages' => $s->messages->map(fn ($m) => ['from' => $m->from, 'body' => $m->body, 'at' => Api::iso($m->created_at)])->all(),
            ])->all(),
        ];
    }

    /** Removes what is private. Payments stay for the accounts, tied to a nameless row. */
    public function erase(User $user): void
    {
        DB::transaction(function () use ($user) {
            $this->accounts->endSessions($user);
            foreach (['medicineLogs', 'medicines', 'tasks', 'meetings', 'bills', 'loans', 'reminders', 'supportRequests', 'consents', 'devices',
                'moneyEntries', 'budgets', 'subscriptions', 'renewals', 'policies', 'premiumPayments', 'savings', 'notes', 'importantDates',
                'learningItems', 'learningNotes', 'goals', 'habits'] as $relation) {
                $query = $user->{$relation}();
                // Soft deleted records go too.
                $query->getQuery()->withoutGlobalScopes();
                $query->getQuery()->toBase()->delete();
            }
            $this->accounts->dropLinks($user->id, 'reset', 'verify', 'email');
            $user->forceFill([
                'name' => 'Deleted customer', 'email' => "deleted-{$user->id}@lifesync.invalid", 'phone' => null,
                'password' => Str::random(64), 'quiet_from' => null, 'quiet_to' => null, 'erase_on' => null,
                'email_verified_at' => null, 'deleted_at' => now(),
            ])->save();
        });
    }
}
