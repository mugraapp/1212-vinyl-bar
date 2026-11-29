<?php

use App\Models\FiscalReport;
use App\Models\Invoice;
use App\Models\Purchase;
use App\Models\Shift;
use App\Models\User;
use App\Notifications\PushNotification;
use App\Support\Push;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Minishlink\WebPush\VAPID;

Artisan::command('push:keys {--write : Append the keys to .env instead of printing them}', function () {
    $keys = VAPID::createVapidKeys();
    $lines = "VAPID_PUBLIC_KEY={$keys['publicKey']}\nVAPID_PRIVATE_KEY={$keys['privateKey']}\n";

    if (! $this->option('write')) {
        $this->line('Add these to .env (once, and keep them):');
        $this->line(trim($lines));

        return 0;
    }

    // Written on the server so the private key never leaves it.
    $path = base_path('.env');
    $env = is_file($path) ? (string) file_get_contents($path) : '';
    if (preg_match('/^VAPID_PRIVATE_KEY=\S+/m', $env)) {
        $this->error('.env already has VAPID keys. New keys would make every phone subscribe again.');

        return 1;
    }
    $env = preg_replace('/^VAPID_(PUBLIC|PRIVATE)_KEY=\s*$\n?/m', '', $env);
    file_put_contents($path, rtrim($env, "\n")."\n\n".$lines);
    $this->info('VAPID keys written to .env. Run php artisan config:cache if the config is cached.');

    return 0;
})->purpose('Generate the VAPID keys for phone notifications');

// Supplier invoices that are due today or tomorrow and not paid yet.
Artisan::command('push:purchases-due', function () {
    $due = Purchase::with('supplier:id,name')->unpaid()->whereNotNull('due_date')
        ->whereBetween('due_date', [today()->toDateString(), today()->addDay()->toDateString()])
        ->orderBy('due_date')->get();
    if ($due->isEmpty()) {
        return;
    }

    $lines = $due->map(fn (Purchase $p) => ($p->supplier?->name ?? 'Добавувач').' '.number_format((float) $p->amount, 0, ',', '.').' ден'
        .($p->due_date->isToday() ? ' (денес)' : ' (утре)'));
    Push::team(new PushNotification('purchase_due', "За плаќање: {$due->count()} фактури", $lines->take(4)->implode(', '), '/admin/purchases', 'purchases-due'));
})->purpose('Remind the team about supplier invoices due today or tomorrow');

// No Z-report entered for today by the evening.
Artisan::command('push:fiscal-missing', function () {
    if (FiscalReport::whereDate('date', today())->exists()) {
        return;
    }
    Push::team(new PushNotification('fiscal_missing', 'Нема Z-извештај за денес', 'Внеси го дневниот промет од касата.', '/admin/fiscal/create', 'fiscal-missing'));
})->purpose('Remind the team when today\'s Z-report is missing');

// Outgoing invoices past their due date.
Artisan::command('push:invoices-overdue', function () {
    $overdue = Invoice::where('type', '!=', 'proforma')->whereNotNull('due_date')
        ->whereDate('due_date', '<', today())->get()->filter->is_overdue;
    if ($overdue->isEmpty()) {
        return;
    }

    $total = number_format($overdue->sum('balance'), 0, ',', '.');
    Push::team(new PushNotification('invoice_overdue', "Ненаплатени фактури: {$overdue->count()}", "Вкупно {$total} ден по рок. ".$overdue->pluck('client_name')->unique()->take(3)->implode(', '), '/admin/invoices', 'invoices-overdue'));
})->purpose('Tell the team about outgoing invoices past due');

// Evening reminder to everyone working tomorrow.
Artisan::command('push:shift-reminders', function () {
    $shifts = Shift::whereDate('date', today()->addDay())->orderBy('start')->get()->groupBy('employee_id');
    User::whereIn('employee_id', $shifts->keys())->whereHas('pushSubscriptions')->get()->each(function (User $user) use ($shifts) {
        $times = $shifts[$user->employee_id]->map(fn (Shift $s) => "{$s->start}–{$s->end}")->implode(', ');
        $user->notify(new PushNotification('shift_reminder', 'Утре работиш', "Смена {$times}.", '/admin/my-shifts', 'shift-reminder'));
    });
})->purpose('Remind staff of their shifts tomorrow');

Schedule::command('push:purchases-due')->dailyAt('09:00');
Schedule::command('push:invoices-overdue')->weeklyOn(1, '10:00');
Schedule::command('push:shift-reminders')->dailyAt('18:00');
Schedule::command('push:fiscal-missing')->dailyAt('21:00');
