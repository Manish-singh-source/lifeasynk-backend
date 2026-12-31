<?php

namespace App\Http\Controllers\Customer;

use App\Helpers\Api;
use App\Services\CalendarService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/** Read only. Each item belongs to another module and is changed there. */
class CalendarController extends CustomerController
{
    private const MAX_DAYS = 62;

    public function __construct(private CalendarService $calendar) {}

    public function index(Request $request): array
    {
        $from = Api::date($request->query('from'), 'from');
        $to = Api::date($request->query('to'), 'to');
        $days = (int) CarbonImmutable::parse($from)->diffInDays(CarbonImmutable::parse($to)) + 1;
        if ($days < 1 || $days > self::MAX_DAYS) {
            throw Api::invalid('Choose from 1 to '.self::MAX_DAYS.' days.', 'to');
        }

        return $this->calendar->range($this->user($request), $from, $to, $days);
    }

    public function notifications(Request $request): array
    {
        $view = Api::choice($request, 'view', ['upcoming', 'missed', 'done']);
        $notices = $this->calendar->notices($this->user($request));

        return Api::page($notices[$view], $request) + ['missed' => $notices['missed']->count()];
    }

    public function alerts(Request $request): array
    {
        return $this->calendar->alerts($this->user($request));
    }

    public function seen(Request $request)
    {
        $this->user($request)->forceFill(['notifications_seen_at' => now()])->save();

        return response()->noContent();
    }
}
