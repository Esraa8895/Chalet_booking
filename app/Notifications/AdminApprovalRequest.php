<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class AdminApprovalRequest extends Notification
{
    use Queueable;

    public $type;
    public $name;

    public function __construct($type, $name)
    {
        $this->type = $type;
        $this->name = $name;
    }

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toDatabase($notifiable)
    {
        $titles = [
            'chalet' => 'طلب شاليه جديد للموافقة',
            'restaurant' => 'طلب مطعم جديد للموافقة',
            'trip' => 'طلب رحلة جديدة للموافقة',
            'user' => 'طلب ترقية مستخدم',
        ];

        $messages = [
            'chalet' => "تم إرسال شاليه {$this->name} للموافقة من قبل الإدارة.",
            'restaurant' => "تم إرسال مطعم {$this->name} للموافقة من قبل الإدارة.",
            'trip' => "تم إرسال رحلة {$this->name} للموافقة من قبل الإدارة.",
            'user' => "المستخدم {$this->name} طلب أن يصبح مالك شاليه أو شريك.",
        ];

        // 🔹 هون الكود يلي قصدتلك عليه
        return [
            'title' => $titles[$this->type] ?? 'طلب جديد للموافقة',
            'message' => $messages[$this->type] ?? 'تم إرسال طلب جديد للموافقة.',
            'type' => $this->type,
        ];
    }
}
