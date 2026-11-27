<?php

declare(strict_types=1);

namespace App\Enums;

enum UsageEventType: string
{
    case AdView = 'ad_view';
    case PhoneClick = 'phone_click';
    case WhatsappClick = 'whatsapp_click';
    case InquirySent = 'inquiry_sent';
    case SearchPerformed = 'search_performed';
    case ZeroResultSearch = 'zero_result_search';
    case AiChatQuestion = 'ai_chat_question';
    case ShareLinkOpen = 'share_link_open';

    public function label(): string
    {
        return match ($this) {
            self::AdView => 'مشاهدة إعلان',
            self::PhoneClick => 'ضغطة اتصال هاتفي',
            self::WhatsappClick => 'ضغطة واتساب',
            self::InquirySent => 'إرسال استفسار',
            self::SearchPerformed => 'عملية بحث',
            self::ZeroResultSearch => 'بحث بدون نتائج',
            self::AiChatQuestion => 'سؤال للمساعد الذكي',
            self::ShareLinkOpen => 'فتح رابط مشاركة',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::AdView, self::ShareLinkOpen => 'info',
            self::PhoneClick, self::WhatsappClick, self::InquirySent => 'success',
            self::ZeroResultSearch => 'danger',
            self::SearchPerformed, self::AiChatQuestion => 'warning',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
