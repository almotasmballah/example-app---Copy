<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class InventoryAuditCompleted extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    /**
     * Get the mail representation of the notification.
     */
    // public function toMail(object $notifiable): MailMessage
    // {
    //     return (new MailMessage)
    //         ->line('The introduction to the notification.')
    //         ->action('Notification Action', url('/'))
    //         ->line('Thank you for using our application!');
    // }
    public function toMail($notifiable)
    {
        return (new \Illuminate\Notifications\Messages\MailMessage)
            ->subject('تقرير الجرد الدوري - نظام التجارة الإلكترونية')
            ->line('تم الانتهاء من عملية جرد المخزن ومعالجة البيانات الضخمة بنجاح.')
            ->line('تم تحديث الكميات الحالية بناءً على سجلات المبيعات بدقة.')
            ->action('عرض لوحة التحكم', url('/admin/dashboard'))
            ->line('شكراً لاستخدامك نظامنا المتطور!');
    }
    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'تم الانتهاء من الجرد الدوري',
            'message' => 'تم تحديث كافة بيانات المخزن بناءً على المبيعات الأخيرة بنجاح.',
            'audit_time' => now()->toDateTimeString(),
        ];
    }
}
