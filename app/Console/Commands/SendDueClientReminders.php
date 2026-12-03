<?php

namespace App\Console\Commands;

use App\Models\ClientReminder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class SendDueClientReminders extends Command
{
    protected $signature = 'reminders:send-due';
    protected $description = 'Отправляет email по наступившим напоминаниям карточек Kanban';

    public function handle(): int
    {
        ClientReminder::with([
            'task:id,title,type',
            'client:id,company_name,contact_person,phone',
        ])
            ->whereNull('completed_at')
            ->whereNull('email_sent_at')
            ->where('due_at', '<=', now())
            ->orderBy('due_at')
            ->chunkById(100, function ($reminders) {
                foreach ($reminders as $reminder) {
                    try {
                        $taskTitle = $reminder->task?->title ?: 'Карточка #' . $reminder->task_id;
                        $clientName = $reminder->client?->company_name
                            ?: $reminder->client?->contact_person;

                        $subject = 'Напоминание: ' . ($reminder->title ?: $taskTitle);
                        $body = "Пора выполнить действие по карточке CRM.\n\n"
                            . "Карточка: {$taskTitle}\n"
                            . 'Клиент: ' . ($clientName ?: 'Не является клиентской карточкой') . "\n"
                            . 'Контакт: ' . ($reminder->client?->contact_person ?: '—') . "\n"
                            . 'Телефон: ' . ($reminder->client?->phone ?: '—') . "\n"
                            . "Цель: {$reminder->goal}\n"
                            . 'Время напоминания: ' . $reminder->due_at->format('d.m.Y H:i') . "\n\n"
                            . 'Откройте CRM и отметьте напоминание как обработанное.';

                        foreach (($reminder->recipients ?: []) as $email) {
                            Mail::raw($body, function ($message) use ($email, $subject) {
                                $message->to($email)->subject($subject);
                            });
                        }

                        $reminder->update(['email_sent_at' => now()]);
                        $this->info("Sent reminder #{$reminder->id}");
                    } catch (\Throwable $e) {
                        report($e);
                        $this->error("Reminder #{$reminder->id}: {$e->getMessage()}");
                    }
                }
            });

        return self::SUCCESS;
    }
}
