<?php

namespace App\Support;

use App\Models\Attendance;
use App\Models\Automation;
use App\Models\BulkCampaign;
use App\Models\CallLog;
use App\Models\ChatMessage;
use App\Models\FollowUp;
use App\Models\Greeting;
use App\Models\JobPosting;
use App\Models\Lead;
use App\Models\LeadForm;
use App\Models\Meeting;
use App\Models\MetaAdCampaign;
use App\Models\Note;
use App\Models\PayrollRun;
use App\Models\Project;
use App\Models\SalesDocument;
use App\Models\ServiceJob;
use App\Models\StaffProfile;
use App\Models\Target;
use App\Models\Task;
use App\Models\User;
use App\Models\WhatsappClickLink;
use App\Models\Widget;

/** One short, live line per module for the dashboard tiles ("5 due today", "₹23,000 to collect"). */
class ModuleStats
{
    public static function for(int $orgId, User $user, string $key): ?string
    {
        try {
            return match ($key) {
                'leads' => self::leads($orgId),
                'pipeline' => self::pipeline($orgId),
                'follow-ups' => self::followUps($orgId, $user),
                'calls' => self::calls($orgId),
                'targets' => self::targets($orgId, $user),
                'documents' => self::documents($orgId),
                'automations' => self::automations($orgId),
                'whatsapp-ads' => self::whatsappAds($orgId),
                'campaigns' => self::campaigns($orgId),
                'click-links' => self::clickLinks($orgId),
                'greetings' => self::greetings($orgId),
                'tasks' => self::tasks($orgId),
                'calendar' => self::calendar($orgId, $user),
                'meetings' => self::meetings($orgId),
                'notes' => self::notes($orgId),
                'chat' => self::chat($orgId),
                'projects' => self::projects($orgId),
                'service' => self::service($orgId),
                'forms' => self::forms($orgId),
                'widgets' => self::widgets($orgId),
                'hrms' => self::hrms($orgId),
                'payroll' => self::payroll($orgId),
                'hiring' => self::hiring($orgId),
                default => null,
            };
        } catch (\Throwable) {
            // A table this install does not have yet — the tile still works as a link.
            return null;
        }
    }

    protected static function leads(int $orgId): string
    {
        $total = Lead::where('organization_id', $orgId)->where('is_archived', false)->count();
        $today = Lead::where('organization_id', $orgId)->whereDate('created_at', today())->count();

        return "{$total} leads" . ($today ? " · {$today} new today" : '');
    }

    protected static function pipeline(int $orgId): string
    {
        $open = Lead::where('organization_id', $orgId)->whereHas('stage', fn ($q) => $q->where('is_won', false)->where('is_lost', false));
        $count = (clone $open)->count();
        $value = (float) (clone $open)->sum('deal_value');

        return $count . ' open deals' . ($value > 0 ? ' · ' . self::money($value) : '');
    }

    protected static function followUps(int $orgId, User $user): string
    {
        $due = FollowUp::where('organization_id', $orgId)->where('user_id', $user->id)->where('status', 'pending')->whereDate('scheduled_at', '<=', today())->count();

        return $due ? "{$due} due today" : 'Nothing due today';
    }

    protected static function calls(int $orgId): string
    {
        $today = CallLog::where('organization_id', $orgId)->whereDate('created_at', today())->count();

        return "{$today} calls logged today";
    }

    protected static function targets(int $orgId, User $user): string
    {
        $count = Target::where('organization_id', $orgId)->where('period', now()->format('Y-m'))->where(fn ($q) => $q->whereNull('user_id')->orWhere('user_id', $user->id))->count();

        return $count ? "{$count} target" . ($count > 1 ? 's' : '') . ' this month' : 'No target this month';
    }

    protected static function documents(int $orgId): string
    {
        $outstanding = SalesDocument::where('organization_id', $orgId)->where('type', 'invoice')->whereIn('status', ['sent', 'draft'])->sum('total');
        $count = SalesDocument::where('organization_id', $orgId)->count();

        return $count ? $count . ' documents' . ($outstanding > 0 ? ' · ' . self::money((float) $outstanding) . ' to collect' : '') : 'No documents yet';
    }

    protected static function automations(int $orgId): string
    {
        $active = Automation::where('organization_id', $orgId)->where('is_active', true)->count();
        $total = Automation::where('organization_id', $orgId)->count();

        return "{$active} of {$total} active";
    }

    protected static function whatsappAds(int $orgId): string
    {
        $count = MetaAdCampaign::where('organization_id', $orgId)->count();

        return $count . ' campaign' . ($count === 1 ? '' : 's');
    }

    protected static function campaigns(int $orgId): string
    {
        $sending = BulkCampaign::where('organization_id', $orgId)->whereIn('status', ['queued', 'sending'])->count();
        $total = BulkCampaign::where('organization_id', $orgId)->count();

        return $total ? "{$total} campaigns" . ($sending ? " · {$sending} sending" : '') : 'No campaigns yet';
    }

    protected static function clickLinks(int $orgId): string
    {
        $links = WhatsappClickLink::where('organization_id', $orgId)->count();
        $clicks = (int) WhatsappClickLink::where('organization_id', $orgId)->sum('clicks_count');

        return "{$links} links · {$clicks} clicks";
    }

    protected static function greetings(int $orgId): string
    {
        $count = Greeting::where('organization_id', $orgId)->count();

        return $count ? "{$count} greeting" . ($count === 1 ? '' : 's') : 'No greetings yet';
    }

    protected static function tasks(int $orgId): string
    {
        $open = Task::where('organization_id', $orgId)->where('status', '!=', 'done');
        $due = (clone $open)->whereDate('due_date', '<=', today())->count();

        return (clone $open)->count() . ' open' . ($due ? " · {$due} due today" : '');
    }

    protected static function calendar(int $orgId, User $user): string
    {
        $followUps = FollowUp::where('organization_id', $orgId)->where('user_id', $user->id)->where('status', 'pending')->whereDate('scheduled_at', today())->count();
        $meetings = Meeting::where('organization_id', $orgId)->whereDate('starts_at', today())->count();
        $tasks = Task::where('organization_id', $orgId)->whereDate('due_date', today())->count();
        $total = $followUps + $meetings + $tasks;

        return $total ? "{$total} items today" : 'Nothing scheduled today';
    }

    protected static function meetings(int $orgId): string
    {
        $upcoming = Meeting::where('organization_id', $orgId)->where('status', 'scheduled')->where('starts_at', '>=', now())->count();

        return $upcoming ? "{$upcoming} upcoming" : 'No upcoming meetings';
    }

    protected static function notes(int $orgId): string
    {
        return Note::where('organization_id', $orgId)->count() . ' notes';
    }

    protected static function chat(int $orgId): string
    {
        $today = ChatMessage::where('organization_id', $orgId)->whereDate('created_at', today())->count();

        return $today ? "{$today} messages today" : 'No messages today';
    }

    protected static function projects(int $orgId): string
    {
        $active = Project::where('organization_id', $orgId)->whereNotIn('status', ['completed', 'cancelled'])->count();

        return "{$active} active project" . ($active === 1 ? '' : 's');
    }

    protected static function service(int $orgId): string
    {
        $open = ServiceJob::where('organization_id', $orgId)->whereIn('status', ServiceJob::OPEN)->count();

        return $open ? "{$open} open job" . ($open === 1 ? '' : 's') : 'No open jobs';
    }

    protected static function forms(int $orgId): string
    {
        return LeadForm::where('organization_id', $orgId)->count() . ' forms';
    }

    protected static function widgets(int $orgId): string
    {
        $active = Widget::where('organization_id', $orgId)->where('is_active', true)->count();

        return "{$active} active widget" . ($active === 1 ? '' : 's');
    }

    protected static function hrms(int $orgId): string
    {
        $staff = StaffProfile::where('organization_id', $orgId)->count();
        $present = Attendance::where('organization_id', $orgId)->whereDate('date', today())->where('status', 'present')->count();

        return "{$present} present today · {$staff} staff";
    }

    protected static function payroll(int $orgId): string
    {
        $last = PayrollRun::where('organization_id', $orgId)->orderByDesc('month')->first();

        return $last ? 'Last run: ' . \Illuminate\Support\Carbon::parse((string) $last->month)->format('M Y') : 'No payroll run yet';
    }

    protected static function hiring(int $orgId): string
    {
        $roles = JobPosting::where('organization_id', $orgId)->count();
        $candidates = \App\Models\Candidate::where('organization_id', $orgId)->count();

        return "{$roles} role" . ($roles === 1 ? '' : 's') . " · {$candidates} candidates";
    }

    /** ₹ with lakh/crore short form for Indian readers. */
    public static function money(float $amount): string
    {
        if ($amount >= 10000000) {
            return '₹' . rtrim(rtrim(number_format($amount / 10000000, 2), '0'), '.') . ' Cr';
        }

        if ($amount >= 100000) {
            return '₹' . rtrim(rtrim(number_format($amount / 100000, 2), '0'), '.') . ' L';
        }

        return '₹' . number_format($amount);
    }
}
