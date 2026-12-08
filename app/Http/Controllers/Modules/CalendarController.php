<?php

namespace App\Http\Controllers\Modules;

use App\Models\FollowUp;
use App\Models\Meeting;
use App\Models\Task;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CalendarController extends ModuleController
{
    public function index(Request $request): View
    {
        try {
            $month = Carbon::createFromFormat('Y-m', (string) $request->get('m', now()->format('Y-m')))->startOfMonth();
        } catch (\Throwable $e) {
            $month = now()->startOfMonth();
        }

        $start = $month->copy()->startOfWeek(Carbon::MONDAY);
        $end = $month->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);
        $rangeStart = $start->copy()->toDateTimeString();
        $rangeEnd = $end->copy()->endOfDay()->toDateTimeString();

        $events = [];

        Task::where('organization_id', $this->orgId())->whereBetween('due_date', [$start->toDateString(), $end->toDateString()])->get()
            ->each(function (Task $task) use (&$events) {
                $events[$task->due_date->toDateString()][] = ['type' => 'task', 'label' => $task->title, 'url' => route('tasks.index', ['status' => 'all']), 'tone' => $task->status === 'done' ? 'emerald' : ($task->priority === 'high' ? 'red' : 'blue')];
            });

        Meeting::where('organization_id', $this->orgId())->whereBetween('starts_at', [$rangeStart, $rangeEnd])->get()
            ->each(function (Meeting $meeting) use (&$events) {
                $events[$meeting->starts_at->toDateString()][] = ['type' => 'meeting', 'label' => $meeting->starts_at->format('g:i A') . ' ' . $meeting->title, 'url' => route('meetings.index'), 'tone' => 'violet'];
            });

        FollowUp::where('organization_id', $this->orgId())->whereBetween('scheduled_at', [$rangeStart, $rangeEnd])->with('lead')->get()
            ->each(function (FollowUp $followUp) use (&$events) {
                $events[$followUp->scheduled_at?->toDateString() ?? ''][] = [
                    'type' => 'follow_up',
                    'label' => ($followUp->scheduled_at?->format('g:i A') ?? '') . ' Follow-up: ' . ($followUp->lead?->name ?? 'Lead'),
                    'url' => route('follow-ups.index'),
                    'tone' => 'amber',
                ];
            });

        $weeks = [];
        $cursor = $start->copy();
        while ($cursor <= $end) {
            $week = [];
            foreach (range(0, 6) as $offset) {
                $day = $cursor->copy()->addDays($offset);
                $week[] = ['date' => $day, 'inMonth' => $day->month === $month->month, 'today' => $day->isSameDay(today()), 'events' => $events[$day->toDateString()] ?? []];
            }
            $weeks[] = $week;
            $cursor->addWeek();
        }

        return view('modules.calendar.index', [
            'month' => $month,
            'weeks' => $weeks,
            'prev' => $month->copy()->subMonth()->format('Y-m'),
            'next' => $month->copy()->addMonth()->format('Y-m'),
            'totalEvents' => array_sum(array_map('count', $events)),
        ]);
    }
}
