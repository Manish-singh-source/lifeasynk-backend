<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\Api;
use App\Models\Coupon;
use App\Models\Payment;
use App\Models\Refund;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Payments, refunds and coupons. */
class PaymentController extends AdminController
{
    private const MONEY_LIMIT = 10_000_000;

    public function index(Request $request): array
    {
        $view = $request->query('view');
        $search = Api::search($request);
        $like = '%'.addcslashes($search, '%_\\').'%';
        $query = Payment::with('user', 'plan', 'refunds')
            ->when($view === 'refunded', fn ($q) => $q->whereHas('refunds'))
            ->when($view && $view !== 'refunded', fn ($q) => $q->where('status', $view))
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->where('id', 'like', $like)
                ->orWhere('provider_ref', 'like', $like)->orWhere('invoice_number', 'like', $like)
                ->orWhereHas('user', fn ($u) => $u->withTrashed()->where('email', 'like', $like))))
            ->latest()->latest('id');

        return Api::page($query, $request, fn (Payment $p) => $this->view($p));
    }

    public function show(string $id): array
    {
        return $this->view(Payment::findOrFail($id));
    }

    /** Records the refund. With no payment provider chosen yet, the money itself is returned outside LifeSync. */
    public function refund(Request $request, string $id): array
    {
        return DB::transaction(function () use ($request, $id) {
            $payment = Payment::query()->lockForUpdate()->findOrFail($id);
            if ($payment->status !== 'paid') {
                throw Api::conflict('not_paid', 'Only a successful payment can be refunded.');
            }
            $left = $payment->amount_paise - (int) $payment->refunds()->sum('amount_paise');
            if ($left <= 0) {
                throw Api::conflict('refunded', 'This payment is already fully refunded.');
            }
            $amount = $request->input('amountPaise');
            if (! is_int($amount) || $amount < 1 || $amount > $left) {
                throw Api::invalid('The refund must be more than zero and no more than the amount left.', 'amountPaise');
            }
            $reason = $this->reason($request);
            $payment->refunds()->create(['admin_id' => $request->user()->id, 'staff_name' => $request->user()->name, 'amount_paise' => $amount, 'reason' => $reason]);
            $this->audit($request, 'Refund issued', $payment->id, $reason);

            return $this->view($payment->load('refunds'));
        });
    }

    public function coupons(): array
    {
        return Coupon::query()->latest()->latest('id')->get()->map(fn (Coupon $c) => $this->coupon($c))->all();
    }

    public function storeCoupon(Request $request): array
    {
        $code = strtoupper($this->text($request, 'code', 'Code', 20));
        if (! preg_match('/^[A-Z0-9]{4,20}$/', $code)) {
            throw Api::invalid('Use 4 to 20 letters and numbers, with no spaces.', 'code');
        }
        if (Coupon::query()->where('code', $code)->exists()) {
            throw Api::invalid('This code has been used before.', 'code');
        }
        $kind = $this->oneOf($request->input('kind'), ['percent', 'amount'], 'discount type', 'kind');
        $value = $kind === 'percent'
            ? $this->whole($request->input('value'), 'Discount', 'value', 1, 100)
            : $this->whole($request->input('value'), 'Discount in paise', 'value', 1, self::MONEY_LIMIT);
        $useLimit = $this->whole($request->input('useLimit'), 'Use limit', 'useLimit', 1, 1_000_000);
        $endsAt = Api::instant($request->input('endsAt'), 'endsAt');
        if ($endsAt->isPast()) {
            throw Api::invalid('The end date must be in the future.', 'endsAt');
        }
        $coupon = Coupon::create(['code' => $code, 'kind' => $kind, 'value' => $value, 'use_limit' => $useLimit, 'used' => 0, 'ends_at' => $endsAt]);
        $this->audit($request, 'Coupon created', $code);

        return $this->coupon($coupon);
    }

    public function endCoupon(Request $request, string $id): array
    {
        $coupon = Coupon::findOrFail($id);
        $reason = $this->reason($request);
        if ($this->coupon($coupon)['status'] !== 'active') {
            throw Api::conflict('ended', 'This coupon has already ended.');
        }
        $coupon->update(['ends_at' => now()]);
        $this->audit($request, 'Coupon ended', $coupon->code, $reason);

        return $this->coupon($coupon);
    }

    private function coupon(Coupon $c): array
    {
        return [
            'id' => $c->id, 'code' => $c->code, 'kind' => $c->kind, 'value' => $c->value, 'endsAt' => Api::iso($c->ends_at),
            'useLimit' => $c->use_limit, 'used' => $c->used,
            'status' => $c->used >= $c->use_limit ? 'used_up' : ($c->ends_at <= now() ? 'ended' : 'active'),
        ];
    }

    private function view(Payment $p): array
    {
        return [
            'id' => $p->id, 'userId' => $p->user_id, 'customerName' => $p->user?->name ?? 'Deleted customer',
            'customerEmail' => $p->user?->email ?? '', 'planName' => $p->plan->name, 'amountPaise' => $p->amount_paise,
            'taxPaise' => $p->tax_paise, 'status' => $p->status, 'providerRef' => $p->provider_ref, 'createdAt' => Api::iso($p->created_at),
            'failureReason' => $p->failure_reason, 'invoiceNumber' => $p->invoice_number,
            'refundedPaise' => (int) $p->refunds->sum('amount_paise'),
            'refunds' => $p->refunds->map(fn (Refund $r) => [
                'id' => $r->id, 'paymentId' => $r->payment_id, 'amountPaise' => $r->amount_paise, 'reason' => $r->reason,
                'staffName' => $r->staff_name, 'createdAt' => Api::iso($r->created_at),
            ])->all(),
        ];
    }
}
